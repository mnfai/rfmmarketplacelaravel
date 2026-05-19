<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ config('app.name', 'MarketPulse') }}{{ isset($title) ? ' — ' . $title : '' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="background:#f7fafa;color:#181c1d;">

<aside class="fixed top-0 left-0 h-screen flex flex-col" style="width:256px;background:#ffffff;border-right:1px solid #bec8c9;z-index:20;">
    <div class="flex items-center" style="gap:12px;padding:0 16px;border-bottom:1px solid #bec8c9;height:64px;">
        <div class="flex items-center justify-center shrink-0" style="width:40px;height:40px;background:#004f54;border-radius:4px;">
            <span style="color:#ffffff;font-weight:700;font-size:22px;line-height:1;letter-spacing:-0.02em;">M</span>
        </div>
        <div class="flex flex-col" style="line-height:1.15;">
            <span style="font-size:20px;font-weight:600;color:#181c1d;">MarketPulse</span>
            <span style="font-size:12px;color:#3f4949;">CRM Management</span>
        </div>
    </div>
    <nav class="flex flex-col" style="padding-top:8px;">
        @php
            $navItems = [
                ['route' => 'dashboard',       'label' => 'Dashboard',       'prefix' => 'dashboard'],
                ['route' => 'pelanggan.index',  'label' => 'Pelanggan',       'prefix' => 'pelanggan'],
                ['route' => 'analisis-produk',  'label' => 'Analisis Produk', 'prefix' => 'analisis'],
                ['route' => 'import.index',     'label' => 'Import',          'prefix' => 'import'],
                ['route' => 'follow-up.index',  'label' => 'Follow-Up',       'prefix' => 'follow-up'],
            ];
            $cr = request()->route()?->getName() ?? '';
        @endphp
        @foreach($navItems as $ni)
        @php $active = str_starts_with($cr, $ni['prefix']); @endphp
        <a href="{{ route($ni['route']) }}" style="height:48px;display:flex;align-items:center;gap:12px;padding:0 12px;font-size:14px;font-weight:500;text-decoration:none;border-left:4px solid {{ $active ? '#01696f' : 'transparent' }};background:{{ $active ? '#f1f4f4' : 'transparent' }};color:{{ $active ? '#01696f' : '#181c1d' }};transition:background 120ms;" onmouseover="if(!{{ $active ? 'true' : 'false' }})this.style.background='#f1f4f4'" onmouseout="if(!{{ $active ? 'true' : 'false' }})this.style.background='transparent'">
            @include('components.lucide', ['icon' => match($ni['prefix']) { 'dashboard' => 'layout-dashboard', 'pelanggan' => 'users', 'analisis' => 'bar-chart-2', 'import' => 'upload', 'follow-up' => 'message-circle', default => 'circle' }, 'size' => 20, 'color' => $active ? '#01696f' : '#3f4949'])
            {{ $ni['label'] }}
        </a>
        @endforeach
        @if(auth()->user()->isAdmin())
        @php $active = str_starts_with($cr, 'pengaturan'); @endphp
        <a href="{{ route('pengaturan.index') }}" style="height:48px;display:flex;align-items:center;gap:12px;padding:0 12px;font-size:14px;font-weight:500;text-decoration:none;border-left:4px solid {{ $active ? '#01696f' : 'transparent' }};background:{{ $active ? '#f1f4f4' : 'transparent' }};color:{{ $active ? '#01696f' : '#181c1d' }};" onmouseover="if(!{{ $active ? 'true' : 'false' }})this.style.background='#f1f4f4'" onmouseout="if(!{{ $active ? 'true' : 'false' }})this.style.background='transparent'">
            @include('components.lucide', ['icon' => 'settings', 'size' => 20, 'color' => $active ? '#01696f' : '#3f4949'])
            Pengaturan
        </a>
        @endif
    </nav>
    <div style="flex:1;"></div>
    <div style="padding:16px;border-top:1px solid #bec8c9;"><p style="font-size:12px;color:#3f4949;">v1.0 · Sinergi Group</p></div>
</aside>

<header class="fixed top-0 flex items-center" style="left:256px;right:0;height:64px;background:#ffffff;border-bottom:1px solid #bec8c9;padding:0 24px;z-index:10;gap:16px;"
    x-data="notificationBell()" x-init="init()">
    <div class="relative" style="width:320px;">
        <span style="position:absolute;top:0;bottom:0;left:0;display:flex;align-items:center;padding-left:12px;color:#6f797a;pointer-events:none;">
            @include('components.lucide', ['icon' => 'search', 'size' => 18, 'color' => '#6f797a'])
        </span>
        <input type="text" placeholder="Cari pelanggan, pesanan..." style="height:40px;background:#ebeeee;border:0;border-radius:2px;padding:0 12px 0 40px;font-size:14px;color:#181c1d;width:100%;outline:none;" />
    </div>
    <div style="flex:1;"></div>

    <div style="position:relative;">
        <button class="icon-btn" @click="toggle()" :style="open ? 'background:#ebeeee' : ''">
            @include('components.lucide', ['icon' => 'bell', 'size' => 20, 'color' => '#3f4949'])
            <span x-show="unreadCount > 0" style="position:absolute;top:8px;right:8px;width:8px;height:8px;border-radius:12px;background:#ba1a1a;box-shadow:0 0 0 2px #ffffff;"></span>
        </button>
        <div x-show="open" x-cloak @click.outside="open=false" style="position:absolute;top:48px;right:0;width:400px;background:#ffffff;border:1px solid #bec8c9;border-radius:2px;box-shadow:0 4px 16px rgba(0,0,0,.08);z-index:30;overflow:hidden;">
            <div class="flex items-center justify-between" style="height:48px;padding:0 16px;border-bottom:1px solid #bec8c9;">
                <span style="font-size:14px;font-weight:500;color:#181c1d;">Notifikasi</span>
                <button @click="markAllRead()" style="font-size:12px;color:#004f54;font-weight:500;background:none;border:none;cursor:pointer;">Tandai semua dibaca</button>
            </div>
            <div style="max-height:320px;overflow-y:auto;">
                <template x-for="n in notifications" :key="n.id">
                    <a :href="n.data?.redirect_url || '/follow-up'" @click.prevent="markRead(n.id, n.data?.redirect_url)" style="display:flex;align-items:center;height:auto;min-height:64px;padding:12px 16px;text-decoration:none;gap:12px;border-bottom:1px solid #bec8c9;" :style="n.read_at ? 'background:#ffffff;border-left:3px solid transparent;' : 'background:#f1f4f4;border-left:3px solid #01696f;'">
                        <span class="flex items-center justify-center shrink-0" style="width:32px;height:32px;border-radius:12px;background:#ffdad6;">
                            @include('components.lucide', ['icon' => 'clock', 'size' => 16, 'color' => '#ba1a1a'])
                        </span>
                        <div class="flex flex-col" style="flex:1;min-width:0;line-height:1.3;">
                            <span style="font-size:14px;color:#181c1d;" :style="n.read_at ? 'font-weight:400' : 'font-weight:500'" x-text="n.title"></span>
                            <span style="font-size:12px;color:#3f4949;margin-top:2px;" x-text="n.body"></span>
                        </div>
                        <span x-show="!n.read_at" style="width:8px;height:8px;border-radius:12px;background:#01696f;flex-shrink:0;"></span>
                    </a>
                </template>
                <div x-show="notifications.length === 0" style="padding:32px 16px;text-align:center;font-size:14px;color:#6f797a;">Tidak ada notifikasi</div>
            </div>
            <a href="/follow-up?tab=perjalanan&status=pending&overdue=1" style="display:flex;align-items:center;justify-content:center;height:44px;color:#004f54;font-size:12px;font-weight:500;text-decoration:none;border-top:1px solid #bec8c9;background:#ffffff;" onmouseover="this.style.background='#f1f4f4'" onmouseout="this.style.background='#ffffff'">Lihat semua notifikasi →</a>
        </div>
    </div>

    <button class="icon-btn" title="Pengaturan">@include('components.lucide', ['icon' => 'settings', 'size' => 20, 'color' => '#3f4949'])</button>
    <button class="icon-btn" title="Bantuan">@include('components.lucide', ['icon' => 'help-circle', 'size' => 20, 'color' => '#3f4949'])</button>

    {{-- User avatar + dropdown --}}
    <div style="position:relative;" x-data="{open:false}">
        <button @click="open=!open" style="width:40px;height:40px;border-radius:12px;background:#97e6ec;color:#01696f;font-weight:600;font-size:14px;margin-left:4px;flex-shrink:0;cursor:pointer;border:none;display:flex;align-items:center;justify-content:center;" title="{{ auth()->user()->name }}">
            {{ auth()->user()->initials }}
        </button>
        <div x-show="open" x-cloak @click.outside="open=false"
             style="position:absolute;top:calc(100% + 8px);right:0;width:220px;background:#ffffff;border:1px solid #bec8c9;border-radius:2px;box-shadow:0 4px 16px rgba(0,0,0,.08);z-index:30;overflow:hidden;">
            <div style="padding:12px 16px;border-bottom:1px solid #bec8c9;">
                <div style="font-size:14px;font-weight:500;color:#181c1d;">{{ auth()->user()->name }}</div>
                <div style="font-size:12px;color:#6f797a;margin-top:2px;">{{ auth()->user()->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" style="width:100%;height:40px;padding:0 16px;display:flex;align-items:center;gap:10px;background:none;border:none;cursor:pointer;font-size:14px;color:#181c1d;text-align:left;"
                        onmouseover="this.style.background='#f1f4f4'" onmouseout="this.style.background='none'">
                    @include('components.lucide', ['icon' => 'arrow-right', 'size' => 16, 'color' => '#6f797a'])
                    Keluar
                </button>
            </form>
        </div>
    </div>
</header>

<main style="margin-left:256px;padding-top:64px;">
    <div style="padding:24px;">
        {{ $slot }}
    </div>
</main>

<script>
function notificationBell() {
    return {
        open: false,
        notifications: [],
        unreadCount: 0,
        init() {
            this.fetchNotifications();
            setInterval(() => this.fetchNotifications(), 5 * 60 * 1000);
        },
        toggle() { this.open = !this.open; },
        async fetchNotifications() {
            try {
                const r = await fetch('/api/notifications', {headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
                if (!r.ok) return;
                const d = await r.json();
                this.notifications = d.notifications ?? [];
                this.unreadCount   = d.unread_count  ?? 0;
            } catch(e) {}
        },
        async markRead(id, url) {
            try {
                await fetch(`/api/notifications/${id}/read`, {method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
                const n = this.notifications.find(n => n.id === id);
                if (n) n.read_at = new Date().toISOString();
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            } catch(e) {}
            if (url) window.location.href = url;
        },
        async markAllRead() {
            try {
                await fetch('/api/notifications/read-all', {method:'PATCH',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
                this.notifications.forEach(n => n.read_at = new Date().toISOString());
                this.unreadCount = 0;
            } catch(e) {}
        },
    };
}
</script>
</body>
</html>
