<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>MarketPulse — Masuk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen w-full" style="background:#f7fafa;">

    {{-- Left decorative panel --}}
    <div class="hidden lg:flex relative overflow-hidden" style="flex:1 1 50%;background:linear-gradient(135deg,#004f54 0%,#01696f 100%);min-height:100vh;">
        <div class="absolute inset-0 pointer-events-none" style="background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px;"></div>
        <div class="relative z-10 m-auto w-full" style="max-width:440px;padding:48px 32px;">
            <div class="flex items-center justify-center" style="width:64px;height:64px;background:#ffffff;border-radius:4px;">
                <span style="color:#004f54;font-weight:700;font-size:36px;line-height:1;letter-spacing:-0.02em;">M</span>
            </div>

            <h1 style="font-size:30px;font-weight:700;letter-spacing:-0.02em;line-height:1.15;margin-top:48px;color:#ffffff;">MarketPulse</h1>
            <p style="font-size:16px;line-height:1.5;margin-top:8px;color:rgba(255,255,255,.8);">
                Kelola pelanggan Shopee &amp; TikTok Shop dalam satu dashboard
            </p>

            <ul style="margin-top:64px;display:flex;flex-direction:column;gap:16px;list-style:none;padding:0;">
                @foreach(['Analisis RFM otomatis', 'Import data Shopee &amp; TikTok', 'Follow up pelanggan lebih mudah'] as $feat)
                <li class="flex items-center" style="color:#ffffff;">
                    <span class="flex items-center justify-center shrink-0" style="width:24px;height:24px;border-radius:9999px;background:#97e6ec;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#01696f" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <span style="margin-left:12px;font-size:14px;font-weight:500;">{!! $feat !!}</span>
                </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Right login panel --}}
    <div class="flex flex-col" style="flex:1 1 50%;min-height:100vh;background:#f7fafa;">
        <div class="flex-1 flex items-center justify-center" style="padding:24px;">
            <div style="width:400px;max-width:100%;">
                <h2 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Selamat Datang</h2>
                <p style="font-size:14px;color:#3f4949;margin-top:4px;">Masuk ke akun Anda untuk melanjutkan</p>

                <form method="POST" action="{{ route('login') }}" style="margin-top:32px;">
                    @csrf

                    <div style="display:flex;flex-direction:column;gap:16px;">
                        {{-- Email --}}
                        <div>
                            <label for="email" style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Email</label>
                            <div style="position:relative;">
                                <span style="position:absolute;top:0;bottom:0;left:0;display:flex;align-items:center;padding-left:12px;color:{{ $errors->any() ? '#ba1a1a' : '#6f797a' }};pointer-events:none;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                </span>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    placeholder="nama@perusahaan.com"
                                    class="ds-input"
                                    style="padding-left:40px;{{ $errors->any() ? 'border-color:#ba1a1a;' : '' }}"
                                    required
                                />
                            </div>
                        </div>

                        {{-- Password --}}
                        <div>
                            <label for="password" style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Kata Sandi</label>
                            <div style="position:relative;">
                                <span style="position:absolute;top:0;bottom:0;left:0;display:flex;align-items:center;padding-left:12px;color:{{ $errors->any() ? '#ba1a1a' : '#6f797a' }};pointer-events:none;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                </span>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autocomplete="current-password"
                                    class="ds-input"
                                    style="padding-left:40px;{{ $errors->any() ? 'border-color:#ba1a1a;' : '' }}"
                                    required
                                />
                            </div>
                            @if ($errors->any())
                                <p style="font-size:12px;color:#ba1a1a;margin-top:8px;">Email atau kata sandi salah.</p>
                            @endif
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:16px;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="remember" class="ds-checkbox" />
                            <span style="font-size:14px;font-weight:500;color:#181c1d;">Ingat saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        style="margin-top:24px;width:100%;height:44px;background:#004f54;color:#ffffff;border:none;border-radius:2px;cursor:pointer;font-size:14px;font-weight:500;display:flex;align-items:center;justify-content:center;transition:background 120ms;"
                        onmouseover="this.style.background='#01696f'"
                        onmouseout="this.style.background='#004f54'"
                    >
                        Masuk
                    </button>

                    <p style="font-size:12px;text-align:center;color:#3f4949;margin-top:24px;">
                        MarketPulse v1.0 · © 2026 Sinergi Group
                    </p>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
