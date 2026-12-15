<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameGalleryPhoto;
use App\Models\GameMatch;
use App\Models\MatchTeam;
use App\Models\Team;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_event_and_teams(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('BedeBest')
            ->assertSee('BE DE BEST & SPARTA 2027')
            ->assertSee('Achilles')
            ->assertSee('Odysseus')
            ->assertSee('Hercules')
            ->assertSee('Perseus')
            ->assertSee('Mini Soccer')
            ->assertSee('id="nav-toggle"', false)
            ->assertSee('id="mobile-nav"', false)
            ->assertSee('Buka menu')
            ->assertSee('Jadwal pertandingan menyusul.')
            ->assertSee('Gallery')
            ->assertSee(route('gallery'), false)
            ->assertSee('Buka gallery')
            ->assertDontSee('Empat grup: Achilles')
            ->assertDontSee('roster on')
            ->assertDontSee('roster off');

        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_home_gallery_section_shows_preview_photos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        GameGalleryPhoto::query()->create([
            'game_id' => $soccer->id,
            'path' => 'gallery/games/'.$soccer->id.'/preview.jpg',
            'caption' => 'Preview home',
            'sort_order' => 1,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mini Soccer')
            ->assertSee('storage/gallery/games/'.$soccer->id.'/preview.jpg')
            ->assertSee('Lihat lebih banyak foto')
            ->assertSee(route('gallery'), false);
    }

    public function test_home_countdown_targets_nearest_upcoming_match(): void
    {
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));

        $hercules = Team::query()->where('slug', 'hercules')->firstOrFail();
        $perseus = Team::query()->where('slug', 'perseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $voli = Game::query()->where('slug', 'voli')->firstOrFail();

        $next = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'status' => 'upcoming',
        ]);
        MatchTeam::query()->create(['match_id' => $next->id, 'team_id' => $hercules->id, 'sort_order' => 1]);
        MatchTeam::query()->create(['match_id' => $next->id, 'team_id' => $perseus->id, 'sort_order' => 2]);

        $later = GameMatch::query()->create([
            'game_id' => $voli->id,
            'round_label' => 'Babak 1',
            'scheduled_at' => '2026-11-22 08:00:00',
            'status' => 'upcoming',
        ]);
        MatchTeam::query()->create(['match_id' => $later->id, 'team_id' => $hercules->id, 'sort_order' => 1]);
        MatchTeam::query()->create(['match_id' => $later->id, 'team_id' => $perseus->id, 'sort_order' => 2]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<p id="countdown-days" class="font-gaming text-4xl sm:text-5xl text-brand-cyan">01</p>', false)
            ->assertSee('<p id="countdown-hours" class="font-gaming text-4xl sm:text-5xl text-brand-cyan">06</p>', false)
            ->assertSee('<p id="countdown-minutes" class="font-gaming text-4xl sm:text-5xl text-brand-cyan">30</p>', false)
            ->assertSee('<p id="countdown-seconds" class="font-gaming text-4xl sm:text-5xl text-brand-cyan">00</p>', false)
            ->assertSee('Detik')
            ->assertSee('Countdown menuju pertandingan berikutnya.')
            ->assertSee('Menuju · Mini Soccer · Final')
            ->assertDontSee('Menuju · Voli')
            ->assertDontSee('Empat grup: Achilles');

        Carbon::setTestNow();
    }

    public function test_home_countdown_is_zero_while_a_match_is_live(): void
    {
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-11-21 09:15:00', 'Asia/Jakarta'));

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $hercules = Team::query()->where('slug', 'hercules')->firstOrFail();
        $perseus = Team::query()->where('slug', 'perseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $live = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'status' => 'live',
        ]);
        MatchTeam::query()->create(['match_id' => $live->id, 'team_id' => $achilles->id, 'sort_order' => 1, 'score_cache' => 2]);
        MatchTeam::query()->create(['match_id' => $live->id, 'team_id' => $odysseus->id, 'sort_order' => 2, 'score_cache' => 1]);

        $upcoming = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'status' => 'upcoming',
        ]);
        MatchTeam::query()->create(['match_id' => $upcoming->id, 'team_id' => $hercules->id, 'sort_order' => 1]);
        MatchTeam::query()->create(['match_id' => $upcoming->id, 'team_id' => $perseus->id, 'sort_order' => 2]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-live="1"', false)
            ->assertSee('Pertandingan sedang berlangsung.')
            ->assertSee('Sedang berlangsung · Mini Soccer · Semifinal')
            ->assertDontSee('Menuju · Mini Soccer · Final');

        Carbon::setTestNow();
    }

    public function test_home_shows_three_latest_finished_results(): void
    {
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00', 'Asia/Jakarta'));

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $hercules = Team::query()->where('slug', 'hercules')->firstOrFail();
        $perseus = Team::query()->where('slug', 'perseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $voli = Game::query()->where('slug', 'voli')->firstOrFail();

        $oldest = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Babak 1',
            'scheduled_at' => '2026-11-18 09:00:00',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create(['match_id' => $oldest->id, 'team_id' => $achilles->id, 'sort_order' => 1, 'score_cache' => 1]);
        MatchTeam::query()->create(['match_id' => $oldest->id, 'team_id' => $odysseus->id, 'sort_order' => 2, 'score_cache' => 0]);

        $mid = GameMatch::query()->create([
            'game_id' => $voli->id,
            'round_label' => 'Grup A',
            'scheduled_at' => '2026-11-19 09:00:00',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create(['match_id' => $mid->id, 'team_id' => $hercules->id, 'sort_order' => 1, 'score_cache' => 3]);
        MatchTeam::query()->create(['match_id' => $mid->id, 'team_id' => $perseus->id, 'sort_order' => 2, 'score_cache' => 1]);

        $latest = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-20 09:00:00',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create(['match_id' => $latest->id, 'team_id' => $achilles->id, 'sort_order' => 1, 'score_cache' => 2]);
        MatchTeam::query()->create(['match_id' => $latest->id, 'team_id' => $hercules->id, 'sort_order' => 2, 'score_cache' => 1]);

        $olderStill = GameMatch::query()->create([
            'game_id' => $voli->id,
            'round_label' => 'Grup B',
            'scheduled_at' => '2026-11-17 09:00:00',
            'status' => 'selesai',
        ]);
        MatchTeam::query()->create(['match_id' => $olderStill->id, 'team_id' => $odysseus->id, 'sort_order' => 1, 'score_cache' => 2]);
        MatchTeam::query()->create(['match_id' => $olderStill->id, 'team_id' => $perseus->id, 'sort_order' => 2, 'score_cache' => 2]);

        $html = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Hasil')
            ->assertSee('Pertandingan')
            ->assertDontSee('Lihat semua di jadwal')
            ->assertSee('Lihat hasil keseluruhan')
            ->assertSee(route('jadwal'), false)
            ->getContent();

        $start = strpos($html, 'Hasil <span class="text-brand-cyan">Pertandingan</span>');
        $end = strpos($html, '>Games</h2>', $start);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $resultsHtml = substr($html, $start, $end - $start);

        $this->assertStringContainsString('Semifinal', $resultsHtml);
        $this->assertStringContainsString('Grup A', $resultsHtml);
        $this->assertStringContainsString('Babak 1', $resultsHtml);
        $this->assertStringNotContainsString('Grup B', $resultsHtml);
        $this->assertTrue(strpos($resultsHtml, 'Semifinal') < strpos($resultsHtml, 'Grup A'));
        $this->assertTrue(strpos($resultsHtml, 'Grup A') < strpos($resultsHtml, 'Babak 1'));

        Carbon::setTestNow();
    }

    public function test_home_upcoming_section_excludes_live_matches(): void
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $hercules = Team::query()->where('slug', 'hercules')->firstOrFail();
        $perseus = Team::query()->where('slug', 'perseus')->firstOrFail();
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $live = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'location' => 'Lapangan',
            'status' => 'live',
        ]);
        MatchTeam::query()->create(['match_id' => $live->id, 'team_id' => $achilles->id, 'sort_order' => 1, 'score_cache' => 2]);
        MatchTeam::query()->create(['match_id' => $live->id, 'team_id' => $odysseus->id, 'sort_order' => 2, 'score_cache' => 1]);

        $upcoming = GameMatch::query()->create([
            'game_id' => $soccer->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:30:00',
            'location' => 'GOR',
            'status' => 'upcoming',
        ]);
        MatchTeam::query()->create(['match_id' => $upcoming->id, 'team_id' => $hercules->id, 'sort_order' => 1]);
        MatchTeam::query()->create(['match_id' => $upcoming->id, 'team_id' => $perseus->id, 'sort_order' => 2]);

        $html = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Live')
            ->assertSee('ACHILLES')
            ->assertSee('16:30')
            ->getContent();

        $start = strpos($html, 'Upcoming');
        $end = strpos($html, '>Games</h2>', $start);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $upcomingHtml = substr($html, $start, $end - $start);

        $this->assertStringContainsString('HERCULES', $upcomingHtml);
        $this->assertStringContainsString('PERSEUS', $upcomingHtml);
        $this->assertStringContainsString('16:30', $upcomingHtml);
        $this->assertStringContainsString('Lihat Detail', $upcomingHtml);
        $this->assertStringContainsString(route('jadwal.show', $upcoming), $upcomingHtml);
        $this->assertStringNotContainsString('Live', $upcomingHtml);
        $this->assertStringNotContainsString('ACHILLES', $upcomingHtml);
        $this->assertStringNotContainsString('ODYSSEUS', $upcomingHtml);

        $liveStart = strpos($html, 'id="live-score"');
        $this->assertNotFalse($liveStart);
        $liveHtml = substr($html, $liveStart, $start - $liveStart);
        $this->assertStringContainsString('Lihat Detail', $liveHtml);
        $this->assertStringContainsString(route('jadwal.show', $live), $liveHtml);
    }

    public function test_live_score_endpoint_is_public(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('live-score'))
            ->assertOk()
            ->assertJson(['live' => null]);
    }
}
