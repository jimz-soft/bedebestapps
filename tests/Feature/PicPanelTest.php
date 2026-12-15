<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameMatch;
use App\Models\MatchRoster;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PicPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_login_goes_to_team_schedule(): void
    {
        $this->seed(DatabaseSeeder::class);
        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        User::factory()->member()->create([
            'username' => 'kapten_achilles',
            'password' => 'password',
            'team_id' => $achilles->id,
        ]);

        $this->post(route('login.store'), [
            'username' => 'kapten_achilles',
            'password' => 'password',
        ])->assertRedirect(route('pic.jadwal'));
    }

    public function test_team_user_can_view_schedule_and_own_profile(): void
    {
        [$admin, $pic, $achilles, $odysseus, $game] = $this->seedPicContext();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'location' => 'Lapangan',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $achilles->id,
            'name' => 'Andika Pratama',
            'leadership' => 'captain',
        ]);
        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $odysseus->id,
            'name' => 'Citra Lestari',
        ]);

        $this->actingAs($pic)->get(route('pic.jadwal'))
            ->assertOk()
            ->assertSee('id="sidebar-toggle"', false)
            ->assertSee('Jadwal')
            ->assertSee('Profil tim')
            ->assertSee('Pilih roster')
            ->assertSee('Mini Soccer')
            ->assertSee('Semifinal')
            ->assertSee('Achilles')
            ->assertDontSee('Master games')
            ->assertDontSee('Panel Panitia');

        $this->actingAs($pic)->get(route('pic.profil'))
            ->assertOk()
            ->assertSee('ACHILLES')
            ->assertSee('Andika Pratama')
            ->assertSee('Captain')
            ->assertDontSee('Citra Lestari')
            ->assertSee('Mini Soccer')
            ->assertDontSee('Mukbang');

        $this->actingAs($pic)->get(route('panitia.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('pic.jadwal'))->assertForbidden();
    }

    public function test_roster_syncs_to_all_open_matches_in_cabang_and_preserves_finished(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));
        [$admin, $pic, $achilles, $odysseus, $game] = $this->seedPicContext();

        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $achilles->id,
            'name' => 'Andika Pratama',
        ]);
        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $achilles->id,
            'name' => 'Budi Santoso',
        ]);
        $andika = Participant::query()->where('name', 'Andika Pratama')->firstOrFail();
        $budi = Participant::query()->where('name', 'Budi Santoso')->firstOrFail();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'location' => 'Lapangan',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-21 16:00:00',
            'location' => 'Lapangan',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $first = GameMatch::query()->orderBy('scheduled_at')->orderBy('id')->firstOrFail();
        $second = GameMatch::query()->orderByDesc('scheduled_at')->orderByDesc('id')->firstOrFail();

        $this->actingAs($pic)->get(route('pic.rosters.edit', ['game_id' => $game->id]))
            ->assertOk()
            ->assertSee('Andika Pratama')
            ->assertSee('per cabang')
            ->assertSee('Countdown batas input roster')
            ->assertDontSee('Roster cabang terkunci');

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('match_rosters', [
            'match_id' => $first->id,
            'team_id' => $achilles->id,
            'participant_id' => $andika->id,
        ]);
        $this->assertDatabaseHas('match_rosters', [
            'match_id' => $second->id,
            'team_id' => $achilles->id,
            'participant_id' => $andika->id,
        ]);

        $this->actingAs($admin)->post(route('panitia.scores.finish', $first))->assertRedirect();

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$budi->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('match_rosters', [
            'match_id' => $first->id,
            'team_id' => $achilles->id,
            'participant_id' => $andika->id,
        ]);
        $this->assertDatabaseMissing('match_rosters', [
            'match_id' => $first->id,
            'participant_id' => $budi->id,
        ]);
        $this->assertDatabaseHas('match_rosters', [
            'match_id' => $second->id,
            'team_id' => $achilles->id,
            'participant_id' => $budi->id,
        ]);
        $this->assertDatabaseMissing('match_rosters', [
            'match_id' => $second->id,
            'participant_id' => $andika->id,
        ]);
    }

    public function test_user_roster_locks_day_before_first_cabang_match(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));
        [$admin, $pic, $achilles, $odysseus, $game] = $this->seedPicContext();

        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $achilles->id,
            'name' => 'Andika Pratama',
        ]);
        $andika = Participant::query()->where('name', 'Andika Pratama')->firstOrFail();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'location' => 'Lapangan',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-11-22 16:00:00',
            'location' => 'Lapangan',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($pic)->get(route('pic.rosters.edit', ['game_id' => $game->id]))
            ->assertOk()
            ->assertSee('Countdown batas input roster')
            ->assertSee('23:59:59')
            ->assertDontSee('Roster cabang terkunci');

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();

        Carbon::setTestNow(Carbon::parse('2026-11-20 23:59:59', 'Asia/Jakarta'));

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();

        Carbon::setTestNow(Carbon::parse('2026-11-21 00:00:00', 'Asia/Jakarta'));

        $this->actingAs($pic)->from(route('pic.rosters.edit', ['game_id' => $game->id]))
            ->put(route('pic.rosters.update'), [
                'game_id' => $game->id,
                'participant_ids' => [$andika->id],
            ])
            ->assertSessionHasErrors('participant_ids');

        $this->actingAs($pic)->get(route('pic.rosters.edit', ['game_id' => $game->id]))
            ->assertOk()
            ->assertSee('Roster cabang terkunci')
            ->assertSee('sehari sebelum pertandingan pertama cabang ini pukul 23:59:59')
            ->assertSee('Batas input roster sudah habis');

        $this->actingAs($admin)->put(route('panitia.rosters.update'), [
            'game_id' => $game->id,
            'team_id' => $achilles->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();
    }

    public function test_later_cabang_match_does_not_reopen_pic_roster_after_first_match_deadline(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));
        [$admin, $pic, $achilles, $odysseus, $game] = $this->seedPicContext();

        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $achilles->id,
            'name' => 'Andika Pratama',
        ]);
        $andika = Participant::query()->where('name', 'Andika Pratama')->firstOrFail();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Final',
            'scheduled_at' => '2026-12-11 15:30:00',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();

        Carbon::setTestNow(Carbon::parse('2026-11-21 00:00:00', 'Asia/Jakarta'));

        $this->actingAs($pic)->from(route('pic.rosters.edit', ['game_id' => $game->id]))
            ->put(route('pic.rosters.update'), [
                'game_id' => $game->id,
                'participant_ids' => [$andika->id],
            ])
            ->assertSessionHasErrors('participant_ids');

        $this->actingAs($pic)->get(route('pic.rosters.edit', ['game_id' => $game->id]))
            ->assertOk()
            ->assertSee('Roster cabang terkunci');

        $this->actingAs($admin)->put(route('panitia.rosters.update'), [
            'game_id' => $game->id,
            'team_id' => $achilles->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();
    }

    public function test_participant_cannot_be_rostered_in_two_cabang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));
        [$admin, $pic, $achilles, $odysseus, $game] = $this->seedPicContext();
        $voli = Game::query()->where('slug', 'voli')->firstOrFail();

        $this->actingAs($admin)->post(route('panitia.participants.store'), [
            'team_id' => $achilles->id,
            'name' => 'Andika Pratama',
        ]);
        $andika = Participant::query()->where('name', 'Andika Pratama')->firstOrFail();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $game->id,
            'round_label' => 'Semifinal',
            'scheduled_at' => '2026-11-21 09:00:00',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('panitia.matches.store'), [
            'game_id' => $voli->id,
            'round_label' => 'Grup A',
            'scheduled_at' => '2026-11-23 09:00:00',
            'status' => 'upcoming',
            'team_ids' => [$achilles->id, $odysseus->id],
        ])->assertRedirect();

        $this->actingAs($pic)->put(route('pic.rosters.update'), [
            'game_id' => $game->id,
            'participant_ids' => [$andika->id],
        ])->assertRedirect();

        $this->actingAs($pic)->from(route('pic.rosters.edit', ['game_id' => $voli->id]))
            ->put(route('pic.rosters.update'), [
                'game_id' => $voli->id,
                'participant_ids' => [$andika->id],
            ])
            ->assertSessionHasErrors('participant_ids');

        $this->actingAs($pic)->get(route('pic.rosters.edit', ['game_id' => $voli->id]))
            ->assertOk()
            ->assertSee('Sudah terikat cabang');
    }

    /**
     * @return array{0: User, 1: User, 2: Team, 3: Team, 4: Game}
     */
    private function seedPicContext(): array
    {
        $this->seed(DatabaseSeeder::class);

        $achilles = Team::query()->where('slug', 'achilles')->firstOrFail();
        $odysseus = Team::query()->where('slug', 'odysseus')->firstOrFail();
        $game = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $admin = User::query()->where('username', 'panitia')->firstOrFail();
        $pic = User::factory()->member()->create([
            'username' => 'kapten_achilles',
            'team_id' => $achilles->id,
        ]);

        return [$admin, $pic, $achilles, $odysseus, $game];
    }
}
