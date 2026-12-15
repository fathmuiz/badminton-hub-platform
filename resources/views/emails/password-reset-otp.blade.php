<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode OTP Reset Password</title>
</head>
<body style="margin:0; padding:32px 16px; background-color:#f3f5f2; color:#17251c; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px; margin:0 auto; background-color:#ffffff; border:1px solid #dce3dc;">
        <tr>
            <td style="padding:32px 36px 12px; text-align:center; background-color:#0b2b1a;">
                <p style="margin:0 0 8px; color:#e8bc52; font-size:12px; font-weight:700; letter-spacing:2px; text-transform:uppercase;">Hall GOR Badminton Lebah</p>
                <h1 style="margin:0 0 24px; color:#ffffff; font-size:24px;">Reset Password</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:32px 36px;">
                <p style="margin:0 0 16px; font-size:15px; line-height:1.6;">Kami menerima permintaan untuk mengatur ulang password akun Anda. Masukkan kode berikut pada halaman reset password:</p>
                <div style="margin:24px 0; padding:20px 12px; border:1px solid #dce3dc; background-color:#f6f8f5; text-align:center;">
                    <span style="color:#0b2b1a; font-size:36px; font-weight:800; letter-spacing:10px;">{{ $otp }}</span>
                </div>
                <p style="margin:0 0 20px; color:#526158; font-size:14px; line-height:1.6; text-align:center;">Kode ini berlaku selama <strong>5 menit</strong>.</p>
                <div style="padding:14px 16px; border-left:4px solid #d9a736; background-color:#fff9e9; color:#634d1b; font-size:13px; line-height:1.6;">
                    Demi keamanan, jangan bagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku sebagai petugas Hall GOR Badminton Lebah.
                </div>
                <p style="margin:24px 0 0; color:#526158; font-size:13px; line-height:1.6;">Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah tanpa kode OTP tersebut.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:18px 36px; border-top:1px solid #e8ece7; color:#718076; font-size:12px; text-align:center;">Hall GOR Badminton Lebah · Ciledug, Tangerang</td>
        </tr>
    </table>
</body>
</html>
