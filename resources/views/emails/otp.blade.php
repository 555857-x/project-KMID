<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:24px;background:#f5f7fb;font-family:Arial,Helvetica,sans-serif;color:#1F1F1F;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;margin:0 auto;background:#ffffff;border-radius:16px;padding:32px;">
        <tr><td>
            <p style="margin:0 0 4px;font-size:13px;font-weight:bold;color:#004ADA;letter-spacing:1px;">KMID UGM</p>
            <h1 style="margin:0 0 16px;font-size:22px;">
                {{ $purpose === 'reset' ? 'Reset kata sandi' : 'Verifikasi email pendaftaran' }}
            </h1>
            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#5A5A5A;">
                {{ $purpose === 'reset'
                    ? 'Seseorang meminta reset kata sandi akun KMID dengan email ini. Masukkan kode berikut untuk melanjutkan:'
                    : 'Terima kasih sudah mendaftar di KMID. Masukkan kode berikut untuk memverifikasi email kamu:' }}
            </p>
            <p style="margin:0 0 20px;font-size:34px;font-weight:bold;letter-spacing:10px;color:#1F1F1F;text-align:center;background:#F3F6FF;border-radius:12px;padding:16px 0;">{{ $code }}</p>
            <p style="margin:0 0 8px;font-size:13px;color:#5A5A5A;">Kode berlaku selama {{ $minutes }} menit. Jangan bagikan kode ini ke siapa pun, termasuk pengurus KMID.</p>
            <p style="margin:0;font-size:13px;color:#5A5A5A;">Kalau kamu tidak merasa meminta kode ini, abaikan saja email ini.</p>
        </td></tr>
    </table>
</body>
</html>
