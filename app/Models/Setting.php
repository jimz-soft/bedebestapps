<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'starts_at',
    'ends_at',
    'venue',
    'logo_path',
    'logo_icon_path',
    'hero_banner_path',
    'hero_kicker',
    'hero_highlight',
    'hero_body',
])]
class Setting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function heroBannerUrl(): ?string
    {
        return Media::url($this->hero_banner_path);
    }

    public function heroBannerIsVideo(): bool
    {
        if ($this->hero_banner_path === null || $this->hero_banner_path === '') {
            return false;
        }

        $extension = strtolower((string) pathinfo($this->hero_banner_path, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'webm'], true);
    }

    public function heroBannerMime(): ?string
    {
        if (! $this->heroBannerIsVideo()) {
            return null;
        }

        return match (strtolower((string) pathinfo((string) $this->hero_banner_path, PATHINFO_EXTENSION))) {
            'webm' => 'video/webm',
            default => 'video/mp4',
        };
    }

    public function logoUrl(): ?string
    {
        return Media::url($this->logo_path);
    }
}
