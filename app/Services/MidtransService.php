<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly NotificationService $notificationService
    ) {
    }

    public function getSnapFrontendConfig(): array
    {
        $serverKey = trim((string) config('midtrans.server_key', ''));
        $clientKey = trim((string) config('midtrans.client_key', ''));
        $isProduction = (bool) config('midtrans.is_production', false);

        return [
            'client_key' => $clientKey,
            'snap_js_url' => $isProduction
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
            'is_production' => $isProduction,
            'is_configured' => $serverKey !== '' && $clientKey !== '',
        ];
    }

    public function getSnapApiUrl(): string
    {
        return (bool) config('midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function getCoreStatusUrl(string $midtransOrderId): string
    {
        $base = (bool) config('midtrans.is_production', false)
            ? 'https://api.midtrans.com/v2/'
            : 'https://api.sandbox.midtrans.com/v2/';

        return $base . rawurlencode($midtransOrderId) . '/status';
    }

    public function verifySignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey
    ): bool {
        $serverKey = trim((string) config('midtrans.server_key', ''));
        if ($serverKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, strtolower(trim($signatureKey)));
    }

    public function createSnapTokenForInvoice(User $client, Invoice $invoice): array
    {
        $serverKey = trim((string) config('midtrans.server_key', ''));
        $clientKey = trim((string) config('midtrans.client_key', ''));

        if ($serverKey === '' || $clientKey === '') {
            throw ValidationException::withMessages([
                'payment' => 'Konfigurasi gateway Midtrans belum diaktifkan di server.',
            ]);
        }

        $prepared = $this->prepareInvoiceForPayment($client, $invoice, true);

        if (! empty($prepared['expired_past_due'])) {
            throw ValidationException::withMessages([
                'payment' => 'Batas waktu pembayaran invoice ini telah berakhir.',
            ]);
        }

        if (! empty($prepared['needs_status_check'])) {
            /** @var Payment $reusedPayment */
            $reusedPayment = $prepared['reused_payment'];
            $grossAmount = (int) $prepared['gross_amount'];
            $statusRes = $this->fetchCoreStatus((string) $reusedPayment->transaction_id, $serverKey, 10);

            if ($statusRes['state'] === 'ok') {
                $update = $this->applyMidtransStatusUpdate((string) $reusedPayment->transaction_id, $statusRes['json'], 'status_api');
                $resolvedStatus = (string) ($update['payment_status'] ?? $update['status'] ?? '');

                if (in_array($update['status'] ?? '', ['settled', 'already_settled'], true) || $resolvedStatus === 'settlement') {
                    return [
                        'already_paid' => true,
                        'reused' => false,
                        'status' => 'settlement',
                        'message' => $update['message'],
                        'transaction_id' => (string) $reusedPayment->transaction_id,
                        'payment_id' => $reusedPayment->id,
                        'amount' => $grossAmount,
                    ];
                }

                if ($resolvedStatus === 'pending') {
                    return [
                        'reused' => true,
                        'already_paid' => false,
                        'snap_token' => (string) $reusedPayment->snap_token,
                        'transaction_id' => (string) $reusedPayment->transaction_id,
                        'payment_id' => $reusedPayment->id,
                        'amount' => $grossAmount,
                    ];
                }

                // Token pending sebelumnya sudah expire/cancel/deny di Midtrans -> terbitkan sesi baru
                $prepared = $this->prepareInvoiceForPayment($client, $invoice, false);
                if (! empty($prepared['expired_past_due'])) {
                    throw ValidationException::withMessages([
                        'payment' => 'Batas waktu pembayaran invoice ini telah berakhir.',
                    ]);
                }
            } else {
                return [
                    'reused' => true,
                    'already_paid' => false,
                    'snap_token' => (string) $reusedPayment->snap_token,
                    'transaction_id' => (string) $reusedPayment->transaction_id,
                    'payment_id' => $reusedPayment->id,
                    'amount' => $grossAmount,
                ];
            }
        }

        /** @var Payment $payment */
        $payment = $prepared['payment'];
        /** @var Invoice $lockedInvoice */
        $lockedInvoice = $prepared['invoice'];
        $midtransOrderId = $prepared['midtrans_order_id'];
        $grossAmount = $prepared['gross_amount'];

        $itemDetails = $this->buildMidtransItemDetails($lockedInvoice, $grossAmount);

        $snapPayload = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => Str::limit(trim((string) $client->name) ?: 'Client Artsy', 50, ''),
                'email' => (string) $client->email,
            ],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($this->getSnapApiUrl(), $snapPayload);
        } catch (\Throwable) {
            $payment->update([
                'payment_status' => 'cancel',
                'payload' => [
                    'midtrans_order_id' => $midtransOrderId,
                    'error' => 'Midtrans HTTP connection failed',
                    'created_via' => 'snap_api',
                ],
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Gagal menghubungi gateway pembayaran Midtrans. Silakan coba beberapa saat lagi.',
            ]);
        }

        $body = $response->json();
        $token = is_array($body) ? trim((string) ($body['token'] ?? '')) : '';
        $redirectUrl = is_array($body) ? trim((string) ($body['redirect_url'] ?? '')) : '';

        if (! $response->successful() || $token === '') {
            $payment->update([
                'payment_status' => 'cancel',
                'payload' => [
                    'midtrans_order_id' => $midtransOrderId,
                    'error' => 'Snap request rejected',
                    'http_status' => $response->status(),
                    'created_via' => 'snap_api',
                ],
            ]);

            throw ValidationException::withMessages([
                'payment' => 'Gagal membuat sesi pembayaran Midtrans. Silakan coba beberapa saat lagi.',
            ]);
        }

        $payment->update([
            'snap_token' => $token,
            'payload' => [
                'midtrans_order_id' => $midtransOrderId,
                'redirect_url' => $redirectUrl !== '' ? $redirectUrl : null,
                'created_via' => 'snap_api',
            ],
        ]);

        return [
            'reused' => false,
            'already_paid' => false,
            'snap_token' => $token,
            'transaction_id' => $midtransOrderId,
            'payment_id' => $payment->id,
            'amount' => $grossAmount,
        ];
    }

    public function handleWebhook(array $payload): array
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $requiredField) {
            $val = $payload[$requiredField] ?? null;
            if (! is_scalar($val) || trim((string) $val) === '') {
                return [
                    'http_status' => 400,
                    'status' => 'invalid_payload',
                    'message' => 'Payload webhook Midtrans tidak lengkap.',
                ];
            }
        }

        if (trim((string) config('midtrans.server_key', '')) === '') {
            return [
                'http_status' => 503,
                'status' => 'misconfigured',
                'message' => 'Konfigurasi server Midtrans belum aktif.',
            ];
        }

        $orderId = trim((string) $payload['order_id']);
        $statusCode = (string) $payload['status_code'];
        $rawGrossAmount = (string) $payload['gross_amount'];
        $signatureKey = (string) $payload['signature_key'];

        if (! $this->verifySignature($orderId, $statusCode, $rawGrossAmount, $signatureKey)) {
            return [
                'http_status' => 403,
                'status' => 'invalid_signature',
                'message' => 'Signature key Midtrans tidak valid.',
            ];
        }

        return $this->applyMidtransStatusUpdate($orderId, $payload, 'webhook');
    }

    public function syncPaymentStatus(User $client, Invoice $invoice): array
    {
        $invoice->loadMissing('order');

        if (! $invoice->order || (int) $invoice->order->client_id !== (int) $client->id) {
            throw new AuthorizationException('Anda tidak berhak memeriksa status tagihan ini.');
        }

        if ($invoice->status === 'paid') {
            return [
                'status' => 'paid',
                'message' => 'Pembayaran invoice ini sudah terverifikasi lunas.',
            ];
        }

        $payment = Payment::query()
            ->where('invoice_id', $invoice->id)
            ->whereNotNull('transaction_id')
            ->where('transaction_id', '!=', '')
            ->orderByRaw("CASE WHEN payment_status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->first();

        if (! $payment) {
            return [
                'status' => $invoice->status === 'expired' ? 'expired' : 'unpaid',
                'message' => 'Belum ada sesi pembayaran Midtrans yang tercatat untuk invoice ini.',
            ];
        }

        $serverKey = trim((string) config('midtrans.server_key', ''));
        if ($serverKey === '') {
            throw ValidationException::withMessages([
                'payment' => 'Konfigurasi gateway Midtrans belum diaktifkan di server.',
            ]);
        }

        $statusRes = $this->fetchCoreStatus((string) $payment->transaction_id, $serverKey, 15);

        if ($statusRes['state'] === 'not_found') {
            return [
                'status' => 'pending',
                'message' => 'Transaksi belum diselesaikan di halaman Midtrans. Silakan lanjutkan pembayaran.',
            ];
        }

        if ($statusRes['state'] !== 'ok') {
            throw ValidationException::withMessages([
                'payment' => 'Gagal memeriksa status pembayaran ke Midtrans. Silakan coba lagi.',
            ]);
        }

        $result = $this->applyMidtransStatusUpdate((string) $payment->transaction_id, $statusRes['json'], 'status_api');

        return [
            'status' => $result['payment_status'] ?? $result['status'],
            'message' => $result['message'],
        ];
    }

    public function syncPendingPaymentsForClient(User $client, ?string $priorityOrderId = null): int
    {
        $serverKey = trim((string) config('midtrans.server_key', ''));
        $clientKey = trim((string) config('midtrans.client_key', ''));
        if ($serverKey === '' || $clientKey === '') {
            return 0;
        }

        $pendingPayments = Payment::query()
            ->where('payment_status', 'pending')
            ->whereNotNull('transaction_id')
            ->where('transaction_id', '!=', '')
            ->whereHas('invoice', function ($iq) use ($client) {
                $iq->where('status', 'unpaid')
                    ->whereHas('order', fn ($oq) => $oq->where('client_id', $client->id));
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        if ($pendingPayments->isEmpty()) {
            return 0;
        }

        if ($priorityOrderId !== null && $priorityOrderId !== '') {
            $pendingPayments = $pendingPayments
                ->sortByDesc(fn (Payment $p) => $p->transaction_id === $priorityOrderId ? 1 : 0)
                ->values();
        }

        $syncedCount = 0;

        foreach ($pendingPayments as $payment) {
            $isPriority = $priorityOrderId !== null
                && $priorityOrderId !== ''
                && $payment->transaction_id === $priorityOrderId;

            $lastSyncedAt = is_array($payment->payload) ? ($payment->payload['last_synced_at'] ?? null) : null;
            if (! $isPriority && is_string($lastSyncedAt) && $lastSyncedAt !== '') {
                try {
                    if (Carbon::parse($lastSyncedAt)->gt(now()->subSeconds(5))) {
                        continue;
                    }
                } catch (\Throwable) {
                    // Abaikan bila timestamp sinkronisasi sebelumnya tidak valid
                }
            }

            $statusRes = $this->fetchCoreStatus((string) $payment->transaction_id, $serverKey, 5);
            if ($statusRes['state'] !== 'ok') {
                continue;
            }

            $update = $this->applyMidtransStatusUpdate((string) $payment->transaction_id, $statusRes['json'], 'auto_sync');
            if (in_array($update['status'] ?? '', ['settled', 'updated'], true)) {
                $syncedCount++;
            }
        }

        return $syncedCount;
    }

    private function prepareInvoiceForPayment(User $client, Invoice $invoice, bool $allowReuse): array
    {
        return DB::transaction(function () use ($client, $invoice, $allowReuse) {
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOrder = $lockedInvoice->order_id
                ? Order::query()->whereKey($lockedInvoice->order_id)->lockForUpdate()->first()
                : null;

            if (! $lockedOrder || (int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak membayar tagihan ini.');
            }

            if ($lockedInvoice->status === 'paid') {
                throw ValidationException::withMessages([
                    'payment' => 'Invoice ini sudah lunas.',
                ]);
            }

            if ($lockedInvoice->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'payment' => 'Invoice ini sudah dibatalkan.',
                ]);
            }

            if ($lockedInvoice->status === 'expired') {
                throw ValidationException::withMessages([
                    'payment' => 'Invoice ini sudah kedaluwarsa.',
                ]);
            }

            if ($lockedInvoice->due_date !== null && $lockedInvoice->due_date->isPast()) {
                $lockedInvoice->update(['status' => 'expired']);
                Payment::query()
                    ->where('invoice_id', $lockedInvoice->id)
                    ->where('payment_status', 'pending')
                    ->update(['payment_status' => 'expire']);

                return [
                    'expired_past_due' => true,
                ];
            }

            if (in_array($lockedOrder->status, ['pending_review', 'rejected', 'cancelled', 'refunded'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Status pesanan saat ini tidak memungkinkan pembayaran tagihan ini.',
                ]);
            }

            if ($lockedInvoice->invoice_type === 'dp' && $lockedOrder->status !== 'awaiting_dp') {
                throw ValidationException::withMessages([
                    'payment' => 'Tagihan DP hanya dapat dibayar saat pesanan menunggu pembayaran DP.',
                ]);
            }

            if ($lockedInvoice->invoice_type === 'final' && $lockedOrder->status !== 'awaiting_final_payment') {
                throw ValidationException::withMessages([
                    'payment' => 'Tagihan pelunasan hanya dapat dibayar setelah tahap akhir disetujui.',
                ]);
            }

            if ($lockedInvoice->invoice_type === 'dynamic') {
                throw ValidationException::withMessages([
                    'payment' => 'Biaya add-on dinamis disetujui melalui halaman detail pesanan dan diakumulasikan ke invoice pelunasan akhir.',
                ]);
            }

            $grossAmount = (int) round((float) $lockedInvoice->amount);
            if ($grossAmount <= 0) {
                throw ValidationException::withMessages([
                    'payment' => 'Nominal tagihan invoice tidak valid.',
                ]);
            }

            if ($allowReuse) {
                $reusablePayment = Payment::query()
                    ->where('invoice_id', $lockedInvoice->id)
                    ->where('payment_status', 'pending')
                    ->whereNotNull('snap_token')
                    ->where('snap_token', '!=', '')
                    ->where('created_at', '>=', now()->subHours(12))
                    ->orderByDesc('id')
                    ->first();

                if ($reusablePayment && abs((float) $reusablePayment->amount - (float) $lockedInvoice->amount) <= 0.01) {
                    return [
                        'needs_status_check' => true,
                        'reused_payment' => $reusablePayment,
                        'invoice' => $lockedInvoice,
                        'order' => $lockedOrder,
                        'gross_amount' => $grossAmount,
                    ];
                }
            }

            Payment::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('payment_status', 'pending')
                ->update(['payment_status' => 'cancel']);

            $midtransOrderId = $this->generateUniqueMidtransOrderId((string) $lockedInvoice->invoice_number);

            $payment = Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'amount' => $grossAmount,
                'transaction_id' => $midtransOrderId,
                'snap_token' => null,
                'payment_status' => 'pending',
                'payload' => [
                    'midtrans_order_id' => $midtransOrderId,
                    'created_via' => 'snap_api',
                ],
            ]);

            $lockedInvoice->loadMissing('items');

            return [
                'needs_status_check' => false,
                'reused' => false,
                'payment' => $payment,
                'invoice' => $lockedInvoice,
                'order' => $lockedOrder,
                'midtrans_order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ];
        });
    }

    private function fetchCoreStatus(string $midtransOrderId, string $serverKey, int $timeoutSeconds = 10): array
    {
        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout($timeoutSeconds)
                ->get($this->getCoreStatusUrl($midtransOrderId));
        } catch (\Throwable) {
            return ['state' => 'error'];
        }

        $body = $response->json();
        $json = is_array($body) ? $body : [];

        if ($response->status() === 404 || (string) ($json['status_code'] ?? '') === '404') {
            return ['state' => 'not_found'];
        }

        if (! $response->successful() || ! is_scalar($json['transaction_status'] ?? null) || trim((string) $json['transaction_status']) === '') {
            return ['state' => 'error'];
        }

        return [
            'state' => 'ok',
            'json' => $json,
        ];
    }

    private function applyMidtransStatusUpdate(string $midtransOrderId, array $payload, string $source): array
    {
        return DB::transaction(function () use ($midtransOrderId, $payload, $source) {
            $lockedPayment = Payment::query()
                ->where('transaction_id', $midtransOrderId)
                ->lockForUpdate()
                ->first();

            if (! $lockedPayment) {
                return [
                    'http_status' => 404,
                    'status' => 'not_found',
                    'message' => 'Transaksi pembayaran tidak ditemukan.',
                ];
            }

            $lockedInvoice = $lockedPayment->invoice_id
                ? Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->first()
                : null;

            $lockedOrder = $lockedInvoice?->order_id
                ? Order::query()->whereKey($lockedInvoice->order_id)->lockForUpdate()->first()
                : null;

            if (! $lockedInvoice || ! $lockedOrder) {
                return [
                    'http_status' => 404,
                    'status' => 'not_found',
                    'message' => 'Invoice atau pesanan terkait tidak ditemukan.',
                ];
            }

            if (array_key_exists('gross_amount', $payload) && $payload['gross_amount'] !== null && $payload['gross_amount'] !== '') {
                if (! is_numeric($payload['gross_amount'])) {
                    return [
                        'http_status' => 422,
                        'status' => 'amount_mismatch',
                        'message' => 'Format nominal pembayaran tidak valid.',
                    ];
                }

                $reportedAmount = (float) $payload['gross_amount'];
                if (
                    abs($reportedAmount - (float) $lockedInvoice->amount) > 0.01
                    || abs($reportedAmount - (float) $lockedPayment->amount) > 0.01
                ) {
                    return [
                        'http_status' => 422,
                        'status' => 'amount_mismatch',
                        'message' => 'Nominal pembayaran tidak sesuai dengan tagihan invoice.',
                    ];
                }
            }

            $sanitizedIncoming = $this->sanitizeMidtransPayload($payload);
            $existingPayload = is_array($lockedPayment->payload) ? $lockedPayment->payload : [];
            $mergedPayload = array_merge($existingPayload, $sanitizedIncoming, [
                'midtrans_order_id' => $midtransOrderId,
                'midtrans_transaction_id' => is_scalar($payload['transaction_id'] ?? null)
                    ? (string) $payload['transaction_id']
                    : ($existingPayload['midtrans_transaction_id'] ?? null),
                'last_source' => $source,
                'last_synced_at' => now('Asia/Jakarta')->toIso8601String(),
            ]);

            $transactionStatus = strtolower(trim((string) ($payload['transaction_status'] ?? '')));
            $fraudStatus = strtolower(trim((string) ($payload['fraud_status'] ?? '')));

            $mappedStatus = match ($transactionStatus) {
                'settlement' => 'settlement',
                'capture' => $fraudStatus === 'challenge' ? 'pending' : 'settlement',
                'pending' => 'pending',
                'deny' => 'deny',
                'cancel' => 'cancel',
                'expire' => 'expire',
                default => null,
            };

            if ($mappedStatus === null) {
                $lockedPayment->update(['payload' => $mergedPayload]);

                return [
                    'http_status' => 200,
                    'status' => 'ignored_status',
                    'payment_status' => $lockedPayment->payment_status,
                    'message' => 'Notifikasi status pembayaran dicatat.',
                ];
            }

            // Idempotensi & proteksi anti-downgrade bila invoice atau pembayaran sudah lunas
            if (in_array($lockedPayment->payment_status, AdminPaymentService::SUCCESS_STATUSES, true) || $lockedInvoice->status === 'paid') {
                return [
                    'http_status' => 200,
                    'status' => 'already_settled',
                    'payment_status' => $lockedPayment->payment_status,
                    'message' => 'Pembayaran invoice ini sudah terverifikasi lunas.',
                ];
            }

            if ($lockedInvoice->status === 'cancelled' || in_array($lockedOrder->status, ['cancelled', 'rejected', 'refunded'], true)) {
                $mergedPayload['late_webhook_on_closed_order'] = true;
                $lockedPayment->update(['payload' => $mergedPayload]);

                if ($mappedStatus === 'settlement') {
                    $this->notificationService->notifyAdmins(
                        'Pembayaran Masuk pada Pesanan Ditutup',
                        "Midtrans melaporkan settlement untuk transaksi {$midtransOrderId} pada pesanan #{$lockedOrder->order_number} yang sudah berstatus {$lockedOrder->status}. Harap audit dan proses refund manual bila perlu.",
                        route('admin.payments.index')
                    );
                }

                return [
                    'http_status' => 200,
                    'status' => 'order_closed',
                    'payment_status' => $lockedPayment->payment_status,
                    'message' => 'Pesanan terkait sudah ditutup sehingga status tidak dibuka ulang.',
                ];
            }

            $paymentMethod = is_scalar($payload['payment_type'] ?? null) && trim((string) $payload['payment_type']) !== ''
                ? Str::limit(trim((string) $payload['payment_type']), 50, '')
                : $lockedPayment->payment_method;

            if ($mappedStatus === 'settlement') {
                $paidAt = $this->parseMidtransTimestamp(
                    $payload['settlement_time'] ?? ($payload['transaction_time'] ?? null)
                );

                $lockedPayment->update([
                    'payment_status' => 'settlement',
                    'payment_method' => $paymentMethod ?? 'midtrans',
                    'paid_at' => $paidAt,
                    'payload' => $mergedPayload,
                ]);

                Payment::query()
                    ->where('invoice_id', $lockedInvoice->id)
                    ->where('id', '!=', $lockedPayment->id)
                    ->where('payment_status', 'pending')
                    ->update(['payment_status' => 'cancel']);

                $lockedInvoice->update([
                    'status' => 'paid',
                    'paid_at' => $paidAt,
                ]);

                $this->orderService->advanceOrderAfterInvoicePaid($lockedInvoice, $lockedOrder);

                return [
                    'http_status' => 200,
                    'status' => 'settled',
                    'payment_status' => 'settlement',
                    'message' => 'Pembayaran berhasil terverifikasi dan pesanan dilanjutkan.',
                ];
            }

            $lockedPayment->update([
                'payment_status' => $mappedStatus,
                'payment_method' => $paymentMethod,
                'payload' => $mergedPayload,
            ]);

            if ($mappedStatus === 'expire' && $lockedInvoice->due_date !== null && $lockedInvoice->due_date->isPast() && $lockedInvoice->status === 'unpaid') {
                $lockedInvoice->update(['status' => 'expired']);
            }

            $statusMessage = match ($mappedStatus) {
                'pending' => 'Pembayaran masih menunggu penyelesaian di Midtrans.',
                'deny' => 'Pembayaran ditolak oleh penyedia metode pembayaran. Anda dapat mencoba bayar ulang.',
                'cancel' => 'Sesi pembayaran dibatalkan. Anda dapat membuat transaksi baru.',
                'expire' => 'Sesi pembayaran ini telah kedaluwarsa.',
                default => 'Status pembayaran diperbarui.',
            };

            return [
                'http_status' => 200,
                'status' => 'updated',
                'payment_status' => $mappedStatus,
                'message' => $statusMessage,
            ];
        });
    }

    private function buildMidtransItemDetails(Invoice $invoice, int $grossAmount): array
    {
        $items = [];
        $sum = 0;

        foreach ($invoice->items as $item) {
            $qty = max(1, (int) $item->qty);
            $unitPrice = (int) round((float) $item->price);
            if ($unitPrice <= 0) {
                continue;
            }

            $items[] = [
                'id' => 'ITEM-' . $item->id,
                'price' => $unitPrice,
                'quantity' => $qty,
                'name' => Str::limit(trim((string) $item->item_name) ?: 'Item Tagihan', 50, ''),
            ];
            $sum += $unitPrice * $qty;
        }

        if ($items === [] || $sum !== $grossAmount) {
            return [[
                'id' => 'INV-' . $invoice->id,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => Str::limit((string) $invoice->invoice_number, 50, ''),
            ]];
        }

        return $items;
    }

    private function generateUniqueMidtransOrderId(string $invoiceNumber): string
    {
        $sanitizedPrefix = preg_replace('/[^A-Za-z0-9._-]/', '-', $invoiceNumber) ?: 'INV';
        $prefix = Str::limit($sanitizedPrefix, 42, '');

        do {
            $candidate = $prefix . '-' . strtoupper(Str::random(6));
        } while (Payment::query()->where('transaction_id', $candidate)->exists());

        return $candidate;
    }

    private function sanitizeMidtransPayload(array $payload): array
    {
        $clean = [];
        foreach ($payload as $key => $value) {
            if (is_string($key) && preg_match(AdminPaymentService::SENSITIVE_PAYLOAD_PATTERN, $key)) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->sanitizeMidtransPayload($value) : $value;
        }

        return $clean;
    }

    private function parseMidtransTimestamp(mixed $value): Carbon
    {
        $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');

        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse(trim($value), 'Asia/Jakarta')->timezone($appTimezone);
            } catch (\Throwable) {
                // Gunakan waktu server saat format tanggal gateway tidak standar
            }
        }

        return now($appTimezone);
    }
}
