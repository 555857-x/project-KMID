@php
    $status = $pendaftar->status ?? \App\Models\Pendaftar::STATUS_AWAL;
    $statusBadgeClass = match ($status) {
        'Diterima' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'Lolos Wawancara' => 'bg-blue-50 text-[#004ADA] border-blue-200',
        'Lolos Berkas' => 'bg-amber-50 text-amber-800 border-amber-200',
        'Tidak Lolos' => 'bg-red-50 text-red-700 border-red-200',
        default => 'bg-slate-100 text-[#1F1F1F] border-gray-200',
    };

    $berkasLolos = in_array($status, ['Lolos Berkas', 'Lolos Wawancara', 'Diterima'], true);
    $wawancaraSelesai = ! empty($pendaftar->interview_time) || in_array($status, ['Lolos Wawancara', 'Diterima'], true);
    $keputusanSelesai = in_array($status, ['Lolos Wawancara', 'Diterima', 'Tidak Lolos'], true);

    $riwayatList = $pendaftar->riwayats;
    if ($riwayatList->isEmpty()) {
        $riwayatList = collect([
            (object) [
                'judul' => 'Pendaftaran & Berkas Dikirim',
                'keterangan' => 'Mendaftar pada divisi '.$pendaftar->division.'.',
                'status_saat_itu' => $status,
                'divisi_saat_itu' => $pendaftar->division,
                'created_at' => $pendaftar->created_at,
            ],
        ]);
    }
@endphp

