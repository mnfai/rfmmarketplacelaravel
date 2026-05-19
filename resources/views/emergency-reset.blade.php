<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Emergency Reset — MarketPulse</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="background:#f7fafa;display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <div style="width:400px;background:#ffffff;border:1px solid #bec8c9;border-radius:2px;padding:32px;">
        <h1 style="font-size:20px;font-weight:600;color:#181c1d;margin-bottom:4px;">Emergency Reset</h1>
        <p style="font-size:13px;color:#6e3815;margin-bottom:24px;">⚠ Aksi ini tidak dapat diurungkan.</p>

        <form method="POST" action="{{ route('emergency-reset.post') . '?token=' . request('token') }}">
            @csrf
            <input type="hidden" name="token" value="{{ request('token') }}" />

            @if($errors->any())
            <div style="padding:12px;background:#ffdad6;border:1px solid #ba1a1a;border-radius:2px;font-size:14px;color:#93000a;margin-bottom:16px;">
                {{ $errors->first() }}
            </div>
            @endif

            <div style="display:flex;flex-direction:column;gap:16px;">
                <div>
                    <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="ds-input" required />
                </div>
                <div>
                    <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Password Baru</label>
                    <input type="password" name="password" class="ds-input" minlength="8" required />
                </div>
            </div>

            <button type="submit" class="ds-btn-primary" style="margin-top:24px;width:100%;justify-content:center;">Reset Password</button>
        </form>
    </div>
</body>
</html>
