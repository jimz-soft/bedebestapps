<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameRuleImage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicGamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_games_page_lists_active_catalog_with_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('games'))
            ->assertOk()
            ->assertSee('GAMES')
            ->assertSee('Mini Soccer')
            ->assertSee('Voli')
            ->assertSee('Mukbang')
            ->assertSee('head-to-head')
            ->assertSee('sistem gugur')
            ->assertSee('Roster:')
            ->assertSee('aktif')
            ->assertSee('tidak aktif')
            ->assertSee('Sistem gugur')
            ->assertSee('Semua grup saling ketemu')
            ->assertSee('Lihat jadwal')
            ->assertSee('Banner Mini Soccer')
            ->assertSee('images/games/mini-soccer.jpg')
            ->assertDontSee('Halaman ini menyusul');
    }

    public function test_public_games_page_keeps_bullet_and_numbered_lists(): void
    {
        $this->seed(DatabaseSeeder::class);
        $game = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $game->update([
            'rules_html' => '<ul><li>Poin satu</li><li>Poin dua</li></ul><ol><li>Langkah satu</li><li>Langkah dua</li></ol>',
        ]);

        $this->get(route('games'))
            ->assertOk()
            ->assertSee('<ul>', false)
            ->assertSee('<ol>', false)
            ->assertSee('Poin satu')
            ->assertSee('Langkah satu')
            ->assertSee('More info')
            ->assertSee('list-style-type: disc', false)
            ->assertSee('list-style-type: decimal', false);
    }

    public function test_public_games_page_keeps_point_tables(): void
    {
        $this->seed(DatabaseSeeder::class);
        $game = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $game->update([
            'rules_html' => '<table><thead><tr><th>Ranking</th><th>Poin</th></tr></thead><tbody><tr><td>Juara 1</td><td>10</td></tr><tr><td>Juara 2</td><td>7</td></tr></tbody></table>',
        ]);

        $this->get(route('games'))
            ->assertOk()
            ->assertSee('<table>', false)
            ->assertSee('<th>', false)
            ->assertSee('Ranking')
            ->assertSee('Juara 1')
            ->assertSee('border-collapse: collapse', false);
    }

    public function test_administrator_can_upload_rule_images_shown_on_public_games_page(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('username', 'panitia')->firstOrFail();
        $game = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $this->actingAs($admin)->put(route('panitia.games.update', $game), [
            'name' => $game->name,
            'format' => $game->format,
            'requires_roster' => '1',
            'roster_min' => 1,
            'roster_max' => 11,
            'uses_period_score' => '1',
            'period_label' => 'Babak',
            'period_count_default' => 2,
            'score_mode' => 'aggregate',
            'is_active' => '1',
            'rule_images' => [
                UploadedFile::fake()->create('aturan-1.jpg', 200, 'image/jpeg'),
                UploadedFile::fake()->create('aturan-2.jpg', 200, 'image/jpeg'),
            ],
        ])->assertRedirect(route('panitia.games.index'));

        $this->assertSame(2, GameRuleImage::query()->where('game_id', $game->id)->count());

        $image = GameRuleImage::query()->where('game_id', $game->id)->firstOrFail();
        Storage::disk('public')->assertExists($image->path);

        $this->get(route('games'))
            ->assertOk()
            ->assertSee('Peraturan Games')
            ->assertSee('storage/'.$image->path, false);

        $this->actingAs($admin)
            ->delete(route('panitia.games.rule-images.destroy', [$game, $image]))
            ->assertRedirect(route('panitia.games.edit', $game));

        $this->assertDatabaseMissing('game_rule_images', ['id' => $image->id]);
    }

    public function test_inactive_games_are_hidden_and_banners_render(): void
    {
        $this->seed(DatabaseSeeder::class);
        $soccer = Game::query()->where('slug', 'mini-soccer')->firstOrFail();
        $voli = Game::query()->where('slug', 'voli')->firstOrFail();

        $soccer->update(['is_active' => false]);
        $voli->update(['banner_path' => 'banners/games/voli.jpg']);

        $this->get(route('games'))
            ->assertOk()
            ->assertDontSeeText('Mini Soccer')
            ->assertSee('Voli')
            ->assertSee('storage/banners/games/voli.jpg')
            ->assertSee('id="voli"', false);
    }

    public function test_administrator_can_upload_video_banner_shown_on_public_games_page(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('username', 'panitia')->firstOrFail();
        $game = Game::query()->where('slug', 'mini-soccer')->firstOrFail();

        $this->actingAs($admin)->put(route('panitia.games.update', $game), [
            'name' => $game->name,
            'format' => $game->format,
            'requires_roster' => '1',
            'roster_min' => 1,
            'roster_max' => 11,
            'uses_period_score' => '1',
            'period_label' => 'Babak',
            'period_count_default' => 2,
            'score_mode' => 'aggregate',
            'is_active' => '1',
            'banner' => UploadedFile::fake()->create('banner-soccer.mp4', 800, 'video/mp4'),
        ])->assertRedirect(route('panitia.games.index'));

        $game->refresh();
        $this->assertTrue($game->bannerIsVideo());
        $this->assertNotNull($game->banner_path);
        Storage::disk('public')->assertExists($game->banner_path);

        $this->get(route('games'))
            ->assertOk()
            ->assertSee('<video', false)
            ->assertSee('autoplay', false)
            ->assertSee('storage/'.$game->banner_path, false)
            ->assertSee('video/mp4', false);
    }
}
