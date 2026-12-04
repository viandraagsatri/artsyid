<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Verifikasi Reset Password - Artsy ID</title>
</head>
<body style="margin:0;padding:24px;background-color:#FAFAFA;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#334155;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:520px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:16px;overflow:hidden;">
        <tr>
            <td style="background-color:#FDF1A9;padding:20px 28px;border-bottom:1px solid #FCE67B;">
                <h1 style="margin:0;font-size:20px;font-weight:800;color:#1E293B;">Artsy.ID</h1>
                <p style="margin:4px 0 0;font-size:12px;color:#483D34;">Verifikasi Reset Password</p>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 12px;font-size:15px;color:#1E293B;">Halo <strong>{{ $userName }}</strong>,</p>
                <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;">
                    Kami menerima permintaan untuk mengatur ulang password akun Artsy ID kamu. Masukkan kode verifikasi 6 digit berikut pada halaman reset password:
                </p>

                <div style="background-color:#FFFDF0;border:2px dashed #FCE67B;border-radius:12px;padding:18px;text-align:center;margin:0 0 20px;">
                    <span style="display:inline-block;font-size:30px;font-weight:800;letter-spacing:8px;color:#1E293B;font-family:monospace;">
                        {{ $otpCode }}
                    </span>
                </div>

                <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#334155;">
                    Kode ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong> dan hanya dapat digunakan satu kali. Demi keamanan, jangan bagikan kode ini kepada siapa pun.
                </p>
                <p style="margin:0;font-size:12px;line-height:1.6;color:#64748B;">
                    Jika kamu tidak merasa meminta reset password, kamu bisa mengabaikan email ini dan password akunmu tidak akan berubah.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