<section id="section-riwayat" class="portal-section w-full max-w-[880px] relative z-10 {{ $activeTab === 'riwayat' ? '' : 'hidden' }}">
    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-10 lg:p-12 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/80 space-y-8">
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center gap-2.5 text-xs sm:text-sm">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-semibold">{{ session('success') }}</span>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-xs sm:text-sm">
                <p class="font-bold mb-1">Periksa kembali data Anda:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <svg class="w-4 h-4" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                        <path d="M25 15h20v70H25z" fill="#004ADA"/>
                        <path d="M45 40l25-25h25L65 45l30 40H70L45 50z" fill="#FEA515"/>
                    </svg>
                    <span class="text-xs font-bold text-[#004ADA] tracking-wide">KMID UGM</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#1F1F1F] tracking-tight">Riwayat Pendaftaran</h1>
                <div class="w-12 h-1 bg-[#FEA515] rounded-full mt-2 mb-3"></div>
                <p class="text-xs sm:text-sm text-[#707070] leading-relaxed">
                    Pantau status seleksi, ringkasan berkas yang telah dikirim, dan catatan aktivitas pendaftaran Anda di sini.
                </p>
            </div>
            <div class="shrink-0">
                <span class="text-[11px] font-medium text-[#8E8E93] block sm:text-right mb-1">Status saat ini</span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $statusBadgeClass }}">
                    {{ $status }}
                </span>
            </div>
        </div>

        <!-- Progress Tahapan -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="p-3.5 rounded-2xl border border-emerald-200 bg-emerald-50/60">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Tahap 1</span>
                <p class="text-xs sm:text-sm font-bold text-[#1F1F1F] mt-0.5">Berkas Terkirim</p>
                <p class="text-[11px] text-emerald-700 mt-1 font-medium">Selesai</p>
            </div>

            <div class="p-3.5 rounded-2xl border {{ $berkasLolos ? 'border-emerald-200 bg-emerald-50/60' : ($status === 'Tidak Lolos' ? 'border-red-200 bg-red-50/60' : 'border-amber-200 bg-amber-50/60') }}">
                <span class="text-[10px] font-bold uppercase tracking-wider {{ $berkasLolos ? 'text-emerald-700' : ($status === 'Tidak Lolos' ? 'text-red-700' : 'text-amber-700') }} block">Tahap 2</span>
                <p class="text-xs sm:text-sm font-bold text-[#1F1F1F] mt-0.5">Seleksi Berkas</p>
                <p class="text-[11px] mt-1 font-medium {{ $berkasLolos ? 'text-emerald-700' : ($status === 'Tidak Lolos' ? 'text-red-700' : 'text-amber-800') }}">
                    {{ $berkasLolos ? ('Lolos Berkas'.(! empty($pendaftar->accepted_division) ? ' · '.$pendaftar->accepted_division : '')) : ($status === 'Tidak Lolos' ? 'Tidak Lolos' : 'Menunggu Peninjauan') }}
                </p>
            </div>

            <div class="p-3.5 rounded-2xl border {{ $wawancaraSelesai ? 'border-emerald-200 bg-emerald-50/60' : ($isBerkasDiterima ? 'border-blue-200 bg-blue-50/60' : 'border-gray-200 bg-gray-50/60') }}">
                <span class="text-[10px] font-bold uppercase tracking-wider {{ $wawancaraSelesai ? 'text-emerald-700' : ($isBerkasDiterima ? 'text-[#004ADA]' : 'text-[#8E8E93]') }} block">Tahap 3</span>
                <p class="text-xs sm:text-sm font-bold text-[#1F1F1F] mt-0.5">Wawancara</p>
                <p class="text-[11px] mt-1 font-medium {{ $wawancaraSelesai ? 'text-emerald-700' : ($isBerkasDiterima ? 'text-[#004ADA]' : 'text-[#8E8E93]') }}">
                    {{ ! empty($pendaftar->interview_time) ? $pendaftar->interview_time.' WIB' : ($isBerkasDiterima ? 'Pilih Jadwal' : 'Belum Terbuka') }}
                </p>
            </div>

            <div class="p-3.5 rounded-2xl border {{ $keputusanSelesai ? ($status === 'Tidak Lolos' ? 'border-red-200 bg-red-50/60' : 'border-emerald-200 bg-emerald-50/60') : 'border-gray-200 bg-gray-50/60' }}">
                <span class="text-[10px] font-bold uppercase tracking-wider {{ $keputusanSelesai ? ($status === 'Tidak Lolos' ? 'text-red-700' : 'text-emerald-700') : 'text-[#8E8E93]' }} block">Tahap 4</span>
                <p class="text-xs sm:text-sm font-bold text-[#1F1F1F] mt-0.5">Keputusan Akhir</p>
                <p class="text-[11px] mt-1 font-medium {{ $keputusanSelesai ? ($status === 'Tidak Lolos' ? 'text-red-700' : 'text-emerald-700') : 'text-[#8E8E93]' }}">
                    @if($keputusanSelesai)
                        {{ $status }}{{ ! empty($pendaftar->accepted_division) && in_array($status, ['Lolos Wawancara', 'Diterima'], true) ? ' · '.$pendaftar->accepted_division : '' }}
                    @else
                        Menunggu Hasil
                    @endif
                </p>
            </div>
        </div>

        <!-- Ringkasan Data & Berkas -->
        <div class="border border-gray-200/80 rounded-2xl p-5 sm:p-6 bg-[#FBFBFA] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-gray-200/80">
                <h2 class="text-sm sm:text-base font-bold text-[#1F1F1F]">Ringkasan Data &amp; Berkas Terkirim</h2>
                <span class="text-[11px] text-[#707070]">
                    Terakhir diperbarui: {{ optional($pendaftar->updated_at ?? $pendaftar->created_at)->locale('id')->isoFormat('D MMMM Y, HH:mm') }} WIB
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                <div>
                    <p class="text-[11px] text-[#8E8E93]">Nama lengkap</p>
                    <p class="font-semibold text-[#1F1F1F] mt-0.5">{{ $pendaftar->name }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-[#8E8E93]">NIM</p>
                    <p class="font-semibold text-[#1F1F1F] mt-0.5">{{ $pendaftar->nim }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-[#8E8E93]">Program studi</p>
                    <p class="font-semibold text-[#1F1F1F] mt-0.5">{{ $pendaftar->major }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-[#8E8E93]">Email UGM</p>
                    <p class="font-semibold text-[#1F1F1F] mt-0.5">{{ $pendaftar->email }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-[#8E8E93]">No. WhatsApp</p>
                    <p class="font-semibold text-[#1F1F1F] mt-0.5">{{ $pendaftar->phone_number ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[11px] text-[#8E8E93]">Tanggal daftar</p>
                    <p class="font-semibold text-[#1F1F1F] mt-0.5">{{ optional($pendaftar->created_at)->locale('id')->isoFormat('D MMMM Y') ?? '—' }}</p>
                </div>
            </div>

            <!-- Pilihan Divisi 1 & 2 beserta Alasan -->
            @php
                $riwayatDiv1Status = $pendaftar->divisionStatusLabel(1);
                $riwayatDiv2Status = $pendaftar->divisionStatusLabel(2);
                $riwayatDivBadge = fn (string $label): string => match ($label) {
                    'Lolos' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Tidak Diloloskan' => 'bg-red-50 text-red-700 border-red-200',
                    default => 'bg-gray-100 text-[#707070] border-gray-200',
                };
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-gray-200/70">
                <div class="p-4 bg-white border border-blue-100 rounded-xl space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-block px-2 py-0.5 rounded-md bg-blue-50 text-[#004ADA] text-[10px] font-bold uppercase tracking-wider">Pilihan 1</span>
                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $riwayatDivBadge($riwayatDiv1Status) }}">{{ $riwayatDiv1Status }}</span>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-[#1F1F1F]">{{ $pendaftar->division ?: '—' }}</p>
                    <p class="text-[11px] text-[#8E8E93] pt-1">Alasan memilih divisi 1:</p>
                    <p class="text-xs text-[#555555] leading-relaxed">{{ $pendaftar->motivation ?: 'Tidak ada alasan yang dicantumkan.' }}</p>
                </div>

                <div class="p-4 bg-white border border-amber-100 rounded-xl space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-block px-2 py-0.5 rounded-md bg-amber-50 text-[#B54708] text-[10px] font-bold uppercase tracking-wider">Pilihan 2</span>
                        @if(!empty($pendaftar->division_2))
                            <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $riwayatDivBadge($riwayatDiv2Status) }}">{{ $riwayatDiv2Status }}</span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-[#1F1F1F]">{{ $pendaftar->division_2 ?: 'Tidak memilih divisi kedua' }}</p>
                    <p class="text-[11px] text-[#8E8E93] pt-1">Alasan memilih divisi 2:</p>
                    <p class="text-xs text-[#555555] leading-relaxed">{{ $pendaftar->motivation_2 ?: 'Tidak ada alasan yang dicantumkan.' }}</p>
                </div>
            </div>

            <!-- Berkas Terunggah -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="p-3.5 bg-white border border-gray-200/90 rounded-xl flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-[#8E8E93]">Curriculum Vitae (CV)</p>
                        <p class="text-xs font-semibold text-[#1F1F1F] truncate mt-0.5">
                            {{ ! empty($pendaftar->cv_url) ? basename($pendaftar->cv_url) : 'Belum diunggah' }}
                        </p>
                    </div>
                    @if(! empty($pendaftar->cv_url))
                        <a href="{{ asset($pendaftar->cv_url) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#004ADA] text-xs font-semibold shrink-0 transition-colors">
                            Lihat
                        </a>
                    @endif
                </div>

                <div class="p-3.5 bg-white border border-gray-200/90 rounded-xl flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-[#8E8E93]">Portofolio</p>
                        <p class="text-xs font-semibold text-[#1F1F1F] truncate mt-0.5">
                            {{ ! empty($pendaftar->portfolio_url) ? basename($pendaftar->portfolio_url) : 'Belum diunggah' }}
                        </p>
                    </div>
                    @if(! empty($pendaftar->portfolio_url))
                        <a href="{{ asset($pendaftar->portfolio_url) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-[#B54708] text-xs font-semibold shrink-0 transition-colors">
                            Lihat
                        </a>
                    @endif
                </div>
            </div>

            @if(! empty($pendaftar->interview_time))
                <div class="p-3.5 bg-blue-50/70 border border-blue-200/80 rounded-xl text-xs text-[#1F1F1F]">
                    <span class="font-bold text-[#004ADA]">Jadwal Wawancara:</span>
                    {{ $pendaftar->interview_date ?? '-' }} · Sesi <strong>{{ $pendaftar->interview_time }} WIB</strong>
                    @if($pendaftar->jadwalWawancara)
                        · {{ $pendaftar->jadwalWawancara->mode }} ({{ $pendaftar->jadwalWawancara->lokasi }}) · Pewawancara: {{ $pendaftar->jadwalWawancara->pewawancara }}
                    @endif
                </div>
            @endif
        </div>

        <!-- Timeline Riwayat Aktivitas -->
        <div>
            <h2 class="text-sm sm:text-base font-bold text-[#1F1F1F] mb-4">Log Riwayat Aktivitas</h2>
            <ol class="relative border-l border-gray-200 ml-2.5 space-y-5">
                @foreach($riwayatList as $item)
                    <li class="pl-6 relative">
                        <span class="absolute -left-[7px] top-1.5 w-3.5 h-3.5 rounded-full bg-[#004ADA] ring-4 ring-blue-50"></span>
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <p class="text-xs sm:text-sm font-bold text-[#1F1F1F]">{{ $item->judul }}</p>
                            <span class="text-[11px] text-[#8E8E93]">
                                {{ optional($item->created_at)->locale('id')->isoFormat('D MMM Y, HH:mm') }} WIB
                            </span>
                        </div>
                        @if(! empty($item->keterangan))
                            <p class="text-xs text-[#707070] mt-0.5 leading-relaxed">{{ $item->keterangan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>

        <!-- Action Buttons -->
        <div class="pt-5 border-t border-[#F3F4F6] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div>
                @if($bisaUbah)
                    <button type="button" data-open-cancel class="inline-flex items-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-semibold text-red-600 hover:bg-red-50 rounded-xl transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Batalkan pendaftaran</span>
                    </button>
                @else
                    <p class="text-xs text-[#707070]">
                        {{ $periodeBerlangsung ? 'Berkas sedang diproses atau sudah selesai diseleksi.' : 'Periode pendaftaran telah berakhir.' }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if(!empty($onLolosPage))
                    <button type="button" onclick="switchSection('pengumuman')" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#004ADA] hover:bg-[#003bb0] text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs transition-colors cursor-pointer">
                        <span>Pengumuman &amp; Surat Komitmen</span>
                    </button>
                @else
                    @if(!$isBerkasDiterima)
                        <button type="button" onclick="switchSection('pendaftaran')" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 border border-gray-200 bg-white hover:bg-gray-50 text-[#1F1F1F] font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-pointer">
                            <span>{{ $bisaUbah ? 'Ubah Data & Berkas' : 'Lihat Detail Formulir' }}</span>
                        </button>
                    @endif
                    @if($isBerkasDiterima)
                        <button type="button" onclick="switchSection('wawancara')" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#004ADA] hover:bg-[#003bb0] text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs transition-colors cursor-pointer">
                            <span>Jadwal Wawancara</span>
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>
</section>
