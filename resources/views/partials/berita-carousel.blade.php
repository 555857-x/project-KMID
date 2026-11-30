{{-- Carousel berita di halaman Information. Butuh: $featured (Collection<Berita>) --}}
@if ($featured->isNotEmpty())
<section id="berita" class="relative py-16 sm:py-20 bg-white overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <!-- Heading -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5 mb-10 reveal-on-scroll">
            <div>
                <div class="inline-flex items-center gap-2.5 mb-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#FEA515]"></span>
                    <span class="text-xs sm:text-sm font-bold tracking-wider text-[#004ADA] uppercase">Kabar KMID</span>
                </div>
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-[#1F1F1F] tracking-tight">Berita terbaru</h2>
                <div class="w-14 h-1.5 bg-[#FEA515] rounded-full mt-2.5"></div>
            </div>
            <a href="{{ route('berita.index') }}" class="inline-flex items-center gap-2 self-start sm:self-auto rounded-full border border-[#004ADA] px-5 py-2.5 text-sm font-semibold text-[#004ADA] hover:bg-[#004ADA] hover:text-white transition-colors">
                Lihat semua berita
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <!-- Carousel -->
        <div class="reveal-on-scroll" data-berita-carousel>
            <div class="grid rounded-3xl overflow-hidden shadow-[0_24px_60px_rgba(0,41,122,0.14)] bg-[#00297A]" aria-roledescription="carousel" aria-label="Berita terbaru KMID">
                @foreach ($featured as $i => $item)
                    <article
                        data-slide
                        class="col-start-1 row-start-1 grid grid-cols-1 lg:grid-cols-12 transition-opacity duration-700 {{ $i === 0 ? 'opacity-100' : 'opacity-0 invisible' }}"
                        aria-roledescription="slide"
                        aria-label="{{ $i + 1 }} dari {{ $featured->count() }}"
                        @if ($i !== 0) aria-hidden="true" @endif>
                        <a href="{{ route('berita.show', $item) }}" class="lg:col-span-7 relative block aspect-[16/10] lg:aspect-auto lg:min-h-[460px] overflow-hidden group" tabindex="-1">
                            <img src="{{ $item->cover_url }}" alt="{{ $item->judul }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-[1200ms]">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#00297A]/60 via-transparent to-transparent lg:bg-gradient-to-r lg:from-transparent lg:via-transparent lg:to-[#00297A]/40"></div>
                        </a>

                        <div class="lg:col-span-5 relative p-7 sm:p-10 flex flex-col text-white overflow-hidden">

                            <div class="flex items-center gap-3 flex-wrap">
                                <a href="{{ route('berita.index', ['kategori' => $item->kategori]) }}" class="bg-[#FEA515] hover:bg-[#EE9401] text-white text-[11px] font-bold px-2.5 py-1 rounded-md tracking-wider uppercase transition-colors">{{ $item->kategori_label }}</a>
                                <time class="text-xs text-blue-100/70" datetime="{{ $item->published_at?->toDateString() }}">{{ $item->tanggal }}</time>
                            </div>

                            <h3 class="mt-5 text-2xl sm:text-3xl font-extrabold leading-tight tracking-tight">
                                <a href="{{ route('berita.show', $item) }}" class="hover:text-[#FFD48A] transition-colors line-clamp-3">{{ $item->judul }}</a>
                            </h3>
                            <p class="mt-4 text-sm sm:text-base text-blue-100/80 leading-relaxed line-clamp-3">{{ $item->ringkasan }}</p>

                            @if (! empty($item->tags))
                                <div class="flex flex-wrap gap-2 mt-5">
                                    @foreach (array_slice($item->tags, 0, 3) as $t)
                                        <a href="{{ route('berita.index', ['tag' => \Illuminate\Support\Str::slug($t)]) }}" class="text-xs font-medium text-white/90 bg-white/10 hover:bg-white/20 border border-white/15 px-2.5 py-1 rounded-lg transition-colors">#{{ $t }}</a>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-auto pt-8">
                                <a href="{{ route('berita.show', $item) }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-[#004ADA] hover:bg-[#FFF4DF] transition-colors">
                                    Baca selengkapnya
                                    <span aria-hidden="true">&nearr;</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($featured->count() > 1)
                <!-- Controls -->
                <div class="flex items-center justify-between mt-6">
                    <div class="flex items-center gap-2" role="tablist" aria-label="Pilih berita">
                        @foreach ($featured as $i => $item)
                            <button type="button" data-dot="{{ $i }}" role="tab" aria-label="Berita {{ $i + 1 }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                                class="h-2.5 rounded-full transition-all duration-300 {{ $i === 0 ? 'w-8 bg-[#004ADA]' : 'w-2.5 bg-[#C9D6F2] hover:bg-[#9DB5EC]' }}"></button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-semibold text-[#39465B] tabular-nums" data-counter>01 / {{ str_pad($featured->count(), 2, '0', STR_PAD_LEFT) }}</span>
                        <button type="button" data-prev class="w-11 h-11 rounded-full border border-[#D5DEEE] text-[#004ADA] hover:bg-[#004ADA] hover:text-white hover:border-[#004ADA] flex items-center justify-center transition-colors" aria-label="Berita sebelumnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" data-next class="w-11 h-11 rounded-full bg-[#FEA515] text-white hover:bg-[#EE9401] flex items-center justify-center shadow-md shadow-orange-500/25 transition-colors" aria-label="Berita berikutnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <!-- Jelajahi per kategori -->
        <div class="mt-10 flex flex-wrap items-center gap-2.5 reveal-on-scroll">
            <span class="text-sm text-[#707070] mr-1">Jelajahi:</span>
            @foreach (\App\Models\Berita::KATEGORI as $key => $label)
                <a href="{{ route('berita.index', ['kategori' => $key]) }}" class="rounded-lg bg-[#F1F4F8] px-3 py-1.5 text-sm font-medium text-[#39465B] hover:bg-[#EBF2FE] hover:text-[#004ADA] transition-colors">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-berita-carousel]').forEach((root) => {
            const slides = Array.from(root.querySelectorAll('[data-slide]'));
            if (slides.length < 2) return;
            const dots = Array.from(root.querySelectorAll('[data-dot]'));
            const counter = root.querySelector('[data-counter]');
            const pad = (n) => String(n).padStart(2, '0');
            let index = 0;
            let timer = null;

            const show = (i) => {
                index = (i + slides.length) % slides.length;
                slides.forEach((s, n) => {
                    const active = n === index;
                    s.classList.toggle('opacity-100', active);
                    s.classList.toggle('opacity-0', !active);
                    s.classList.toggle('invisible', !active);
                    s.toggleAttribute('aria-hidden', !active);
                });
                dots.forEach((d, n) => {
                    const active = n === index;
                    d.setAttribute('aria-selected', active ? 'true' : 'false');
                    d.classList.toggle('w-8', active);
                    d.classList.toggle('bg-[#004ADA]', active);
                    d.classList.toggle('w-2.5', !active);
                    d.classList.toggle('bg-[#C9D6F2]', !active);
                });
                if (counter) counter.textContent = `${pad(index + 1)} / ${pad(slides.length)}`;
            };

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const start = () => { if (!reduceMotion) { stop(); timer = setInterval(() => show(index + 1), 6000); } };
            const stop = () => { if (timer) clearInterval(timer); timer = null; };

            root.querySelector('[data-prev]')?.addEventListener('click', () => { show(index - 1); start(); });
            root.querySelector('[data-next]')?.addEventListener('click', () => { show(index + 1); start(); });
            dots.forEach((d) => d.addEventListener('click', () => { show(parseInt(d.dataset.dot, 10)); start(); }));
            root.addEventListener('mouseenter', stop);
            root.addEventListener('mouseleave', start);
            root.addEventListener('focusin', stop);

            // Geser di HP
            let startX = null;
            root.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; stop(); }, { passive: true });
            root.addEventListener('touchend', (e) => {
                if (startX === null) return;
                const dx = e.changedTouches[0].clientX - startX;
                if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
                startX = null;
                start();
            });

            start();
        });
    });
</script>
@endif
