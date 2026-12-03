<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Http\Requests\Artist\StoreCommissionAddonRequest;
use App\Http\Requests\Artist\StoreCommissionMenuRequest;
use App\Http\Requests\Artist\UpdateCommissionAddonRequest;
use App\Http\Requests\Artist\UpdateCommissionMenuRequest;
use App\Models\CommissionAddon;
use App\Models\CommissionMenu;
use App\Models\CommissionSample;
use App\Services\ArtistCommissionMenuService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommissionMenuController extends Controller
{
    public function __construct(
        private readonly ArtistCommissionMenuService $commissionMenuService
    ) {
    }

    public function index(Request $request): View
    {
        $artist = $request->user();
        $errorBag = $request->session()->get('errors');

        $data = $this->commissionMenuService->buildIndexViewData(
            $artist,
            [
                'status' => $request->query('status', 'all'),
                'category_id' => $request->query('category_id'),
                'request_type' => $request->query('request_type', 'all'),
                'search' => $request->query('search', ''),
            ],
            [
                'has_addon_store_errors' => $errorBag instanceof ViewErrorBag && $errorBag->getBag('addonStore')->isNotEmpty(),
                'has_addon_update_errors' => $errorBag instanceof ViewErrorBag && $errorBag->getBag('addonUpdate')->isNotEmpty(),
                'flash_open_menu_id' => $request->session()->get('open_addon_menu_id'),
                'old_input' => $request->old(),
            ]
        );

        return view('artist.menus.index', $data);
    }

    public function create_menu(Request $request): View
    {
        $categories = $this->commissionMenuService->getCategories();
        $form = $this->commissionMenuService->buildFormViewData(null, $request->old());

        return view('artist.menus.form_create_menu', compact('categories', 'form'));
    }

    public function store(StoreCommissionMenuRequest $request): RedirectResponse
    {
        $artist = $request->user();
        $sampleFiles = $request->file('samples', []);
        if (! is_array($sampleFiles)) {
            $sampleFiles = $sampleFiles ? [$sampleFiles] : [];
        }

        try {
            $menu = $this->commissionMenuService->createMenu($artist, $request->validated(), $sampleFiles);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['menu' => $e->getMessage()]);
        }

        return redirect()
            ->route('artist.menus.index')
            ->with('success', 'Paket menu komisi "' . $menu->title . '" berhasil ditambahkan.');
    }

    public function edit(Request $request, CommissionMenu $menu): View
    {
        $artist = $request->user();
        $menu = $this->commissionMenuService->getMenuForEdit($artist, $menu);
        $categories = $this->commissionMenuService->getCategories();
        $form = $this->commissionMenuService->buildFormViewData($menu, $request->old());

        return view('artist.menus.edit', compact('menu', 'categories', 'form'));
    }

    public function update(UpdateCommissionMenuRequest $request, CommissionMenu $menu): RedirectResponse
    {
        $artist = $request->user();
        $validated = $request->validated();
        $sampleFiles = $request->file('samples', []);
        if (! is_array($sampleFiles)) {
            $sampleFiles = $sampleFiles ? [$sampleFiles] : [];
        }
        $removeSampleIds = $validated['remove_sample_ids'] ?? [];

        try {
            $updated = $this->commissionMenuService->updateMenu($artist, $menu, $validated, $sampleFiles, $removeSampleIds);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['menu' => $e->getMessage()]);
        }

        return redirect()
            ->route('artist.menus.index')
            ->with('success', 'Perubahan pada paket "' . $updated->title . '" berhasil disimpan.');
    }

    public function toggle(Request $request, CommissionMenu $menu): RedirectResponse
    {
        $artist = $request->user();
        $updated = $this->commissionMenuService->toggleActive($artist, $menu);

        if ($updated->is_active) {
            $message = $updated->available_slots === 0
                ? 'Paket "' . $updated->title . '" berhasil diaktifkan kembali. Tambahkan jumlah slot di menu Edit agar client dapat memesan.'
                : 'Paket "' . $updated->title . '" berhasil diaktifkan dan tampil di katalog publik.';
        } else {
            $message = 'Slot paket "' . $updated->title . '" berhasil ditutup sementara dari katalog publik.';
        }

        return $this->redirectToMenusIndex()
            ->with('success', $message);
    }

    public function destroy(Request $request, CommissionMenu $menu): RedirectResponse
    {
        $artist = $request->user();
        $title = $menu->title;

        try {
            $this->commissionMenuService->deleteMenu($artist, $menu);
        } catch (DomainException $e) {
            return redirect()
                ->route('artist.menus.index')
                ->withErrors(['menu' => $e->getMessage()]);
        }

        return redirect()
            ->route('artist.menus.index')
            ->with('success', 'Paket menu komisi "' . $title . '" berhasil dihapus.');
    }

    public function storeAddon(StoreCommissionAddonRequest $request, CommissionMenu $menu): RedirectResponse
    {
        $artist = $request->user();

        try {
            $addon = $this->commissionMenuService->storeAddon($artist, $menu, $request->validated());
        } catch (DomainException $e) {
            return $this->redirectToMenusIndex()
                ->withInput()
                ->with('open_addon_menu_id', $menu->id)
                ->withErrors(['addon' => $e->getMessage()], 'addonStore');
        }

        return $this->redirectToMenusIndex()
            ->with('open_addon_menu_id', $menu->id)
            ->with('addon_success', 'Add-on "' . $addon->title . '" berhasil ditambahkan ke paket "' . $menu->title . '".')
            ->with('success', 'Add-on "' . $addon->title . '" berhasil ditambahkan.');
    }

    public function updateAddon(UpdateCommissionAddonRequest $request, CommissionMenu $menu, CommissionAddon $addon): RedirectResponse
    {
        $artist = $request->user();
        $updated = $this->commissionMenuService->updateAddon($artist, $menu, $addon, $request->validated());

        return $this->redirectToMenusIndex()
            ->with('open_addon_menu_id', $menu->id)
            ->with('addon_success', 'Add-on "' . $updated->title . '" berhasil diperbarui.')
            ->with('success', 'Add-on "' . $updated->title . '" berhasil diperbarui.');
    }

    public function destroyAddon(Request $request, CommissionMenu $menu, CommissionAddon $addon): RedirectResponse
    {
        $artist = $request->user();
        $title = $addon->title;
        $this->commissionMenuService->deleteAddon($artist, $menu, $addon);

        return $this->redirectToMenusIndex()
            ->with('open_addon_menu_id', $menu->id)
            ->with('addon_success', 'Add-on "' . $title . '" berhasil dihapus dari paket.')
            ->with('success', 'Add-on "' . $title . '" berhasil dihapus.');
    }

    public function destroySample(Request $request, CommissionMenu $menu, CommissionSample $sample): RedirectResponse
    {
        $artist = $request->user();
        $this->commissionMenuService->deleteSample($artist, $menu, $sample);

        return redirect()
            ->route('artist.menus.edit', $menu)
            ->with('success', 'Sampel gambar berhasil dihapus.');
    }

    public function showSample(int $artistId, string $filename): StreamedResponse
    {
        return $this->commissionMenuService->servePublicSample($artistId, $filename);
    }

    private function redirectToMenusIndex(): RedirectResponse
    {
        $previous = url()->previous();
        $indexUrl = route('artist.menus.index');

        $prevParts = parse_url($previous);
        $indexParts = parse_url($indexUrl);

        if (
            is_array($prevParts)
            && is_array($indexParts)
            && ($prevParts['scheme'] ?? null) === ($indexParts['scheme'] ?? null)
            && ($prevParts['host'] ?? null) === ($indexParts['host'] ?? null)
            && ($prevParts['port'] ?? null) === ($indexParts['port'] ?? null)
            && ($prevParts['path'] ?? null) === ($indexParts['path'] ?? null)
        ) {
            return redirect()->to($previous);
        }

        return redirect()->route('artist.menus.index');
    }
}
