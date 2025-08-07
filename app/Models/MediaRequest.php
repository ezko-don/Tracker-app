<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MediaRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'campaign_name',
        'assets_json',
        'platforms_json',
        'dimensions',
        'aspect_ratio',
        'duration',
        'guidelines_url',
        'deadline',
        'budget',
    ];

    protected $casts = [
        'assets_json' => 'array',
        'platforms_json' => 'array',
        'deadline' => 'date',
        'budget' => 'decimal:2',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function getAssetsAttribute(): array
    {
        return $this->assets_json ?? [];
    }

    public function getPlatformsAttribute(): array
    {
        return $this->platforms_json ?? [];
    }

    public function hasAsset(string $asset): bool
    {
        return in_array($asset, $this->getAssetsAttribute());
    }

    public function hasPlatform(string $platform): bool
    {
        return in_array($platform, $this->getPlatformsAttribute());
    }

    public function isRushDeadline(): bool
    {
        return $this->deadline->diffInBusinessDays(now()) <= 1;
    }

    public function getDurationFormatted(): ?string
    {
        if (!$this->duration) {
            return null;
        }

        $minutes = floor($this->duration / 60);
        $seconds = $this->duration % 60;

        if ($minutes > 0) {
            return sprintf('%d:%02d', $minutes, $seconds);
        }

        return $seconds . 's';
    }
}
