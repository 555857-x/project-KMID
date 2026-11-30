<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Berita | KMID - Komunitas Mahasiswa Inovasi Digital</title>
    <meta name="description" content="Kabar terbaru KMID UGM: prestasi, kegiatan, info kompetisi, dan pengumuman resmi.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased text-[#1F1F1F] bg-white selection:bg-[#004ADA] selection:text-white">
    @include('layouts.navbar')

    <main>
        <!-- Hero -->
        <section class="relative pt-36 pb-14 sm:pt-44 sm:pb-16 overflow-hidden bg-gradient-to-b from-[#F4F7FF] to-white">
            <div class="absolute -top-10 -left-10 w-80 h-80 bg-[#FEA515]/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute top-1/2 -right-16 w-80 h-80 bg-[#FEA515]/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <nav class="flex items-center gap-1.5 text-xs sm:text-sm text-[#707070] mb-5" aria-label="Breadcrumb">
                    <a href="{{ route('information') }}" class="hover:text-[#004ADA]">Information</a>
                    <span>/</span>
                    <span class="text-[#1F1F1F] font-medium">Berita</span>
                </nav>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-[#1F1F1F] tracking-tight leading-[1.12]">
                    Berita <span class="text-[#004ADA]">KMID</span> <span class="text-[#FEA515]">UGM</span>
                </h1>
                <p class="mt-5 text-base sm:text-lg text-[#474747] max-w-2xl leading-relaxed">
                    Cerita di balik prestasi, dokumentasi kegiatan, info kompetisi nasional, dan pengumuman resmi KMID.
                </p>

                <!-- Filter -->
                <form method="GET" action="{{ route('berita.index') }}" class="mt-9 flex flex-col lg:flex-row lg:items-center gap-4">
                    @if ($tag)
                        <input type="hidden" name="tag" value="{{ $tag }}">
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @php($chip = 'rounded-full px-4 py-2 text-sm font-semibold transition-colors')
                        <a href="{{ route('berita.index', array_filter(['q' => $q ?: null, 'tag' => $tag])) }}"
                           class="{{ $chip }} {{ ! $kategori ? 'bg-[#004ADA] text-white shadow-md shadow-blue-500/25' : 'bg-white text-[#39465B] border border-slate-200 hover:border-[#004ADA] hover:text-[#004ADA]' }}">Semua</a>
                        @foreach (\App\Models\Berita::KATEGORI as $key => $label)
                            <a href="{{ route('berita.index', array_filter(['kategori' => $key, 'q' => $q ?: null, 'tag' => $tag])) }}"
                               class="{{ $chip }} {{ $kategori === $key ? 'bg-[#004ADA] text-white shadow-md shadow-blue-500/25' : 'bg-white text-[#39465B] border border-slate-200 hover:border-[#004ADA] hover:text-[#004ADA]' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                    @if ($kategori)
                        <input type="hidden" name="kategori" value="{{ $kategori }}">
                    @endif
                    <div class="relative lg:ml-auto lg:w-80">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#9CA3AF]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="search" name="q" value="{{ $q }}" placeholder="Cari berita..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-full text-sm text-[#1F1F1F] placeholder-[#9CA3AF] focus:outline-none focus:border-[#004ADA] focus:ring-2 focus:ring-blue-500/20">
                    </div>
                </form>

                @if ($tag)
                    <div class="mt-5 flex items-center gap-2 text-sm">
                        <span class="text-[#707070]">Keyword:</span>
                        <a href="{{ route('berita.index', array_filter(['kategori' => $kategori, 'q' => $q ?: null])) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#EBF2FE] px-3 py-1.5 font-semibold text-[#004ADA] hover:bg-[#DCE8FD]">
                            #{{ $tagLabel }}
                            <span aria-hidden="true">&times;</span>
                            <span class="sr-only">hapus filter</span>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        <!-- Daftar -->
        <section class="py-14 sm:py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                @if ($beritas->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                        @foreach ($beritas as $berita)
                            @include('partials.berita-card', ['berita' => $berita])
                        @endforeach
                    </div>
                    {{ $beritas->links('partials.kmid-pagination') }}
                @else
                    <div class="text-center py-16 rounded-3xl border border-dashed border-slate-200 bg-[#FAFBFE]">
                        <p class="text-lg font-bold text-[#1F1F1F]">Belum ada berita yang cocok</p>
                        <p class="text-sm text-[#707070] mt-2">Coba kategori lain atau hapus filter pencarian.</p>
                        <a href="{{ route('berita.index') }}" class="inline-flex mt-6 rounded-xl bg-[#004ADA] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#003bb0]">Lihat semua berita</a>
                    </div>
                @endif

                @if ($popularTags->isNotEmpty())
                    <div class="mt-16 pt-10 border-t border-slate-100">
                        <h2 class="text-sm font-bold tracking-wider text-[#004ADA] uppercase">Keyword populer</h2>
                        <div class="flex flex-wrap gap-2 mt-4">
                            @foreach ($popularTags as $t)
                                <a href="{{ route('berita.index', ['tag' => \Illuminate\Support\Str::slug($t)]) }}" class="rounded-lg bg-[#F1F4F8] px-3 py-1.5 text-sm font-medium text-[#39465B] hover:bg-[#EBF2FE] hover:text-[#004ADA] transition-colors">#{{ $t }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>

    @include('layouts.footer')
</body>
</html>
