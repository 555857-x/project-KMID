<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $berita->judul }} | KMID UGM</title>
    <meta name="description" content="{{ $berita->ringkasan }}">
    <meta property="og:title" content="{{ $berita->judul }}">
    <meta property="og:description" content="{{ $berita->ringkasan }}">
    <meta property="og:image" content="{{ $berita->cover_url }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased text-[#1F1F1F] bg-white selection:bg-[#004ADA] selection:text-white">
    @include('layouts.navbar')

    <main>
        <article>
            <!-- Header -->
            <header class="relative pt-36 pb-10 sm:pt-44 sm:pb-12 overflow-hidden bg-gradient-to-b from-[#F4F7FF] to-white">
                <div class="absolute -top-10 -left-10 w-80 h-80 bg-[#FEA515]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                    <nav class="flex items-center gap-1.5 text-xs sm:text-sm text-[#707070] mb-6 flex-wrap" aria-label="Breadcrumb">
                        <a href="{{ route('information') }}" class="hover:text-[#004ADA]">Information</a>
                        <span>/</span>
                        <a href="{{ route('berita.index') }}" class="hover:text-[#004ADA]">Berita</a>
                        <span>/</span>
                        <a href="{{ route('berita.index', ['kategori' => $berita->kategori]) }}" class="hover:text-[#004ADA]">{{ $berita->kategori_label }}</a>
                    </nav>

                    <div class="flex items-center gap-2.5 flex-wrap">
                        <a href="{{ route('berita.index', ['kategori' => $berita->kategori]) }}" class="bg-[#004ADA] text-white text-[11px] font-bold px-2.5 py-1 rounded-md tracking-wider uppercase">{{ $berita->kategori_label }}</a>
                        @if ($berita->label)
                            <span class="bg-[#FFF9EE] text-[#EE9401] border border-[#FEA515]/30 text-[11px] font-bold px-2.5 py-1 rounded-md tracking-wide uppercase">{{ $berita->label }}</span>
                        @endif
                    </div>

                    <h1 class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#1F1F1F] tracking-tight leading-[1.15]">{{ $berita->judul }}</h1>
                    <p class="mt-5 text-base sm:text-lg text-[#474747] leading-relaxed">{{ $berita->ringkasan }}</p>

                    <div class="mt-6 flex items-center gap-x-4 gap-y-2 flex-wrap text-sm text-[#707070]">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <time datetime="{{ $berita->published_at?->toDateString() }}">{{ $berita->tanggal }}</time>
                        </span>
                        @if ($berita->lokasi)
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $berita->lokasi }}
                            </span>
                        @endif
                        <span>{{ $berita->readingMinutes() }} menit baca</span>
                    </div>
                </div>
            </header>

            <!-- Cover -->
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <img src="{{ $berita->cover_url }}" alt="{{ $berita->judul }}" class="w-full aspect-[16/9] object-cover rounded-3xl shadow-[0_24px_60px_rgba(0,41,122,0.12)]">
            </div>

            <!-- Isi -->
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
                <div class="space-y-5 text-base sm:text-[17px] leading-[1.85] text-[#2B2B2B]">
                    @foreach ($berita->paragraphs() as $p)
                        <p>{!! nl2br(e($p)) !!}</p>
                    @endforeach
                </div>

                @if (! empty($berita->tags))
                    <div class="mt-12 pt-8 border-t border-slate-100">
                        <h2 class="text-xs font-bold tracking-wider text-[#004ADA] uppercase">Keyword</h2>
                        <div class="flex flex-wrap gap-2 mt-3">
                            @foreach ($berita->tags as $t)
                                <a href="{{ route('berita.index', ['tag' => \Illuminate\Support\Str::slug($t)]) }}" class="rounded-lg bg-[#F1F4F8] px-3 py-1.5 text-sm font-medium text-[#39465B] hover:bg-[#EBF2FE] hover:text-[#004ADA] transition-colors">#{{ $t }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <a href="{{ route('berita.index') }}" class="inline-flex items-center gap-2 mt-10 text-sm font-semibold text-[#004ADA] hover:underline">
                    <span aria-hidden="true">&larr;</span> Kembali ke semua berita
                </a>
            </div>
        </article>

        @if ($related->isNotEmpty())
            <section class="py-16 sm:py-20 bg-[#F7F9FD]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#1F1F1F] tracking-tight">Berita terkait</h2>
                    <div class="w-14 h-1.5 bg-[#FEA515] rounded-full mt-2.5 mb-10"></div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                        @foreach ($related as $item)
                            @include('partials.berita-card', ['berita' => $item])
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('layouts.footer')
</body>
</html>
