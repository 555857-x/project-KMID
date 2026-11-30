{{-- Kartu berita (daftar berita & berita terkait). Butuh: $berita --}}
<article class="group bg-white rounded-3xl border border-slate-100 shadow-sm hover:shadow-2xl hover:shadow-blue-500/10 hover:-translate-y-1.5 transition-all duration-300 overflow-hidden flex flex-col reveal-on-scroll">
    <a href="{{ route('berita.show', $berita) }}" class="block relative aspect-[16/10] overflow-hidden bg-[#EEF3FF]">
        <img src="{{ $berita->cover_url }}" alt="{{ $berita->judul }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
        <span class="absolute top-4 left-4 bg-white/95 text-[#004ADA] text-[11px] font-bold px-2.5 py-1 rounded-md tracking-wider uppercase shadow-sm">
            {{ $berita->kategori_label }}
        </span>
    </a>
    <div class="p-6 sm:p-7 flex flex-col flex-1">
        <div class="flex items-center gap-2 text-xs text-[#91A0B8]">
            <time datetime="{{ $berita->published_at?->toDateString() }}">{{ $berita->tanggal }}</time>
            @if ($berita->label)
                <span aria-hidden="true">•</span>
                <span class="text-[#EE9401] font-semibold truncate">{{ $berita->label }}</span>
            @endif
        </div>
        <h3 class="text-lg sm:text-xl font-bold text-[#1F1F1F] mt-2.5 leading-snug">
            <a href="{{ route('berita.show', $berita) }}" class="hover:text-[#004ADA] transition-colors">{{ $berita->judul }}</a>
        </h3>
        <p class="text-sm text-[#707070] leading-relaxed mt-2.5 line-clamp-3">{{ $berita->ringkasan }}</p>
        @if (! empty($berita->tags))
            <div class="flex flex-wrap gap-2 mt-auto pt-5">
                @foreach (array_slice($berita->tags, 0, 3) as $t)
                    <a href="{{ route('berita.index', ['tag' => \Illuminate\Support\Str::slug($t)]) }}" class="text-xs font-medium text-[#39465B] bg-[#F1F4F8] hover:bg-[#EBF2FE] hover:text-[#004ADA] px-2.5 py-1 rounded-lg transition-colors">#{{ $t }}</a>
                @endforeach
            </div>
        @endif
    </div>
</article>
