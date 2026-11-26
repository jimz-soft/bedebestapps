<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameRuleImage;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        return view('panitia.games.index', [
            'games' => Game::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('panitia.games.form', [
            'game' => new Game([
                'format' => 'head_to_head',
                'requires_roster' => true,
                'roster_min' => 1,
                'roster_max' => 11,
                'uses_period_score' => true,
                'period_label' => 'Babak',
                'period_count_default' => 2,
                'score_mode' => 'aggregate',
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['banner'], $data['rule_images']);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data = $this->normalizeFlags($request, $data);

        if ($request->hasFile('banner')) {
            $data['banner_path'] = Media::store($request->file('banner'), 'banners/games');
        }

        $game = Game::query()->create($data);
        $this->storeRuleImages($request, $game);

        return redirect()->route('panitia.games.index')->with('status', 'Master game sudah disimpan.');
    }

    public function edit(Game $game): View
    {
        $game->load(['ruleImages' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        return view('panitia.games.form', ['game' => $game]);
    }

    public function update(Request $request, Game $game): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['banner'], $data['rule_images']);
        $data = $this->normalizeFlags($request, $data);

        if ($request->hasFile('banner')) {
            $data['banner_path'] = Media::store($request->file('banner'), 'banners/games', $game->banner_path);
        }

        $game->update($data);
        $this->storeRuleImages($request, $game);

        return redirect()->route('panitia.games.index')->with('status', 'Master game sudah diubah.');
    }

    public function destroy(Game $game): RedirectResponse
    {
        $game->load('ruleImages');

        foreach ($game->ruleImages as $image) {
            Media::delete($image->path);
        }

        $game->delete();

        return redirect()->route('panitia.games.index')->with('status', 'Game sudah dihapus.');
    }

    public function destroyRuleImage(Game $game, GameRuleImage $image): RedirectResponse
    {
        abort_unless((int) $image->game_id === (int) $game->id, 404);

        Media::delete($image->path);
        $image->delete();

        return redirect()
            ->route('panitia.games.edit', $game)
            ->with('status', 'Gambar peraturan sudah dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $requiresRoster = $request->boolean('requires_roster');

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'format' => ['required', Rule::in(['head_to_head', 'round_robin', 'heat'])],
            'requires_roster' => ['nullable', 'boolean'],
            'roster_min' => [$requiresRoster ? 'required' : 'nullable', 'integer', 'min:0', 'max:50'],
            'roster_max' => [$requiresRoster ? 'required' : 'nullable', 'integer', 'min:1', 'max:50', 'gte:roster_min'],
            'uses_period_score' => ['nullable', 'boolean'],
            'period_label' => ['nullable', 'string', 'max:30'],
            'period_count_default' => ['nullable', 'integer', 'min:1', 'max:9'],
            'score_mode' => ['nullable', Rule::in(['aggregate', 'sets'])],
            'heat_size' => ['nullable', 'integer', 'min:2', 'max:16'],
            'rules_html' => ['nullable', 'string'],
            'banner' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:10240'],
            'rule_images' => ['nullable', 'array', 'max:8'],
            'rule_images.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeFlags(Request $request, array $data): array
    {
        $data['requires_roster'] = $request->boolean('requires_roster');
        $data['uses_period_score'] = $request->boolean('uses_period_score');
        $data['is_active'] = $request->boolean('is_active');

        if (! $data['requires_roster']) {
            $data['roster_min'] = null;
            $data['roster_max'] = null;
        }

        return $data;
    }

    private function storeRuleImages(Request $request, Game $game): void
    {
        if (! $request->hasFile('rule_images')) {
            return;
        }

        $nextOrder = (int) $game->ruleImages()->max('sort_order');

        /** @var list<UploadedFile> $files */
        $files = $request->file('rule_images', []);

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $nextOrder++;

            GameRuleImage::query()->create([
                'game_id' => $game->id,
                'path' => Media::store($file, 'banners/games/rules'),
                'sort_order' => $nextOrder,
            ]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'game';
        $slug = $base;
        $i = 1;

        while (Game::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
