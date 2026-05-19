<x-app-layout>
    <x-slot name="title">Import Data</x-slot>

    <div>
        <h1 style="font-size:24px;font-weight:600;letter-spacing:-0.01em;color:#181c1d;">Import Data</h1>
        <p style="font-size:14px;color:#3f4949;margin-top:4px;">Upload file ekspor dari Shopee Seller Center atau TikTok Shop Seller Center</p>
    </div>

    @if(session('success'))
    <div style="margin-top:16px;padding:12px 16px;background:#d4edda;border:1px solid #15803d;border-radius:2px;color:#155724;font-size:14px;">
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div style="margin-top:16px;padding:12px 16px;background:#ffdad6;border:1px solid #ba1a1a;border-radius:2px;color:#93000a;font-size:14px;">
        {{ session('error') }}
    </div>
    @endif

    {{-- Upload cards --}}
    <div style="display:flex;gap:16px;margin-top:24px;">

        @foreach([
            ['shopee', 'Shopee',     'S', route('import.shopee.stream'), route('import.shopee')],
            ['tiktok', 'TikTok Shop','T', route('import.tiktok.stream'), route('import.tiktok')],
        ] as [$platform, $label, $letter, $streamUrl, $fallbackUrl])
        @php $lastLog = $platform === 'shopee' ? $lastShopee : $lastTiktok; @endphp

        <div class="ds-card" style="padding:24px;flex:1;" x-data="importCard('{{ $platform }}', '{{ $streamUrl }}', '{{ $fallbackUrl }}')">
            <div class="flex items-center" style="gap:12px;">
                <span class="platform-badge {{ $platform }}" style="width:32px;height:32px;font-size:16px;">{{ $letter }}</span>
                <div>
                    <div style="font-size:20px;font-weight:600;color:#181c1d;">{{ $label }}</div>
                    <div style="font-size:12px;color:#3f4949;">Format .xlsx dari Seller Center</div>
                </div>
            </div>

            <div style="margin-top:20px;">
                <label :for="'{{ $platform }}-file'" class="dropzone" :class="{'is-busy': busy}" style="cursor:pointer;" @dragover.prevent @drop.prevent="onDrop($event)">
                    <template x-if="!busy">
                        @include('components.lucide', ['icon' => 'upload', 'size' => 32, 'color' => '#3f4949'])
                        <div style="margin-top:8px;">
                            <p style="font-size:14px;font-weight:500;color:#181c1d;">Klik untuk pilih file</p>
                            <p style="font-size:12px;color:#3f4949;margin-top:4px;">atau seret ke sini</p>
                        </div>
                        <p x-show="!fileName" style="font-size:12px;color:#3f4949;margin-top:8px;">Hanya .xlsx, maks 10MB</p>
                        <p x-show="fileName" style="font-size:12px;color:#004f54;margin-top:8px;font-weight:500;" x-text="fileName"></p>
                    </template>
                    <template x-if="busy">
                        <div class="flex flex-col items-center" style="width:100%;">
                            {{-- Stage label + percent --}}
                            <div class="flex items-center justify-between w-full" style="margin-bottom:8px;">
                                <span style="font-size:13px;color:#181c1d;" x-text="stageLabel"></span>
                                <span style="font-size:13px;font-weight:600;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:#004f54;" x-text="percent + '%'"></span>
                            </div>
                            {{-- Progress bar --}}
                            <div style="width:100%;height:4px;background:#ebeeee;border-radius:2px;overflow:hidden;">
                                <div :style="'width:'+percent+'%;'" style="height:100%;background:#004f54;border-radius:2px;transition:width 300ms ease;"></div>
                            </div>
                            {{-- Step indicators --}}
                            <div class="flex w-full" style="gap:16px;margin-top:12px;flex-wrap:wrap;">
                                <template x-for="step in steps" :key="step.id">
                                    <div class="flex items-center" style="gap:6px;">
                                        <span style="width:8px;height:8px;border-radius:12px;transition:background 200ms;flex-shrink:0;"
                                              :style="step.done ? 'background:#004f54' : (step.active ? 'background:#01696f' : 'background:#bec8c9')"></span>
                                        <span style="font-size:11px;" :style="step.active ? 'color:#181c1d;font-weight:600;' : 'color:#6f797a;'" x-text="step.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </label>
                <input :id="'{{ $platform }}-file'" type="file" accept=".xlsx" style="display:none;" @change="onFileChange($event)" />
            </div>

            <div x-show="errorMsg" style="margin-top:8px;padding:8px 12px;background:#ffdad6;border-radius:2px;font-size:12px;color:#93000a;" x-text="errorMsg"></div>

            <button @click="submit()" :disabled="busy || !fileName" class="ds-btn-primary" style="margin-top:12px;width:100%;justify-content:center;">
                <span x-show="!busy">Upload &amp; Import</span>
                <span x-show="busy">Memproses...</span>
            </button>

            @if($lastLog)
            <p style="font-size:12px;color:#3f4949;margin-top:16px;display:flex;align-items:center;gap:6px;">
                @include('components.lucide', ['icon' => 'clock', 'size' => 14, 'color' => '#6f797a'])
                Terakhir: @idDate($lastLog->created_at) oleh {{ $lastLog->importedBy->name ?? '—' }}
            </p>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Import history per platform --}}
    @if($shopeeHistory->isNotEmpty() || $tiktokHistory->isNotEmpty())
    <div style="display:flex;gap:16px;margin-top:16px;">
        @foreach([['shopee','Shopee','#EE4D2D','S',$shopeeHistory],['tiktok','TikTok Shop','#000000','T',$tiktokHistory]] as [$plt,$plabel,$pcolor,$pletter,$history])
        <div class="ds-card" style="flex:1;padding:0;overflow:hidden;">
            <div style="padding:12px 16px;border-bottom:1px solid #bec8c9;display:flex;align-items:center;gap:8px;">
                <span style="width:20px;height:20px;border-radius:2px;background:{{ $pcolor }};color:#ffffff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">{{ $pletter }}</span>
                <span style="font-size:13px;font-weight:600;color:#181c1d;">Riwayat Import {{ $plabel }}</span>
            </div>
            @if($history->isEmpty())
                <div style="padding:16px;font-size:13px;color:#6f797a;text-align:center;">Belum ada riwayat import</div>
            @else
            @foreach($history as $log)
            <div style="display:flex;align-items:center;padding:10px 16px;border-bottom:1px solid #bec8c9;gap:12px;" class="{{ !$loop->last ? '' : '' }}">
                <div style="flex:1;min-width:0;">
                    <div style="font-size:13px;font-weight:500;color:#181c1d;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $log->filename }}">{{ $log->filename }}</div>
                    <div style="font-size:11px;color:#6f797a;margin-top:2px;">
                        {{ number_format($log->rows_imported) }} pesanan &nbsp;·&nbsp;
                        @idDate($log->created_at) &nbsp;·&nbsp;
                        {{ $log->uploader->name ?? '—' }}
                    </div>
                </div>
                @if($log->order_ids)
                <form method="POST" action="{{ route('import.destroy', $log->id) }}"
                      onsubmit="return confirm('Hapus import ini?\n\n{{ $log->rows_imported }} pesanan dari batch ini akan dihapus dan data pelanggan akan disesuaikan.\n\nTindakan ini tidak dapat dibatalkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="height:28px;padding:0 10px;border:1px solid #ffdad6;background:#ffffff;border-radius:2px;font-size:12px;font-weight:500;color:#ba1a1a;cursor:pointer;display:inline-flex;align-items:center;gap:4px;white-space:nowrap;"
                            onmouseover="this.style.background='#ffdad6'" onmouseout="this.style.background='#ffffff'">
                        @include('components.lucide', ['icon' => 'x', 'size' => 12, 'color' => '#ba1a1a'])
                        Hapus
                    </button>
                </form>
                @else
                <span style="font-size:11px;color:#bec8c9;white-space:nowrap;">tidak dapat dihapus</span>
                @endif
            </div>
            @endforeach
            @endif
        </div>
        @endforeach
    </div>
    @endif

    {{-- Import result panel --}}
    @if(session('import_result'))
    @php $res = session('import_result'); @endphp
    <div style="margin-top:24px;">
        <div class="flex items-end justify-between" style="gap:16px;padding-bottom:12px;border-bottom:1px solid #bec8c9;">
            <h2 style="font-size:20px;font-weight:600;color:#181c1d;">
                Hasil Import — <span style="color:#01696f;">{{ ucfirst($res['platform']) }}</span>
            </h2>
            <span style="font-size:12px;color:#3f4949;display:flex;align-items:center;gap:6px;">
                @include('components.lucide', ['icon' => 'check-circle-2', 'size' => 14, 'color' => '#15803d'])
                @idDate(now())
            </span>
        </div>

        @if(!empty($res['warnings']))
        @foreach($res['warnings'] as $warning)
        <div style="margin-top:12px;padding:12px 16px;background:#fef3c7;border:1px solid #f0c98a;border-radius:2px;font-size:13px;color:#6e3815;">⚠ {{ $warning }}</div>
        @endforeach
        @endif

        <div style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-top:16px;">
            @foreach([
                ['TOTAL BARIS',          $res['rows_processed'],    false],
                ['BERHASIL DI-IMPORT',   $res['rows_imported'],     true ],
                ['DUPLIKAT (DILEWATI)',  $res['rows_skipped'],      false],
                ['PELANGGAN BARU',       $res['new_customers'],     true ],
                ['PELANGGAN DIPERBARUI', $res['updated_customers'], false],
            ] as [$label, $value, $accent])
            <div style="background:#ffffff;border:1px solid #bec8c9;border-radius:2px;padding:16px;">
                <span style="font-size:12px;font-weight:600;color:#3f4949;letter-spacing:0.04em;text-transform:uppercase;">{{ $label }}</span>
                <div style="font-size:24px;font-weight:600;color:{{ $accent ? '#01696f' : '#181c1d' }};margin-top:8px;font-variant-numeric:tabular-nums;">{{ number_format($value, 0, ',', '.') }}</div>
            </div>
            @endforeach
        </div>

        @if(!empty($res['errors']))
        <div class="ds-card" style="margin-top:16px;overflow:hidden;" x-data="{open:true}">
            <button type="button" @click="open=!open" class="flex items-center w-full" style="height:48px;padding:0 16px;background:#ffffff;border:0;cursor:pointer;color:#181c1d;gap:8px;">
                @include('components.lucide', ['icon' => 'alert-circle', 'size' => 18, 'color' => '#ba1a1a'])
                <span style="font-size:14px;font-weight:500;">{{ count($res['errors']) }} baris dengan error</span>
                <div style="flex:1;"></div>
                <span :style="open ? 'transform:rotate(180deg)' : ''" style="transition:transform 120ms;color:#3f4949;">
                    @include('components.lucide', ['icon' => 'chevron-down', 'size' => 18, 'color' => '#3f4949'])
                </span>
            </button>
            <div x-show="open" style="border-top:1px solid #bec8c9;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="text-align:left;padding:8px 16px;background:#f1f4f4;font-size:12px;font-weight:600;color:#3f4949;text-transform:uppercase;letter-spacing:0.04em;width:100px;">Baris</th>
                            <th style="text-align:left;padding:8px 16px;background:#f1f4f4;font-size:12px;font-weight:600;color:#3f4949;text-transform:uppercase;letter-spacing:0.04em;">Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($res['errors'] as $err)
                        <tr>
                            <td style="padding:12px 16px;border-top:1px solid #bec8c9;font-size:14px;color:#3f4949;font-variant-numeric:tabular-nums;">Baris {{ $err['row'] }}</td>
                            <td style="padding:12px 16px;border-top:1px solid #bec8c9;font-size:14px;color:#181c1d;">{{ $err['reason'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    @endif

    <script>
    const STAGE_STEPS = {
        'parsing':   'Baca file',
        'checking':  'Cek duplikat',
        'orders':    'Simpan pesanan',
        'customers': 'Pelanggan',
        'followups': 'Follow-up',
        'rfm':       'Segmen RFM',
    };

    function importCard(platform, streamUrl, fallbackUrl) {
        return {
            platform,
            streamUrl,
            fallbackUrl,
            fileName: null,
            fileObj: null,
            busy: false,
            percent: 0,
            stageLabel: '',
            errorMsg: '',
            steps: Object.entries(STAGE_STEPS).map(([id, label]) => ({ id, label, active: false, done: false })),

            onFileChange(event) {
                const f = event.target.files[0];
                if (!f) return;
                this.fileName = f.name;
                this.fileObj  = f;
                this.errorMsg = '';
            },

            onDrop(event) {
                const f = event.dataTransfer.files[0];
                if (!f) return;
                if (!f.name.endsWith('.xlsx')) {
                    this.errorMsg = 'Hanya file .xlsx yang diterima.';
                    return;
                }
                this.fileName = f.name;
                this.fileObj  = f;
                this.errorMsg = '';
                // Sync to the hidden input
                const input = document.getElementById(this.platform + '-file');
                if (input) {
                    const dt = new DataTransfer();
                    dt.items.add(f);
                    input.files = dt.files;
                }
            },

            setStep(stage) {
                let found = false;
                this.steps.forEach(s => {
                    if (found)     { s.active = false; s.done = false; }
                    else if (s.id === stage) { s.active = true;  s.done = false; found = true; }
                    else           { s.active = false; s.done = true;  }
                });
            },

            async submit() {
                if (!this.fileObj) return;

                this.busy       = true;
                this.percent    = 0;
                this.stageLabel = 'Memulai upload...';
                this.errorMsg   = '';
                this.steps.forEach(s => { s.active = false; s.done = false; });

                const formData = new FormData();
                formData.append('file', this.fileObj);
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                let useStream = true;

                if (useStream) {
                    try {
                        const response = await fetch(this.streamUrl, {
                            method: 'POST',
                            body: formData,
                        });

                        if (!response.ok) {
                            throw new Error('Server error: ' + response.status);
                        }

                        const reader  = response.body.getReader();
                        const decoder = new TextDecoder();
                        let   buffer  = '';

                        while (true) {
                            const { done, value } = await reader.read();
                            if (done) break;

                            buffer += decoder.decode(value, { stream: true });
                            const lines = buffer.split('\n');
                            buffer = lines.pop(); // keep incomplete line

                            for (const line of lines) {
                                if (!line.startsWith('data: ')) continue;
                                try {
                                    const data = JSON.parse(line.slice(6));

                                    if (data.error) {
                                        this.busy      = false;
                                        this.errorMsg  = 'Gagal: ' + data.message;
                                        return;
                                    }

                                    if (data.percent !== undefined) {
                                        this.percent    = data.percent;
                                        this.stageLabel = data.message || '';
                                        if (data.stage) this.setStep(data.stage);
                                    }

                                    if (data.done) {
                                        this.percent    = 100;
                                        this.stageLabel = 'Import selesai!';
                                        this.steps.forEach(s => { s.active = false; s.done = true; });
                                        // Short delay so user sees 100%, then reload to show results
                                        setTimeout(() => window.location.reload(), 800);
                                        return;
                                    }
                                } catch(e) { /* ignore JSON parse errors */ }
                            }
                        }
                    } catch (err) {
                        // Fallback to normal form submit on stream failure
                        this.busy      = false;
                        this.errorMsg  = 'Streaming gagal, coba lagi.';
                    }
                }
            },
        };
    }
    </script>

    {{-- Danger zone — admin only --}}
    @if(auth()->user()->isAdmin())
    <div style="margin-top:32px;border:1px solid #ffdad6;border-radius:2px;overflow:hidden;">
        <div style="padding:10px 16px;background:#ffdad6;display:flex;align-items:center;gap:8px;">
            @include('components.lucide', ['icon' => 'alert-triangle', 'size' => 16, 'color' => '#ba1a1a'])
            <span style="font-size:13px;font-weight:600;color:#ba1a1a;">Zona Berbahaya — Hapus Semua Data</span>
            <span style="font-size:11px;color:#93000a;margin-left:4px;">(Hanya Admin)</span>
        </div>
        <div style="padding:16px 20px;background:#ffffff;">
            <p style="font-size:13px;color:#3f4949;margin-bottom:16px;">
                Menghapus semua data platform akan menghapus seluruh pesanan, pelanggan, dan riwayat follow-up secara permanen.
                Tindakan ini <strong style="color:#ba1a1a;">tidak dapat dibatalkan</strong>.
            </p>
            <div style="display:flex;gap:12px;">
                <button onclick="confirmClearPlatform('shopee', 'Shopee')"
                        style="height:36px;padding:0 16px;border:1px solid #ba1a1a;background:#ffffff;border-radius:2px;font-size:13px;font-weight:500;color:#ba1a1a;cursor:pointer;display:inline-flex;align-items:center;gap:8px;"
                        onmouseover="this.style.background='#ffdad6'" onmouseout="this.style.background='#ffffff'">
                    <span style="width:20px;height:20px;border-radius:2px;background:#EE4D2D;color:#ffffff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">S</span>
                    Hapus Semua Data Shopee
                </button>
                <button onclick="confirmClearPlatform('tiktok', 'TikTok Shop')"
                        style="height:36px;padding:0 16px;border:1px solid #ba1a1a;background:#ffffff;border-radius:2px;font-size:13px;font-weight:500;color:#ba1a1a;cursor:pointer;display:inline-flex;align-items:center;gap:8px;"
                        onmouseover="this.style.background='#ffdad6'" onmouseout="this.style.background='#ffffff'">
                    <span style="width:20px;height:20px;border-radius:2px;background:#000000;color:#ffffff;font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">T</span>
                    Hapus Semua Data TikTok Shop
                </button>
            </div>
        </div>
    </div>

    <script>
    function confirmClearPlatform(platform, label) {
        if (!confirm('Hapus SEMUA data ' + label + '?\n\nIni akan menghapus:\n• Semua pesanan ' + label + '\n• Semua pelanggan ' + label + '\n• Semua riwayat follow-up ' + label + '\n\nTindakan ini TIDAK DAPAT DIBATALKAN.')) return;
        if (!confirm('Konfirmasi terakhir: Anda yakin ingin menghapus SEMUA data ' + label + '?')) return;

        const token = document.querySelector('meta[name="csrf-token"]').content;
        fetch('/import/clear/' + platform, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        })
        .then(r => r.json())
        .then(data => {
            alert(data.success ? data.message : 'Gagal: ' + (data.message || 'Unknown error'));
            if (data.success) window.location.reload();
        })
        .catch(() => alert('Terjadi kesalahan. Coba lagi.'));
    }
    </script>
    @endif
</x-app-layout>
