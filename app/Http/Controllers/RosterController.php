<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameMatch;
use App\Models\MatchRoster;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RosterController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $this->actor($request);
        $allMatches = $this->availableMatches($user);
        $layout = $user->isAdministrator() ? 'layouts.panitia' : 'layouts.tim';
        $formAction = $user->isAdministrator() ? route('panitia.rosters.update') : route('pic.rosters.update');
        $canPickTeam = $user->isAdministrator();

        $games = $this->gamesFromMatches($allMatches);

        if ($games->isEmpty()) {
            return view('rosters.edit', [
                'layout' => $layout,
                'formAction' => $formAction,
                'games' => $games,
                'matches' => collect(),
                'syncMatches' => collect(),
                'match' => null,
                'game' => null,
                'team' => $canPickTeam ? null : $user->team,
                'teams' => collect(),
                'participants' => collect(),
                'selectedIds' => [],
                'blockedByGame' => [],
                'locked' => false,
                'lockReason' => null,
                'deadlineCountdown' => null,
                'canPickTeam' => $canPickTeam,
                'anchorMatch' => null,
            ]);
        }

        [$game, $team, $matches] = $this->resolveContext($request, $user, $allMatches, $games);
        $syncMatches = $this->syncableMatches($matches, $user);
        $anchorMatch = $this->anchorMatch($matches);

        $participants = Participant::query()
            ->where('team_id', $team->id)
            ->orderByDesc('is_captain')
            ->orderByDesc('is_co_captain')
            ->orderBy('name')
            ->get();

        $selectedIds = $this->canonicalSelectedIds($matches, $team->id);
        $blockedByGame = $this->blockedParticipantsByOtherGames($team->id, $game->id);

        return view('rosters.edit', [
            'layout' => $layout,
            'formAction' => $formAction,
            'games' => $games,
            'matches' => $matches,
            'syncMatches' => $syncMatches,
            'match' => $anchorMatch,
            'game' => $game,
            'team' => $team,
            'teams' => $this->teamsForGameMatches($matches),
            'participants' => $participants,
            'selectedIds' => $selectedIds,
            'blockedByGame' => $blockedByGame,
            'locked' => $this->isLocked($matches, $user),
            'lockReason' => $this->lockReason($matches, $user),
            'deadlineCountdown' => (! $canPickTeam && ! $this->cabangFullyFinished($matches))
                ? $this->rosterDeadlineCountdown($matches)
                : null,
            'canPickTeam' => $canPickTeam,
            'anchorMatch' => $anchorMatch,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->actor($request);
        $allMatches = $this->availableMatches($user);
        $games = $this->gamesFromMatches($allMatches);

        if ($games->isEmpty()) {
            throw ValidationException::withMessages([
                'game_id' => 'Belum ada jadwal pertandingan yang memakai roster.',
            ]);
        }

        [$game, $team, $matches] = $this->resolveContext($request, $user, $allMatches, $games);

        if ($this->isLocked($matches, $user)) {
            throw ValidationException::withMessages([
                'participant_ids' => $this->lockMessage($matches, $user),
            ]);
        }

        if (! $game->requires_roster) {
            throw ValidationException::withMessages([
                'game_id' => 'Cabang ini tidak memakai roster.',
            ]);
        }

        $ids = collect($request->input('participant_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $validCount = Participant::query()
            ->where('team_id', $team->id)
            ->whereIn('id', $ids)
            ->count();

        if ($validCount !== $ids->count()) {
            throw ValidationException::withMessages([
                'participant_ids' => 'Roster hanya boleh berisi peserta grup ini.',
            ]);
        }

        $min = (int) ($game->roster_min ?? 0);
        $max = (int) ($game->roster_max ?? 50);
        $count = $ids->count();

        if ($count < $min || $count > $max) {
            throw ValidationException::withMessages([
                'participant_ids' => 'Roster '.$game->name.' harus '.$min.'–'.$max.' pemain. Saat ini dipilih '.$count.'.',
            ]);
        }

        $blocked = $this->blockedParticipantsByOtherGames($team->id, $game->id)
            ->only($ids->all());

        if ($blocked->isNotEmpty()) {
            $names = $blocked
                ->map(fn (string $gameName, int $participantId) => Participant::query()->find($participantId)?->name.' ('.$gameName.')')
                ->filter()
                ->values()
                ->implode(', ');

            throw ValidationException::withMessages([
                'participant_ids' => 'Pemain sudah terikat cabang lain: '.$names.'. Hapus dulu dari roster cabang tersebut (jika masih terbuka) sebelum memilih di sini.',
            ]);
        }

        $syncMatches = $this->syncableMatches($matches, $user);

        if ($syncMatches->isEmpty()) {
            throw ValidationException::withMessages([
                'participant_ids' => 'Tidak ada jadwal yang bisa diubah di cabang ini.',
            ]);
        }

        foreach ($syncMatches as $match) {
            $existing = MatchRoster::query()
                ->where('match_id', $match->id)
                ->where('team_id', $team->id);

            if ($ids->isEmpty()) {
                $existing->delete();
            } else {
                $existing->whereNotIn('participant_id', $ids->all())->delete();
            }

            foreach ($ids as $participantId) {
                MatchRoster::query()->firstOrCreate([
                    'match_id' => $match->id,
                    'team_id' => $team->id,
                    'participant_id' => $participantId,
                ]);
            }
        }

        $index = $user->isAdministrator() ? 'panitia.rosters.edit' : 'pic.rosters.edit';

        return redirect()
            ->route($index, [
                'game_id' => $game->id,
                'team_id' => $team->id,
            ])
            ->with('status', 'Roster '.$team->name.' untuk cabang '.$game->name.' sudah disimpan ke '.$syncMatches->count().' jadwal terbuka. Match selesai tidak diubah.');
    }

    private function actor(Request $request): User
    {
        $user = $request->user();

        if ($user === null || $user->is_active !== true) {
            abort(403);
        }

        if ($user->isAdministrator()) {
            return $user;
        }

        if ($user->isUser() && $user->team_id) {
            return $user;
        }

        abort(403);
    }

    /**
     * @param  Collection<int, GameMatch>  $allMatches
     * @param  Collection<int, Game>  $games
     * @return array{0: Game, 1: Team, 2: Collection<int, GameMatch>}
     */
    private function resolveContext(Request $request, User $user, Collection $allMatches, Collection $games): array
    {
        $requestedMatch = null;
        if ($request->filled('match_id')) {
            $requestedMatch = $allMatches->firstWhere('id', (int) $request->input('match_id'));
        }

        $gameId = (int) $request->input(
            'game_id',
            $requestedMatch?->game_id ?? $games->first()->id
        );

        $game = $games->firstWhere('id', $gameId);

        if ($game === null) {
            if ($request->isMethod('PUT') || $request->isMethod('POST')) {
                throw ValidationException::withMessages([
                    'game_id' => 'Cabang ini tidak memakai roster.',
                ]);
            }

            $game = $games->first();
        }

        $matches = $allMatches->where('game_id', $game->id)->values();

        if ($matches->isEmpty()) {
            abort(404, 'Belum ada jadwal untuk cabang ini.');
        }

        $teamOptions = $this->teamsForGameMatches($matches);

        if ($user->isAdministrator()) {
            $teamId = (int) $request->input('team_id', $teamOptions->first()?->id);
            $team = $teamOptions->firstWhere('id', $teamId) ?? $teamOptions->first();
        } else {
            $team = $teamOptions->firstWhere('id', $user->team_id);
        }

        if ($team === null) {
            abort(404, 'Grup tidak ikut di cabang ini.');
        }

        $matches = $matches
            ->filter(fn (GameMatch $match) => $match->matchTeams->contains('team_id', $team->id))
            ->values();

        if ($matches->isEmpty()) {
            abort(404, 'Grup tidak ikut di cabang ini.');
        }

        return [$game, $team, $matches];
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     * @return Collection<int, Team>
     */
    private function teamsForGameMatches(Collection $matches): Collection
    {
        return $matches
            ->flatMap(fn (GameMatch $match) => $match->matchTeams->pluck('team'))
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     * @return Collection<int, Game>
     */
    private function gamesFromMatches(Collection $matches): Collection
    {
        return $matches
            ->map(fn (GameMatch $match) => $match->game)
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /**
     * @return Collection<int, GameMatch>
     */
    private function availableMatches(User $user): Collection
    {
        $query = GameMatch::query()
            ->with(['game', 'matchTeams.team'])
            ->whereHas('game', fn ($game) => $game->active()->where('requires_roster', true))
            ->orderByRaw("case status when 'live' then 0 when 'upcoming' then 1 else 2 end")
            ->orderByRaw('case when scheduled_at is null then 1 else 0 end')
            ->orderBy('scheduled_at')
            ->orderBy('id');

        if (! $user->isAdministrator()) {
            $query->whereHas('matchTeams', fn ($side) => $side->where('team_id', $user->team_id));
        }

        return $query->get();
    }

    /**
     * PIC: hanya sync match belum selesai (snapshot selesai utuh).
     * Panitia: boleh sync semua match cabang (koreksi / melepas ikatan).
     *
     * @param  Collection<int, GameMatch>  $matches
     * @return Collection<int, GameMatch>
     */
    private function syncableMatches(Collection $matches, User $user): Collection
    {
        return $matches
            ->filter(fn (GameMatch $match) => $user->isAdministrator() || $match->status !== 'selesai')
            ->sort($this->matchChronologySorter())
            ->values();
    }

    /**
     * Acuan H-1: match terbuka paling awal yang jadwalnya hari ini / ke depan.
     * Match lama yang masih "upcoming" tapi tanggalnya sudah lewat tidak mengunci cabang.
     *
     * @param  Collection<int, GameMatch>  $matches
     */
    private function anchorMatch(Collection $matches): ?GameMatch
    {
        $ordered = $matches->sort($this->matchChronologySorter())->values();
        $today = now()->timezone(config('app.timezone'))->startOfDay();

        $upcomingRelevant = $ordered->first(function (GameMatch $match) use ($today) {
            if ($match->status === 'selesai') {
                return false;
            }

            if ($match->scheduled_at === null) {
                return true;
            }

            return $match->scheduled_at
                ->copy()
                ->timezone(config('app.timezone'))
                ->startOfDay()
                ->greaterThanOrEqualTo($today);
        });

        if ($upcomingRelevant !== null) {
            return $upcomingRelevant;
        }

        return $ordered->first(fn (GameMatch $match) => $match->status !== 'selesai')
            ?? $ordered->first();
    }

    /**
     * @return callable(GameMatch, GameMatch): int
     */
    private function matchChronologySorter(): callable
    {
        return function (GameMatch $left, GameMatch $right): int {
            $leftTime = $left->scheduled_at?->getTimestamp() ?? PHP_INT_MAX;
            $rightTime = $right->scheduled_at?->getTimestamp() ?? PHP_INT_MAX;

            return [$leftTime, $left->id] <=> [$rightTime, $right->id];
        };
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     * @return list<int>
     */
    private function canonicalSelectedIds(Collection $matches, int $teamId): array
    {
        $ordered = $matches->sort($this->matchChronologySorter())->values();
        $open = $ordered->filter(fn (GameMatch $match) => $match->status !== 'selesai')->values();

        foreach ([$open, $ordered] as $pool) {
            foreach ($pool as $match) {
                $ids = MatchRoster::query()
                    ->where('match_id', $match->id)
                    ->where('team_id', $teamId)
                    ->orderBy('id')
                    ->pluck('participant_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if ($ids !== []) {
                    return $ids;
                }
            }
        }

        return [];
    }

    /**
     * @return Collection<int, string> participant_id => game name
     */
    private function blockedParticipantsByOtherGames(int $teamId, int $gameId): Collection
    {
        return MatchRoster::query()
            ->where('team_id', $teamId)
            ->whereHas('match', fn ($query) => $query->where('game_id', '!=', $gameId))
            ->with('match.game')
            ->get()
            ->mapWithKeys(function (MatchRoster $row) {
                $name = $row->match?->game?->name ?? 'cabang lain';

                return [(int) $row->participant_id => $name];
            });
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     */
    private function rosterInputDeadline(Collection $matches): ?CarbonInterface
    {
        $anchor = $this->anchorMatch($matches);

        if ($anchor?->scheduled_at === null) {
            return null;
        }

        return $anchor->scheduled_at
            ->copy()
            ->timezone(config('app.timezone'))
            ->subDay()
            ->setTime(23, 59, 59);
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     */
    private function cabangFullyFinished(Collection $matches): bool
    {
        return $matches->isNotEmpty()
            && $matches->every(fn (GameMatch $match) => $match->status === 'selesai');
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     */
    private function isLocked(Collection $matches, User $user): bool
    {
        if ($user->isAdministrator()) {
            return false;
        }

        if ($this->cabangFullyFinished($matches)) {
            return true;
        }

        $deadline = $this->rosterInputDeadline($matches);

        return $deadline !== null && now()->greaterThan($deadline);
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     */
    private function lockReason(Collection $matches, User $user): ?string
    {
        if ($user->isAdministrator() || ! $this->isLocked($matches, $user)) {
            return null;
        }

        if ($this->cabangFullyFinished($matches)) {
            return 'selesai';
        }

        return 'deadline';
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     */
    private function lockMessage(Collection $matches, User $user): string
    {
        return match ($this->lockReason($matches, $user)) {
            'deadline' => 'Roster cabang sudah terkunci. Batas input adalah sehari sebelum pertandingan pertama cabang ini pukul 23:59:59.',
            default => 'Roster cabang sudah terkunci karena semua pertandingan cabang ini sudah selesai.',
        };
    }

    /**
     * @param  Collection<int, GameMatch>  $matches
     * @return array{days: string, hours: string, minutes: string, seconds: string, remaining: int, expired: bool, label: string}|null
     */
    private function rosterDeadlineCountdown(Collection $matches): ?array
    {
        $deadline = $this->rosterInputDeadline($matches);

        if ($deadline === null) {
            return null;
        }

        $remaining = max(0, $deadline->getTimestamp() - now()->getTimestamp());
        $expired = $remaining <= 0;
        $diff = now()->diff($deadline);

        return [
            'days' => str_pad((string) ($expired ? 0 : $diff->days), 2, '0', STR_PAD_LEFT),
            'hours' => str_pad((string) ($expired ? 0 : $diff->h), 2, '0', STR_PAD_LEFT),
            'minutes' => str_pad((string) ($expired ? 0 : $diff->i), 2, '0', STR_PAD_LEFT),
            'seconds' => str_pad((string) ($expired ? 0 : $diff->s), 2, '0', STR_PAD_LEFT),
            'remaining' => $remaining,
            'expired' => $expired,
            'label' => 'Batas: '.$deadline->timezone(config('app.timezone'))->format('d M Y H:i:s').' (H-1 pertandingan pertama cabang)',
        ];
    }
}
