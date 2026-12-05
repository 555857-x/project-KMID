<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Selamat Lolos Wawancara - KMID</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FBFBFA] font-sans text-[#1F1F1F] antialiased">
    @php
        $activeTab = request('tab') === 'riwayat' ? 'riwayat' : 'pengumuman';
        $acceptedDivision = $pendaftar->resolvedAcceptedDivision();
        $whatsAppMessage = "Halo Admin KMID, saya {$pendaftar->name} (Divisi: {$acceptedDivision}). Saya sudah mengunggah surat komitmen dan ingin mengonfirmasi kelulusan wawancara.";
        $whatsAppUrl = 'https://wa.me/6281382960691?text='.rawurlencode($whatsAppMessage);
    @endphp

    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="flex w-full shrink-0 flex-col justify-between border-b border-[#EEEEEE] bg-white md:w-64 md:border-b-0 md:border-r lg:w-72">
            <div>
                <div class="flex items-center justify-between border-b border-[#EEEEEE] px-6 py-6 sm:py-7">
                    <a href="{{ route('home') }}" aria-label="KMID Home" class="inline-block transition-transform hover:scale-105">
                        <img src="{{ asset('images/desainKMID/Hi-fi-design/Frame 1686560881.svg') }}" alt="KMID Logo" class="h-9 w-auto lg:h-10">
                    </a>
                    <div class="ml-4 h-1 w-12 rounded-full bg-[#FEA515]"></div>
                </div>

                <nav class="space-y-2 p-4">
                    <button type="button" id="nav-btn-pengumuman" onclick="switchSection('pengumuman')" class="w-full flex items-center gap-3 rounded-xl px-3.5 py-3 text-left transition-colors cursor-pointer {{ $activeTab === 'pengumuman' ? 'bg-[#EBF2FE] text-[#004ADA]' : 'text-[#707070] hover:bg-slate-50 hover:text-[#1F1F1F]' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span class="text-xs font-semibold sm:text-sm">Pengumuman Kelulusan</span>
                    </button>

                    <button type="button" id="nav-btn-riwayat" onclick="switchSection('riwayat')" class="w-full flex items-center gap-3 rounded-xl px-3.5 py-3 text-left transition-colors cursor-pointer {{ $activeTab === 'riwayat' ? 'bg-[#EBF2FE] text-[#004ADA]' : 'text-[#707070] hover:bg-slate-50 hover:text-[#1F1F1F]' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-xs font-semibold sm:text-sm">Riwayat Pendaftaran</span>
                    </button>
                </nav>
            </div>

            <div class="hidden border-t border-[#EEEEEE] p-6 md:block">
                <p class="text-xs font-semibold text-[#1F1F1F]">Komunitas Mahasiswa Inovasi Digital</p>
                <p class="mt-0.5 text-xs text-[#8E8E93]">Universitas Gadjah Mada</p>
            </div>
        </aside>

        <main class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 shrink-0 items-center justify-between border-b border-[#EEEEEE] bg-white px-4 sm:px-8 lg:px-10">
                <div>
                    <p class="text-xs text-[#707070] sm:text-sm">Portal pendaftar KMID</p>
                    <p class="text-xs font-semibold text-[#1F1F1F]">{{ $pendaftar->name }}</p>
                </div>
                <a href="{{ route('logout') }}" class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-semibold text-[#707070] transition-colors hover:bg-gray-50 hover:text-[#1F1F1F]">
                    Keluar
                </a>
            </header>

            <div class="flex-1 px-4 py-8 sm:px-8 sm:py-10 lg:px-12">
                <div class="mx-auto max-w-4xl space-y-6">
                    @if(session('success'))
                        <div role="status" class="rounded-2xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-medium text-green-800">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
                            <p class="font-semibold">Surat belum berhasil diproses.</p>
                            <ul class="mt-2 list-inside list-disc space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div id="section-pengumuman" class="space-y-6 {{ $activeTab === 'pengumuman' ? '' : 'hidden' }}">
                    <section class="relative overflow-hidden rounded-[28px] border border-blue-100 bg-white p-6 shadow-sm sm:p-9">
                        <div class="absolute -right-10 -top-12 h-40 w-40 rounded-full bg-[#FEA515]/15 blur-3xl" aria-hidden="true"></div>
                        <div class="relative">
                            <span class="inline-flex items-center gap-2 rounded-full border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-bold text-green-700">
                                <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                LOLOS SELEKSI WAWANCARA
                            </span>
                            <h1 class="mt-5 text-2xl font-bold leading-tight tracking-tight text-[#1F1F1F] sm:text-4xl">
                                Selamat, {{ $pendaftar->name }}!
                            </h1>
                            <p class="mt-3 max-w-2xl text-sm leading-7 text-[#707070] sm:text-base">
                                Kamu berhasil lolos seleksi wawancara Open Recruitment KMID pada divisi <strong class="text-[#1F1F1F]">{{ $acceptedDivision }}</strong>. Untuk melanjutkan proses penerimaan, unduh dan isi surat komitmen, lalu unggah kembali melalui halaman ini.
                            </p>
                            <div class="mt-6">
                                <button type="button" onclick="switchSection('riwayat')" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#004ADA] transition-colors hover:bg-blue-50 cursor-pointer">
                                    Lihat Riwayat Pendaftaran
                                </button>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-[24px] border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                        <div class="flex items-start gap-4">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#EBF2FE] text-[#004ADA]">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 16V4m0 0L7 9m5-5 5 5M5 14v4a2 2 0 002 2h10a2 2 0 002-2v-4"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-[#1F1F1F]">Lengkapi surat komitmen</h2>
                                <p class="mt-1 text-sm leading-6 text-[#707070]">Ikuti langkah berikut agar proses penerimaanmu dapat dilanjutkan.</p>
                            </div>
                        </div>

                        <ol class="mt-7 space-y-5">
                            <li class="flex gap-4">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#004ADA] text-sm font-bold text-white">1</span>
                                <div class="min-w-0 flex-1 pt-1">
                                    <p class="text-sm font-semibold text-[#1F1F1F]">Unduh surat komitmen</p>
                                    <p class="mt-1 text-xs leading-5 text-[#707070]">Simpan file surat, lalu isi seluruh bagian yang diperlukan.</p>
                                    @if($templateAvailable)
                                        <a href="{{ asset('documents/surat-komitmen.pdf') }}" download class="mt-3 inline-flex items-center gap-2 rounded-xl bg-[#004ADA] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-[#003FBA]">
                                            Unduh Surat Komitmen
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M7 10l5 5 5-5m-5 5V3"/>
                                            </svg>
                                        </a>
                                    @else
                                        <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-800">
                                            File surat komitmen belum tersedia. Silakan hubungi admin KMID.
                                        </p>
                                    @endif
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#004ADA] text-sm font-bold text-white">2</span>
                                <div class="pt-1">
                                    <p class="text-sm font-semibold text-[#1F1F1F]">Isi dan unggah kembali</p>
                                    <p class="mt-1 text-xs leading-5 text-[#707070]">Unggah surat yang sudah diisi dalam format PDF atau foto yang jelas (JPG/PNG), maksimal 10 MB.</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FEA515] text-sm font-bold text-white">3</span>
                                <div class="pt-1">
                                    <p class="text-sm font-semibold text-[#1F1F1F]">Konfirmasi melalui WhatsApp</p>
                                    <p class="mt-1 text-xs leading-5 text-[#707070]">Instruksi dan tombol konfirmasi akan tersedia setelah surat berhasil diunggah.</p>
                                </div>
                            </li>
                        </ol>

                        <form action="{{ route('pendaftar.komitmen.upload') }}" method="POST" enctype="multipart/form-data" class="mt-8 border-t border-gray-100 pt-6">
                            @csrf
                            <label for="surat_komitmen" class="block text-sm font-semibold text-[#1F1F1F]">File surat komitmen yang sudah diisi</label>
                            <input id="surat_komitmen" name="surat_komitmen" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="mt-3 block w-full cursor-pointer rounded-xl border border-gray-200 bg-[#FBFBFA] text-sm text-[#707070] file:mr-4 file:border-0 file:bg-[#EBF2FE] file:px-4 file:py-3 file:text-xs file:font-semibold file:text-[#004ADA] hover:file:bg-blue-100">
                            <p class="mt-2 text-[11px] text-[#8E8E93]">Format: PDF, JPG, JPEG, PNG. Ukuran maksimal 10 MB. Mengunggah ulang akan mengganti file sebelumnya.</p>
                            <button type="submit" class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-[#004ADA] px-5 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#003FBA] sm:w-auto">
                                {{ $pendaftar->commitment_letter_path ? 'Ganti Surat Komitmen' : 'Kirim Surat Komitmen' }}
                            </button>
                        </form>

                        @if($pendaftar->commitment_letter_path)
                            <div class="mt-6 rounded-2xl border border-green-200 bg-green-50 p-5">
                                <p class="flex items-center gap-2 text-sm font-bold text-green-800">
                                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Surat komitmen berhasil dikirim
                                </p>
                                <p class="mt-2 text-xs leading-5 text-green-800">
                                    Sekarang konfirmasi pengiriman surat kepada admin melalui WhatsApp di <strong>081382960691</strong>.
                                </p>
                                <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-[#168A52] px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-[#117443]">
                                    Konfirmasi via WhatsApp
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M20.52 3.48A11.8 11.8 0 0012.1 0C5.55 0 .22 5.33.22 11.89c0 2.1.55 4.15 1.6 5.96L.12 24l6.3-1.65a11.9 11.9 0 005.68 1.44h.01c6.56 0 11.89-5.33 11.89-11.89a11.8 11.8 0 00-3.48-8.42zM12.1 21.77h-.01a9.9 9.9 0 01-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.87 9.87 0 01-1.52-5.25c0-5.46 4.45-9.91 9.92-9.91a9.84 9.84 0 017.01 2.91 9.84 9.84 0 012.9 7.02c0 5.47-4.45 9.92-9.92 9.92zm5.44-7.43c-.3-.15-1.77-.87-2.04-.97-.28-.1-.48-.15-.68.15-.2.3-.78.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.8-1.49-1.78-1.66-2.08-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.38-.03-.53-.07-.15-.68-1.63-.93-2.23-.24-.58-.49-.5-.68-.51h-.58c-.2 0-.53.07-.8.38-.28.3-1.05 1.02-1.05 2.5 0 1.48 1.08 2.9 1.23 3.1.15.2 2.12 3.24 5.14 4.55.72.31 1.28.5 1.72.64.72.23 1.38.2 1.9.12.58-.09 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.08-.12-.28-.2-.58-.35z"/>
                                    </svg>
                                </a>
                            </div>
                        @endif
                    </section>

                    <p class="px-2 text-center text-xs leading-5 text-[#8E8E93]">
                        Pastikan surat sudah diisi dengan lengkap sebelum dikirim. Terima kasih dan selamat bergabung dengan KMID!
                    </p>
                    </div>

                    @include('partials.oprec-riwayat-section', [
                        'pendaftar' => $pendaftar,
                        'activeTab' => $activeTab,
                        'bisaUbah' => false,
                        'periodeBerlangsung' => $periodeBerlangsung ?? false,
                        'isBerkasDiterima' => true,
                        'onLolosPage' => true,
                    ])
                </div>
            </div>
        </main>
    </div>

    <script>
        window.switchSection = function (target) {
            const tabs = {
                pengumuman: {
                    btn: document.getElementById('nav-btn-pengumuman'),
                    section: document.getElementById('section-pengumuman'),
                },
                riwayat: {
                    btn: document.getElementById('nav-btn-riwayat'),
                    section: document.getElementById('section-riwayat'),
                },
            };

            const chosen = tabs[target] ? target : 'pengumuman';
            Object.entries(tabs).forEach(([key, pair]) => {
                const isActive = key === chosen;
                if (pair.btn) {
                    pair.btn.classList.toggle('bg-[#EBF2FE]', isActive);
                    pair.btn.classList.toggle('text-[#004ADA]', isActive);
                    pair.btn.classList.toggle('text-[#707070]', !isActive);
                    pair.btn.classList.toggle('hover:bg-slate-50', !isActive);
                    pair.btn.classList.toggle('hover:text-[#1F1F1F]', !isActive);
                }
                if (pair.section) {
                    pair.section.classList.toggle('hidden', !isActive);
                }
            });

            window.scrollTo({ top: 0, behavior: 'smooth' });
        };
    </script>
</body>
</html>
