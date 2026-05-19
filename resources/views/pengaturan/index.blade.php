<x-app-layout>
    <x-slot name="title">Pengaturan</x-slot>

    <div>
        <h1 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Pengaturan</h1>
        <p style="font-size:14px;color:#3f4949;margin-top:4px;">Kelola pengguna dan akses sistem</p>
    </div>

    @if(session('success'))
    <div style="margin-top:16px;padding:12px 16px;background:#d4edda;border:1px solid #15803d;border-radius:2px;color:#155724;font-size:14px;">
        {{ session('success') }}
    </div>
    @endif

    {{-- Tabs --}}
    <div style="display:flex;border-bottom:1px solid #bec8c9;margin-top:16px;">
        @foreach([['pengguna','Pengguna'],['profil','Profil Saya'],['tentang','Tentang Aplikasi']] as [$tid,$tlabel])
        <button onclick="showTab('{{ $tid }}')" id="tab-{{ $tid }}" style="height:44px;padding:0 16px;display:inline-flex;align-items:center;font-size:14px;font-weight:500;cursor:pointer;background:none;border:none;border-bottom:2px solid transparent;margin-bottom:-1px;color:#3f4949;transition:background 120ms;">{{ $tlabel }}</button>
        @endforeach
    </div>

    {{-- Tab: Pengguna --}}
    <div id="pane-pengguna" style="margin-top:24px;">
        <div class="flex items-start justify-between">
            <div>
                <h2 style="font-size:20px;font-weight:600;color:#181c1d;">Daftar Pengguna</h2>
                <p style="font-size:12px;color:#3f4949;margin-top:4px;">{{ $users->count() }} pengguna aktif</p>
            </div>
            <button x-data @click="$dispatch('open-add-modal')" class="ds-btn-primary">
                @include('components.lucide', ['icon' => 'user-plus', 'size' => 16, 'color' => '#ffffff'])
                Tambah Pengguna
            </button>
        </div>

        <div class="ds-card" style="margin-top:16px;">
            <table class="ds-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Dibuat</th>
                        <th style="width:80px;text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                    @php $ini = strtoupper(collect(explode(' ', $u->name))->take(2)->map(fn($w) => isset($w[0]) ? $w[0] : '')->implode('')); @endphp
                    <tr>
                        <td>
                            <div class="flex items-center" style="gap:12px;">
                                <span style="width:32px;height:32px;border-radius:12px;background:#97e6ec;color:#01696f;display:inline-flex;align-items:center;justify-content:center;font-weight:600;font-size:13px;flex-shrink:0;">{{ $ini }}</span>
                                <div>
                                    <div style="color:#181c1d;font-weight:500;">{{ $u->name }}</div>
                                    <div style="font-size:12px;color:#3f4949;">Aktif</div>
                                </div>
                            </div>
                        </td>
                        <td style="color:#181c1d;">{{ $u->email }}</td>
                        <td>
                            <span class="pill" style="{{ $u->role === 'admin' ? 'background:#ede9fe;color:#5b21b6;' : 'background:#d6e0f4;color:#1a3a7a;' }}">
                                {{ $u->role === 'admin' ? 'Admin' : 'Staff' }}
                            </span>
                        </td>
                        <td style="color:#3f4949;">@idDate($u->created_at)</td>
                        <td style="text-align:right;position:relative;">
                            <div x-data="{open:false}" style="position:relative;display:inline-block;">
                                <button @click="open=!open" :class="open ? 'is-open' : ''" style="width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;background:transparent;border:0;border-radius:2px;color:#3f4949;cursor:pointer;" onmouseover="this.style.background='#ebeeee'" onmouseout="this.style.background='transparent'">
                                    @include('components.lucide', ['icon' => 'more-vertical', 'size' => 16, 'color' => '#3f4949'])
                                </button>
                                <div x-show="open" @click.outside="open=false" style="position:absolute;z-index:30;width:200px;right:0;top:calc(100% + 4px);background:#ffffff;border:1px solid #bec8c9;border-radius:2px;box-shadow:0 4px 16px rgba(24,28,29,.1);padding:4px 0;">
                                    <button @click="open=false; $dispatch('open-reset-modal', {id:{{ $u->id }}, name:'{{ addslashes($u->name) }}', email:'{{ $u->email }}'})" style="width:100%;height:36px;display:flex;align-items:center;padding:0 12px;gap:10px;font-size:14px;color:#181c1d;cursor:pointer;background:none;border:none;" onmouseover="this.style.background='#f1f4f4'" onmouseout="this.style.background='transparent'">
                                        @include('components.lucide', ['icon' => 'key', 'size' => 16, 'color' => '#3f4949'])
                                        Reset Password
                                    </button>
                                    <div style="height:1px;background:#bec8c9;margin:4px 0;"></div>
                                    <button style="width:100%;height:36px;display:flex;align-items:center;padding:0 12px;gap:10px;font-size:14px;color:#ba1a1a;cursor:pointer;background:none;border:none;" onmouseover="this.style.background='#fff5f4'" onmouseout="this.style.background='transparent'">
                                        @include('components.lucide', ['icon' => 'user-x', 'size' => 16, 'color' => '#ba1a1a'])
                                        Nonaktifkan
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Other tabs placeholder --}}
    <div id="pane-profil" style="display:none;margin-top:24px;">
        <div class="ds-card" style="padding:48px;text-align:center;"><p style="font-size:14px;color:#3f4949;">Bagian ini akan tersedia di versi berikutnya.</p></div>
    </div>
    <div id="pane-tentang" style="display:none;margin-top:24px;">
        <div class="ds-card" style="padding:48px;text-align:center;"><p style="font-size:14px;color:#3f4949;">Bagian ini akan tersedia di versi berikutnya.</p></div>
    </div>

    {{-- Add User Modal --}}
    <div x-data="{ open: false, showPw: false }" @open-add-modal.window="open=true" x-show="open" x-cloak @click.self="open=false" class="fixed inset-0 flex items-center justify-center p-4" style="background:rgba(0,0,0,.6);backdrop-filter:blur(2px);z-index:50;">
        <div @click.stop style="background:#ffffff;border-radius:2px;box-shadow:0 25px 50px -12px rgba(0,0,0,.35);outline:1px solid rgba(0,0,0,.06);overflow:hidden;width:100%;max-width:480px;">
            <div style="height:56px;padding:0 24px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #bec8c9;">
                <h3 style="font-size:20px;font-weight:600;color:#181c1d;">Tambah Pengguna Baru</h3>
                <button @click="open=false" class="icon-btn" style="width:32px;height:32px;">@include('components.lucide', ['icon' => 'x', 'size' => 18, 'color' => '#3f4949'])</button>
            </div>
            <form method="POST" action="{{ route('pengaturan.users.store') }}">
                @csrf
                <div style="padding:24px;display:flex;flex-direction:column;gap:16px;">
                    <div>
                        <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Nama</label>
                        <input type="text" name="name" class="ds-input" placeholder="Nama lengkap" required />
                    </div>
                    <div>
                        <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Email</label>
                        <input type="email" name="email" class="ds-input" placeholder="nama@sinergigroup.id" required />
                    </div>
                    <div>
                        <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Password</label>
                        <div style="position:relative;">
                            <input :type="showPw ? 'text' : 'password'" name="password" class="ds-input" style="padding-right:44px;" placeholder="Minimal 8 karakter" required />
                            <button type="button" @click="showPw=!showPw" style="position:absolute;top:0;right:0;width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;background:transparent;border:0;color:#3f4949;cursor:pointer;">
                                @include('components.lucide', ['icon' => 'eye', 'size' => 18, 'color' => '#3f4949'])
                            </button>
                        </div>
                    </div>
                    <div>
                        <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Role</label>
                        <select name="role" class="ds-select" style="width:100%;height:44px;padding:0 36px 0 12px;">
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div style="height:64px;padding:0 24px;display:flex;align-items:center;justify-content:flex-end;gap:12px;border-top:1px solid #bec8c9;">
                    <button type="button" @click="open=false" class="ds-btn-secondary">Batal</button>
                    <button type="submit" class="ds-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reset Password Modal --}}
    <div x-data="{ open: false, userId: null, userName: '', userEmail: '', showPw: false }" @open-reset-modal.window="open=true;userId=$event.detail.id;userName=$event.detail.name;userEmail=$event.detail.email" x-show="open" x-cloak @click.self="open=false" class="fixed inset-0 flex items-center justify-center p-4" style="background:rgba(0,0,0,.6);backdrop-filter:blur(2px);z-index:50;">
        <div @click.stop style="background:#ffffff;border-radius:2px;box-shadow:0 25px 50px -12px rgba(0,0,0,.35);outline:1px solid rgba(0,0,0,.06);overflow:hidden;width:100%;max-width:440px;">
            <div style="height:56px;padding:0 24px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #bec8c9;">
                <h3 style="font-size:20px;font-weight:600;color:#181c1d;">Reset Password</h3>
                <button @click="open=false" class="icon-btn" style="width:32px;height:32px;">@include('components.lucide', ['icon' => 'x', 'size' => 18, 'color' => '#3f4949'])</button>
            </div>
            <template x-if="userId">
                <form :action="`/pengaturan/users/${userId}/password`" method="POST">
                    @csrf
                    @method('PATCH')
                    <div style="padding:24px;">
                        <div style="background:#f1f4f4;border:1px solid #bec8c9;border-radius:2px;padding:12px;display:flex;align-items:flex-start;gap:10px;margin-bottom:24px;">
                            @include('components.lucide', ['icon' => 'alert-triangle', 'size' => 16, 'color' => '#6e3815'])
                            <p style="font-size:12px;color:#3f4949;margin:0;">Password baru akan menggantikan password lama untuk pengguna ini.</p>
                        </div>
                        <div style="margin-bottom:16px;">
                            <span style="font-size:12px;color:#3f4949;">Pengguna</span>
                            <p style="font-size:14px;color:#181c1d;margin-top:4px;" x-text="userName + ' (' + userEmail + ')'"></p>
                        </div>
                        <div>
                            <label style="display:block;font-size:14px;font-weight:500;color:#181c1d;margin-bottom:4px;">Password Baru</label>
                            <div style="position:relative;">
                                <input :type="showPw ? 'text' : 'password'" name="password" class="ds-input" style="padding-right:44px;" placeholder="Masukkan password baru" required minlength="8" />
                                <button type="button" @click="showPw=!showPw" style="position:absolute;top:0;right:0;width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;background:transparent;border:0;color:#3f4949;cursor:pointer;">
                                    @include('components.lucide', ['icon' => 'eye', 'size' => 18, 'color' => '#3f4949'])
                                </button>
                            </div>
                            <p style="font-size:12px;color:#3f4949;margin-top:8px;">Minimal 8 karakter, mengandung huruf dan angka</p>
                        </div>
                    </div>
                    <div style="height:64px;padding:0 24px;display:flex;align-items:center;justify-content:flex-end;gap:12px;border-top:1px solid #bec8c9;">
                        <button type="button" @click="open=false" class="ds-btn-secondary">Batal</button>
                        <button type="submit" class="ds-btn-primary">Reset Password</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <script>
    function showTab(id) {
        ['pengguna','profil','tentang'].forEach(t => {
            document.getElementById('pane-'+t).style.display = t === id ? 'block' : 'none';
            const btn = document.getElementById('tab-'+t);
            if (t === id) {
                btn.style.color = '#004f54';
                btn.style.borderBottomColor = '#01696f';
                btn.style.fontWeight = '600';
            } else {
                btn.style.color = '#3f4949';
                btn.style.borderBottomColor = 'transparent';
                btn.style.fontWeight = '500';
            }
        });
    }
    showTab('pengguna');
    </script>
</x-app-layout>
