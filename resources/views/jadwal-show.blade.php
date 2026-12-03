<x-layouts.public :setting="$setting" active="jadwal" :title="$match->scheduleLabel().' | '.($setting->name ?? 'BedeBest')">
@php
    $sides = $match->matchTeams;
    $duel = $match->isDuel();
    $periodLine = $match->periodLine();
    $rankedSides = $sides
        ->sort(function ($left, $right) {
            $totalLeft = (int) $left->points_awarded + (int) $left->bonus_pemenang + (int) $left->poin_personil;
            $totalRight = (int) $right->points_awarded + (int) $right->bonus_pemenang + (int) $right->poin_personil;

            if ($totalLeft === $totalRight) {
                $scoreLeft = (int) ($left->score_cache ?? 0);
                $scoreRight = (int) ($right->score_cache ?? 0);

                return [$scoreRight, (int) $left->sort_order] <=> [$scoreLeft, (int) $right->sort_order];
            }

            return [$totalRight, (int) $left->sort_order] <=> [$totalLeft, (int) $right->sort_order];
        })
        ->values();
@endphp
<main class="max-w-5xl mx-auto px-4 pt-32 pb-20">
    <a href="{{ route('jadwal', array_filter(['game' => $match->game?->slug])) }}" class="inline-flex text-sm text-brand-cyan hover:text-brand-gold mb-6">← Kembali ke jadwal</a>

    <div class="flex flex-wrap items-start justify-between gap-4 mb-8">
        <div>
            <p class="text-brand-purple uppercase tracking-[0.2em] text-sm font-bold mb-2">{{ $match->game?->name }}</p>
            <h1 class="font-gaming text-3xl md:text-4xl uppercase mb-2">{{ $match->round_label ?: 'Detail pertandingan' }}</h1>
            <p class="text-sm text-gray-400">
                {{ $match->scheduleStamp() ?: 'Jadwal menyusul' }}
                @if ($match->game)
                    · {{ $match->game->formatLabel() }}
                @endif
            </p>
        </div>
        <div class="text-right">
            @if ($match->status === 'live')
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red-500/20 text-red-400 border border-red-500/40 text-xs uppercase">
                    <span class="w-2 h-2 rounded-full bg-red-500 live-dot animate-pulse"></span> Live
                </span>
            @elseif ($match->status === 'selesai')
                <span class="inline-flex px-3 py-1 rounded-full bg-white/10 text-gray-300 text-xs uppercase">Selesai</span>
            @else
                <span class="inline-flex px-3 py-1 rounded-full border border-brand-purple/40 text-brand-purple text-xs uppercase">Mendatang</span>
            @endif
            <div class="mt-3 flex justify-end">
                <x-zoom-watch-button :match="$match" />
            </div>
        </div>
    </div>

    <section class="match-card bg-brand-card border {{ $match->status === 'live' ? 'border-red-500/30' : 'border-white/5' }} rounded-2xl p-6 mb-8">
        @if ($duel)
            @php
                $home = $sides[0];
                $away = $sides[1];
            @endphp
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center gap-4 w-full md:w-1/3">
                    <x-team-avatar :team="$home->team" />
                    <div>
                        <h2 class="font-gaming font-bold flex items-center gap-1">{{ strtoupper($home->team->name) }} <x-winner-star :side="$home" /></h2>
                        <a href="{{ route('tim.show', $home->team) }}" class="text-[11px] text-brand-cyan">Profil grup →</a>
                    </div>
                </div>
                <div class="text-center w-full md:w-1/3 border-y md:border-y-0 md:border-x border-white/10 py-4 md:py-0">
                    @if ($showScore)
                        <p class="font-gaming text-5xl text-brand-cyan">{{ $home->score_cache ?? 0 }} <span class="text-brand-cyan">:</span> {{ $away->score_cache ?? 0 }}</p>
                        @if ($periodLine)
                            <p class="text-xs text-gray-400 mt-2">Babak: {{ $periodLine }}</p>
                        @endif
                    @else
                        <p class="font-gaming text-4xl text-brand-purple">{{ $match->scheduled_at?->format('H:i') ?? '--:--' }}</p>
                        <p class="text-xs text-gray-400 mt-1">Belum ada skor</p>
                    @endif
                </div>
                <div class="flex items-center justify-end gap-4 w-full md:w-1/3 text-right">
                    <div>
                        <h2 class="font-gaming font-bold flex items-center justify-end gap-1"><x-winner-star :side="$away" /> {{ strtoupper($away->team->name) }}</h2>
                        <a href="{{ route('tim.show', $away->team) }}" class="text-[11px] text-brand-cyan">Profil grup →</a>
                    </div>
                    <x-team-avatar :team="$away->team" />
                </div>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($rankedSides as $side)
                    @php
                        $rank = $loop->iteration;
                        $rankColor = match ($rank) {
                            1 => 'text-brand-gold',
                            2 => 'text-[#c0c7d1]',
                            3 => 'text-[#cd7f32]',
                            default => 'text-white',
                        };
                    @endphp
                    <div class="flex items-center justify-between gap-3 py-2 {{ $loop->last ? '' : 'border-b border-white/5' }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="font-gaming w-6 shrink-0 {{ $rankColor }}">{{ $rank }}</span>
                            <x-team-avatar :team="$side->team" size="w-10 h-10" />
                            <div class="min-w-0">
                                <p class="font-gaming font-bold truncate flex items-center gap-1">{{ strtoupper($side->team->name) }} <x-winner-star :side="$side" /></p>
                                <a href="{{ route('tim.show', $side->team) }}" class="text-[11px] text-brand-cyan">Profil grup →</a>
                            </div>
                        </div>
                        @if ($showScore)
                            <p class="font-gaming text-2xl text-brand-cyan shrink-0">{{ $side->score_cache ?? 0 }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($showPoints)
        <section class="bg-brand-card border border-white/5 rounded-2xl p-6 mb-8 overflow-x-auto">
            <h2 class="font-gaming text-xl mb-4">Poin pertandingan</h2>
            <table class="w-full min-w-[520px] text-sm">
                <thead>
                    <tr class="text-[10px] uppercase text-gray-500 border-b border-white/10">
                        <th class="text-left py-2">#</th>
                        <th class="text-left py-2">Grup</th>
                        <th class="text-right py-2">Poin games</th>
                        <th class="text-right py-2">Poin Supporter</th>
                        <th class="text-right py-2">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rankedSides as $side)
                        @php
                            $rank = $loop->iteration;
                            $rankColor = match ($rank) {
                                1 => 'text-brand-gold',
                                2 => 'text-[#c0c7d1]',
                                3 => 'text-[#cd7f32]',
                                default => 'text-white',
                            };
                            $poinGames = (int) $side->points_awarded + (int) $side->bonus_pemenang;
                            $poinSupporter = (int) $side->poin_personil;
                            $total = $poinGames + $poinSupporter;
                        @endphp
                        <tr class="{{ $loop->last ? '' : 'border-b border-white/5' }} {{ $rank === 1 && $total > 0 ? 'bg-yellow-500/10' : '' }}">
                            <td class="py-3 font-gaming {{ $rankColor }}">{{ $rank }}</td>
                            <td class="py-3">
                                <span class="inline-flex items-center gap-1 font-gaming">{{ $side->team->name }} <x-winner-star :side="$side" /></span>
                                @if ((int) $side->bonus_pemenang > 0)
                                    <span class="block text-[11px] text-gray-500">termasuk bonus {{ $side->bonus_pemenang }}{{ $side->bonus_keterangan ? ' · '.$side->bonus_keterangan : '' }}</span>
                                @endif
                            </td>
                            <td class="text-right py-3">{{ $poinGames }}</td>
                            <td class="text-right py-3 text-gray-400">{{ $poinSupporter }}</td>
                            <td class="text-right py-3 font-gaming {{ $rank === 1 ? 'text-brand-cyan' : '' }}">{{ $total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="text-[11px] text-gray-500 mt-3">Total = poin games + Poin Supporter.</p>

            @if ($match->status === 'selesai' && $rankedSides->contains(fn ($side) => filled($side->points_notes)))
                <div class="mt-6 space-y-4">
                    <h3 class="font-gaming text-base text-brand-gold">Detail poin</h3>
                    @foreach ($rankedSides as $side)
                        @if (filled($side->points_notes))
                            <div class="rounded-xl border border-white/10 bg-black/20 p-4">
                                <p class="font-gaming mb-2 inline-flex items-center gap-1">{{ $side->team->name }} <x-winner-star :side="$side" /></p>
                                <p class="text-sm text-gray-300 whitespace-pre-line leading-relaxed">{{ $side->points_notes }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="bg-brand-card border border-white/5 rounded-2xl p-6">
        <h2 class="font-gaming text-xl mb-2">Roster</h2>
        @if (! $match->game?->requires_roster)
            <p class="text-sm text-gray-500">Cabang ini tidak memakai roster.</p>
        @elseif ($rostersByTeam->isEmpty())
            <p class="text-sm text-gray-500">Roster belum diisi panitia/PIC.</p>
        @else
            <div class="grid md:grid-cols-2 gap-6 mt-4">
                @foreach ($sides as $side)
                    @php $teamRosters = $rostersByTeam->get($side->team_id, collect()); @endphp
                    <div>
                        <div class="flex items-center gap-3 mb-3">
                            <x-team-avatar :team="$side->team" size="w-9 h-9" />
                            <h3 class="font-gaming">{{ strtoupper($side->team->name) }}</h3>
                        </div>
                        @if ($teamRosters->isEmpty())
                            <p class="text-sm text-gray-500">Belum ada pemain dipilih.</p>
                        @else
                            <ul class="space-y-3">
                                @foreach ($teamRosters as $row)
                                    @php $participant = $row->participant; @endphp
                                    @if ($participant)
                                        <li class="flex items-center justify-between gap-3 text-base md:text-lg border-b border-white/5 pb-2.5">
                                            <span class="font-medium text-brand-gold">{{ $participant->name }}</span>
                                            @if ($participant->leadershipLabel())
                                                <span class="text-xs uppercase tracking-wider text-brand-gold shrink-0">{{ $participant->leadershipLabel() }}</span>
                                            @else
                                                <span class="text-xs uppercase tracking-wider text-gray-400 shrink-0">Player</span>
                                            @endif
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</main>
</x-layouts.public>
