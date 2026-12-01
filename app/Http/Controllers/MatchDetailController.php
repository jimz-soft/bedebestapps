<?php

namespace App\Http\Controllers;

use App\Models\GameMatch;
use App\Models\Setting;
use Illuminate\View\View;

class MatchDetailController extends Controller
{
    public function __invoke(GameMatch $match): View
    {
        $match->load([
            'game',
            'matchTeams.team',
            'periods.scores',
            'rosters.participant',
        ]);

        $rostersByTeam = $match->rosters
            ->groupBy('team_id')
            ->map(function ($rows) {
                return $rows
                    ->sortBy(function ($row) {
                        $participant = $row->participant;

                        if ($participant?->is_captain) {
                            return 0;
                        }

                        if ($participant?->is_co_captain) {
                            return 1;
                        }

                        return 2;
                    })
                    ->values();
            });

        return view('jadwal-show', [
            'setting' => Setting::query()->first(),
            'match' => $match,
            'rostersByTeam' => $rostersByTeam,
            'showScore' => in_array($match->status, ['live', 'selesai'], true),
            'showPoints' => in_array($match->status, ['live', 'selesai'], true)
                || $match->matchTeams->contains(fn ($side) => (int) $side->points_awarded + (int) $side->bonus_pemenang + (int) $side->poin_personil > 0),
        ]);
    }
}
