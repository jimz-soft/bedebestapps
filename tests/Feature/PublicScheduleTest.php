<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameMatch;
use App\Models\MatchRoster;
use App\Models\MatchTeam;
use App\Models\Participant;
use App\Models\Team;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_schedule_shows_placeholder_when_empty(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('jadwal'))
            ->assertOk()
            ->assertSee('Jadwal')
            ->assertSee('Pertandingan')
            ->assertDontSee('BELUM ADA JADWAL')
            ->assertDontSee('Jadwal pertandingan belum diisi panitia.')
            ->assertDontSee('Halaman ini menyusul');
    }

    public function test_public_schedule_renders_duel_and_heat_cards_from_mockup(): void
    {
        $this->seed(DatabaseSeeder::class);

        $teams = Team::query()->orderBy('sort_order')->get();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $mukbang = Game::query()->where('slug', 'mukbang')->firstOrFail();

        $live = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'location' => 'Lapangan',
            'status' => 'live',
        ]);
        MatchTeam::query()->create(['match_id' => $live->id, 'team_id' => $teams[0]->id, 'sort_order' => 1, 'score_cache' => 2]);
        MatchTeam::query()->create(['match_id' => $live->id, 'team_id' => $teams[1]->id, 'sort_order' => 2, 'score_cache' => 1]);

        $upcoming = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'location' => 'GOR',
            'status' => 'upcoming',
        ]);
        MatchTeam::query()->create(['match_id' => $upcoming->id, 'team_id' => $teams[2]->id, 'sort_order' => 1]);
        MatchTeam::query()->create(['match_id' => $upcoming->id, 'team_id' => $teams[3]->id, 'sort_order' => 2]);

        $heat = GameMatch::query()->create([
            'game_id' => $mukbang->id,
            'round_label' => 'Lomba bersama',
            'scheduled_at' => '2026-11-21 18:00:00',
            'location' => 'Aula utama',
            'zoom_link' => 'https://zoom.us/j/1234567890',
            'status' => 'upcoming',
        ]);
        foreach ($teams as $index => $team) {
            MatchTeam::query()->create(['match_id' => $heat->id, 'team_id' => $team->id, 'sort_order' => $index + 1]);
        }

        $this->get(route('jadwal'))
            ->assertOk()
            ->assertSee('Sabtu, 21 November 2026')
            ->assertSee('ACHILLES')
            ->assertSee('ODYSSEUS')
            ->assertSee('Live')
            ->assertSee('2')
            ->assertSee('1')
            ->assertSee('16:30')
            ->assertSee('21 Nov · GOR')
            ->assertSee('HERCULES')
            ->assertSee('PERSEUS')
            ->assertSee('18:00')
            ->assertSee('21 Nov · Aula utama')
            ->assertSee('MUKBANG')
            ->assertSee('Lomba bersama')
            ->assertSee('Watch on')
            ->assertSee('Zoom')
            ->assertSee('Lihat Detail')
            ->assertSee(route('jadwal.show', $live), false)
            ->assertSee('https://zoom.us/j/1234567890', false);

        $this->get(route('jadwal', ['game' => 'mukbang']))
            ->assertOk()
            ->assertSee('MUKBANG')
            ->assertDontSee('ACHILLES')
            ->assertDontSee('16:30');

        $this->get(route('jadwal', ['status' => 'live']))
            ->assertOk()
            ->assertSee('ACHILLES')
            ->assertDontSee('16:30')
            ->assertDontSee('MUKBANG');
    }

    public function test_schedule_icons_use_logo_not_group_banner(): void
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $match = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'location' => 'GOR',
            'status' => 'upcoming',
        ]);
        MatchTeam::query()->create(['match_id' => $match->id, 'team_id' => $achilles->id, 'sort_order' => 1]);
        MatchTeam::query()->create(['match_id' => $match->id, 'team_id' => $odysseus->id, 'sort_order' => 2]);

        $this->get(route('jadwal'))
            ->assertOk()
            ->assertSee('>ACH<', false)
            ->assertSee('>ODY<', false)
            ->assertDontSee('images/teams/achilles.jpg')
            ->assertDontSee('images/teams/odysseus.jpg');

        $achilles->update(['logo_path' => 'logos/teams/achilles.png']);

        $this->get(route('jadwal'))
            ->assertOk()
            ->assertSee('storage/logos/teams/achilles.png')
            ->assertDontSee('images/teams/achilles.jpg');
    }

    public function test_finished_match_marks_winning_team_with_a_star(): void
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $match = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'location' => 'GOR',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create([
            'match_id' => $match->id,
            'team_id' => $achilles->id,
            'sort_order' => 1,
            'score_cache' => 3,
            'result' => 'win',
        ]);
        MatchTeam::query()->create([
            'match_id' => $match->id,
            'team_id' => $odysseus->id,
            'sort_order' => 2,
            'score_cache' => 1,
            'result' => 'loss',
        ]);

        $html = $this->get(route('jadwal', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('ACHILLES')
            ->assertSee('ODYSSEUS')
            ->assertSee('Pemenang')
            ->assertSee('★')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'aria-label="Pemenang"'));
    }

    public function test_public_match_detail_shows_score_points_and_roster(): void
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $captain = Participant::query()->create([
            'team_id' => $achilles->id,
            'name' => 'Kapten Achilles',
            'is_player' => true,
            'is_personil' => false,
            'is_captain' => true,
            'is_co_captain' => false,
        ]);
        $player = Participant::query()->create([
            'team_id' => $odysseus->id,
            'name' => 'Pemain Odysseus',
            'is_player' => true,
            'is_personil' => false,
            'is_captain' => false,
            'is_co_captain' => false,
        ]);

        $match = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'location' => 'GOR',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create([
            'match_id' => $match->id,
            'team_id' => $achilles->id,
            'sort_order' => 1,
            'score_cache' => 3,
            'points_awarded' => 10,
            'poin_personil' => 4,
            'bonus_pemenang' => 5,
            'points_notes' => 'Juara 1 sesi · ranking 10 + supporter 4',
            'result' => 'win',
        ]);
        MatchTeam::query()->create([
            'match_id' => $match->id,
            'team_id' => $odysseus->id,
            'sort_order' => 2,
            'score_cache' => 1,
            'points_awarded' => 4,
            'poin_personil' => 3,
            'bonus_pemenang' => 0,
            'points_notes' => 'Runner-up · supporter 3',
            'result' => 'loss',
        ]);
        MatchRoster::query()->create([
            'match_id' => $match->id,
            'team_id' => $achilles->id,
            'participant_id' => $captain->id,
        ]);
        MatchRoster::query()->create([
            'match_id' => $match->id,
            'team_id' => $odysseus->id,
            'participant_id' => $player->id,
        ]);

        $this->get(route('jadwal'))
            ->assertOk()
            ->assertSee(route('jadwal.show', $match), false);

        $this->get(route('jadwal.show', $match))
            ->assertOk()
            ->assertSee('Final')
            ->assertSee('Mini Soccer')
            ->assertSee('ACHILLES')
            ->assertSee('ODYSSEUS')
            ->assertSee('3')
            ->assertSee('1')
            ->assertSee('Poin pertandingan')
            ->assertSee('Poin games')
            ->assertSee('Poin Supporter')
            ->assertSee('Detail poin')
            ->assertSee('Juara 1 sesi · ranking 10 + supporter 4')
            ->assertSee('Runner-up · supporter 3')
            ->assertSee('Kapten Achilles')
            ->assertSee('Captain')
            ->assertSee('Pemain Odysseus')
            ->assertSee('Kembali ke jadwal');
    }

    public function test_heat_match_detail_ranks_groups_by_points(): void
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $hercules = Team::query()->where('slug', 'hercules')->firstOrFail();
        $perseus = Team::query()->where('slug', 'perseus')->firstOrFail();
        $mukbang = Game::query()->where('slug', 'mukbang')->firstOrFail();

        $match = GameMatch::query()->create([
            'game_id' => $mukbang->id,
            'round_label' => 'Sesi Final Mukbang',
            'scheduled_at' => '2026-11-21 18:00:00',
            'location' => 'Aula utama',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create(['match_id' => $match->id, 'team_id' => $achilles->id, 'sort_order' => 1, 'points_awarded' => 10, 'poin_personil' => 9, 'score_cache' => 10]);
        MatchTeam::query()->create(['match_id' => $match->id, 'team_id' => $odysseus->id, 'sort_order' => 2, 'points_awarded' => 8, 'poin_personil' => 8, 'score_cache' => 8]);
        MatchTeam::query()->create(['match_id' => $match->id, 'team_id' => $hercules->id, 'sort_order' => 3, 'points_awarded' => 12, 'poin_personil' => 11, 'score_cache' => 12]);
        MatchTeam::query()->create(['match_id' => $match->id, 'team_id' => $perseus->id, 'sort_order' => 4, 'points_awarded' => 6, 'poin_personil' => 6, 'score_cache' => 6]);

        $html = $this->get(route('jadwal.show', $match))
            ->assertOk()
            ->assertSee('Poin pertandingan')
            ->getContent();

        $pointsStart = strpos($html, 'Poin pertandingan');
        $rosterStart = strpos($html, '>Roster<');
        $this->assertNotFalse($pointsStart);
        $this->assertNotFalse($rosterStart);
        $pointsHtml = substr($html, $pointsStart, $rosterStart - $pointsStart);

        $herculesPos = strpos($pointsHtml, 'Hercules');
        $achillesPos = strpos($pointsHtml, 'Achilles');
        $odysseusPos = strpos($pointsHtml, 'Odysseus');
        $perseusPos = strpos($pointsHtml, 'Perseus');

        $this->assertNotFalse($herculesPos);
        $this->assertNotFalse($achillesPos);
        $this->assertNotFalse($odysseusPos);
        $this->assertNotFalse($perseusPos);
        $this->assertTrue($herculesPos < $achillesPos);
        $this->assertTrue($achillesPos < $odysseusPos);
        $this->assertTrue($odysseusPos < $perseusPos);
    }

    public function test_points_notes_hidden_on_public_detail_until_match_finished(): void
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $match = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'location' => 'Lapangan',
            'status' => 'live',
        ]);
        MatchTeam::query()->create([
            'match_id' => $match->id,
            'team_id' => $achilles->id,
            'sort_order' => 1,
            'score_cache' => 2,
            'points_awarded' => 8,
            'poin_personil' => 2,
            'points_notes' => 'Catatan rahasia live',
        ]);
        MatchTeam::query()->create([
            'match_id' => $match->id,
            'team_id' => $odysseus->id,
            'sort_order' => 2,
            'score_cache' => 1,
            'points_awarded' => 3,
            'poin_personil' => 1,
        ]);

        $this->get(route('jadwal.show', $match))
            ->assertOk()
            ->assertSee('Poin pertandingan')
            ->assertDontSee('Detail poin')
            ->assertDontSee('Catatan rahasia live');
    }
}
