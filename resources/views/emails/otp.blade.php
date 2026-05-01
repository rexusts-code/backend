<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px; }
        .header { text-align: center; margin-bottom: 20px; }
        .code { font-size: 32px; font-weight: bold; text-align: center; letter-spacing: 5px; color: #d4af37; margin: 20px 0; }
        .footer { font-size: 12px; color: #888; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>TheBarber</h1>
        </div>
        <p>Halo,</p>
        @if($type === 'register')
            <p>Terima kasih telah mendaftar di TheBarber. Gunakan kode di bawah ini untuk memverifikasi akun Anda:</p>
        @else
            <p>Anda menerima email ini karena kami menerima permintaan reset password untuk akun Anda. Gunakan kode di bawah ini untuk melanjutkan:</p>
        @endif
        
        <div class="code">{{ $code }}</div>
        
        <p>Kode ini akan kadaluarsa dalam 10 menit. Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.</p>
        
        <div class="footer">
            &copy; {{ date('Y') }} TheBarber. All rights reserved.
        </div>
    </div>
</body>
</html>
