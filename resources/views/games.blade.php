<x-layouts.public :setting="$setting" active="games" :title="'Games | '.($setting->name ?? 'BedeBest')">
<style>
    /* Tailwind Preflight reset list-style; marker harus inside agar tidak terpotong overflow-hidden card. */
    .game-rules {
        color: #f3efe3;
        font-size: 1rem;
        line-height: 1.7;
        font-weight: 400;
        letter-spacing: .01em;
        -webkit-font-smoothing: antialiased;
    }
    .game-rules p { margin-bottom: .65rem; }
    .game-rules ul,
    .game-rules ol {
        margin: .65rem 0;
        padding-left: 0;
        list-style-position: inside;
    }
    .game-rules ul { list-style-type: disc; }
    .game-rules ol { list-style-type: decimal; }
    .game-rules li { margin-bottom: .45rem; color: #f3efe3; }
    .game-rules li > p { display: inline; margin: 0; }
    .game-rules strong,
    .game-rules b { color: #e4c76b; font-weight: 700; }
    .game-rules em,
    .game-rules i { color: #efe9d8; }
    .game-rules a { color: #22d3ee; text-decoration: underline; text-underline-offset: 2px; }
    .game-rules table {
        width: 100%;
        border-collapse: collapse;
        margin: .85rem 0 1rem;
        font-size: .95rem;
        overflow: hidden;
        border: 1px solid rgba(228,199,107,.35);
        border-radius: .75rem;
    }
    .game-rules thead th {
        background: rgba(228,199,107,.16);
        color: #e4c76b;
        font-weight: 700;
        text-align: left;
    }
    .game-rules th,
    .game-rules td {
        padding: .65rem .85rem;
        border-bottom: 1px solid rgba(255,255,255,.08);
        vertical-align: top;
    }
    .game-rules tbody tr:nth-child(even) td { background: rgba(255,255,255,.03); }
    .game-rules tbody tr:last-child th,
    .game-rules tbody tr:last-child td { border-bottom: 0; }
    .game-rules-wrap { position: relative; max-width: 42rem; }
    .game-rules-wrap[data-collapsed="true"] .game-rules {
        max-height: 5.5rem;
        overflow: hidden;
        -webkit-mask-image: linear-gradient(to bottom, #000 45%, transparent 100%);
        mask-image: linear-gradient(to bottom, #000 45%, transparent 100%);
    }
    .game-rules-wrap[data-collapsed="false"] .game-rules {
        max-height: none;
        -webkit-mask-image: none;
        mask-image: none;
    }
    .game-rules-wrap[data-short="true"] .game-rules-toggle { display: none; }
    .game-rules-toggle {
        margin-top: .65rem;
        padding: 0;
        border: 0;
        background: none;
        color: #06b6d4;
        font-size: .8rem;
        letter-spacing: .08em;
        text-transform: uppercase;
        cursor: pointer;
    }
    .game-rules-toggle:hover { color: #67e8f9; }
    .game-rule-gallery{margin:1rem 0 .25rem;width:100%;padding:0 30px;box-sizing:border-box}
    .game-rule-gallery-label{
        font-size:.7rem;letter-spacing:.14em;text-transform:uppercase;color:#9ca3af;
        margin:0 0 .55rem;
    }
    .game-rule-slider{
        position:relative;overflow:hidden;border-radius:1rem;
        border:1px solid rgba(228,199,107,.28);
        background:#0a0a0f;
    }
    .game-rule-track{display:flex;transition:transform .35s ease;will-change:transform}
    .game-rule-slide{
        flex:0 0 100%;min-width:0;margin:0;
        display:flex;align-items:center;justify-content:center;
        background:#0a0a0f;min-height:12rem;
    }
    .game-rule-slide img{
        display:block;width:100%;height:auto;max-height:22rem;
        object-fit:contain;
    }
    .game-rule-nav{
        position:absolute;top:50%;transform:translateY(-50%);
        width:2.25rem;height:2.25rem;border-radius:999px;border:1px solid rgba(228,199,107,.45);
        background:rgba(10,10,15,.72);color:#e4c76b;cursor:pointer;
        display:grid;place-items:center;font-size:1.1rem;line-height:1;z-index:2;
    }
    .game-rule-nav:hover{background:rgba(228,199,107,.18)}
    .game-rule-nav.prev{left:.65rem}
    .game-rule-nav.next{right:.65rem}
    .game-rule-dots{display:flex;justify-content:center;gap:.4rem;margin-top:.7rem}
    .game-rule-dot{
        width:.55rem;height:.55rem;border-radius:999px;border:0;padding:0;
        background:rgba(156,163,175,.45);cursor:pointer;
    }
    .game-rule-dot[aria-current="true"]{background:#e4c76b}
    .game-rule-slider[data-count="1"] .game-rule-nav,
    .game-rule-slider[data-count="1"] + .game-rule-dots{display:none}
    @media(min-width:768px){
        .game-rule-slide{min-height:14rem}
        .game-rule-slide img{max-height:26rem}
    }
</style>
<main class="max-w-5xl mx-auto px-4 pt-28 pb-20">
    <p class="text-brand-cyan uppercase tracking-widest text-xs mb-2">Cabang</p>
    <h1 class="font-gaming text-4xl mb-3 text-brand-gold">GAMES</h1>
    <p class="text-gray-400 text-sm mb-10">Games yang akan Di pertandingkan Selama Event </p>

    <div class="space-y-6">
        @forelse ($games as $game)
            <article id="{{ $game->slug }}" class="match-card bg-brand-card border border-white/5 rounded-2xl scroll-mt-28 overflow-hidden">
                <div class="relative aspect-video bg-gradient-to-br from-brand-purple/40 via-brand-dark to-brand-cyan/30">
                    @if ($game->bannerUrl())
                        @if ($game->bannerIsVideo())
                            <video
                                class="absolute inset-0 w-full h-full object-cover"
                                autoplay
                                muted
                                loop
                                playsinline
                                preload="metadata"
                                aria-label="Banner {{ $game->name }}"
                            >
                                <source src="{{ $game->bannerUrl() }}" type="{{ $game->bannerMime() }}">
                            </video>
                        @else
                            <img src="{{ $game->bannerUrl() }}" alt="Banner {{ $game->name }}" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                        @endif
                    @endif
                    <div class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-black/80 to-transparent"></div>
                    <h2 class="absolute bottom-4 left-6 right-6 z-10 font-gaming text-2xl md:text-3xl drop-shadow-lg">{{ strtoupper($game->name) }}</h2>
                </div>
                <div class="p-6 flex flex-col md:flex-row md:items-start justify-between gap-4 overflow-visible">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-gray-400">{{ $game->formatSummary() }}</p>
                        <p class="text-sm text-gray-400 mt-1">
                            Roster:
                            @if ($game->requires_roster)
                                <span class="text-brand-cyan">aktif</span>
                            @else
                                <span class="text-gray-500">tidak aktif</span>
                            @endif
                            @if (! $game->requires_roster && $game->format === 'heat')
                                · poin per grup diisi panitia setelah sesi
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('jadwal', ['game' => $game->slug]) }}" class="text-sm uppercase tracking-wider text-brand-cyan shrink-0">Lihat jadwal →</a>
                </div>
                @if ($game->ruleImages->isNotEmpty())
                    <div class="game-rule-gallery">
                        <p class="game-rule-gallery-label">Peraturan Games</p>
                        <div class="game-rule-slider" data-count="{{ $game->ruleImages->count() }}">
                            <div class="game-rule-track">
                                @foreach ($game->ruleImages as $image)
                                    <figure class="game-rule-slide">
                                        <img src="{{ $image->url() }}" alt="{{ $image->caption ?: 'Peraturan '.$game->name }}" loading="lazy">
                                    </figure>
                                @endforeach
                            </div>
                            @if ($game->ruleImages->count() > 1)
                                <button type="button" class="game-rule-nav prev" aria-label="Gambar sebelumnya">‹</button>
                                <button type="button" class="game-rule-nav next" aria-label="Gambar berikutnya">›</button>
                            @endif
                        </div>
                        @if ($game->ruleImages->count() > 1)
                            <div class="game-rule-dots" role="tablist" aria-label="Navigasi gambar peraturan">
                                @foreach ($game->ruleImages as $index => $image)
                                    <button type="button" class="game-rule-dot" aria-label="Gambar {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}" data-index="{{ $index }}"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
                @if ($game->sanitizedRules())
                    <div class="px-6 pb-6">
                        <div class="game-rules-wrap" data-collapsed="true">
                            <div class="game-rules pl-1">
                                {!! $game->sanitizedRules() !!}
                            </div>
                            <button type="button" class="game-rules-toggle" aria-expanded="false">More info</button>
                        </div>
                    </div>
                @elseif ($game->ruleImages->isNotEmpty())
                    <div class="pb-4"></div>
                @endif
            </article>
        @empty
            <div class="bg-brand-card border border-white/5 rounded-2xl p-10 text-center">
                <p class="font-gaming text-lg mb-2">BELUM ADA CABANG</p>
                <p class="text-sm text-gray-500">Administrator belum mengaktifkan game.</p>
            </div>
        @endforelse
    </div>
</main>
<script>
(function () {
    document.querySelectorAll('.game-rules-wrap').forEach(function (wrap) {
        const rules = wrap.querySelector('.game-rules');
        const toggle = wrap.querySelector('.game-rules-toggle');
        if (!rules || !toggle) return;

        if (rules.scrollHeight <= rules.clientHeight + 4) {
            wrap.dataset.short = 'true';
            wrap.dataset.collapsed = 'false';
            return;
        }

        toggle.addEventListener('click', function () {
            const open = wrap.dataset.collapsed !== 'true';
            wrap.dataset.collapsed = open ? 'true' : 'false';
            toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
            toggle.textContent = open ? 'More info' : 'Show less';
        });
    });

    document.querySelectorAll('.game-rule-gallery').forEach(function (gallery) {
        const slider = gallery.querySelector('.game-rule-slider');
        const track = gallery.querySelector('.game-rule-track');
        const slides = gallery.querySelectorAll('.game-rule-slide');
        const dots = gallery.querySelectorAll('.game-rule-dot');
        const prev = gallery.querySelector('.game-rule-nav.prev');
        const next = gallery.querySelector('.game-rule-nav.next');
        if (!slider || !track || slides.length < 2) return;

        let index = 0;
        let startX = 0;
        let deltaX = 0;
        let dragging = false;

        function goTo(nextIndex) {
            index = (nextIndex + slides.length) % slides.length;
            track.style.transform = 'translateX(' + (-index * 100) + '%)';
            dots.forEach(function (dot, i) {
                dot.setAttribute('aria-current', i === index ? 'true' : 'false');
            });
        }

        if (prev) prev.addEventListener('click', function () { goTo(index - 1); });
        if (next) next.addEventListener('click', function () { goTo(index + 1); });
        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                goTo(Number(dot.dataset.index) || 0);
            });
        });

        slider.addEventListener('touchstart', function (event) {
            if (!event.touches[0]) return;
            dragging = true;
            startX = event.touches[0].clientX;
            deltaX = 0;
            track.style.transition = 'none';
        }, { passive: true });

        slider.addEventListener('touchmove', function (event) {
            if (!dragging || !event.touches[0]) return;
            deltaX = event.touches[0].clientX - startX;
            const offset = (-index * 100) + (deltaX / slider.clientWidth * 100);
            track.style.transform = 'translateX(' + offset + '%)';
        }, { passive: true });

        slider.addEventListener('touchend', function () {
            if (!dragging) return;
            dragging = false;
            track.style.transition = '';
            if (Math.abs(deltaX) > 40) {
                goTo(deltaX < 0 ? index + 1 : index - 1);
            } else {
                goTo(index);
            }
        });
    });
})();
</script>
</x-layouts.public>
