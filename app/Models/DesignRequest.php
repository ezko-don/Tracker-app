<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class DesignRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'deliverable_type',
        'size_format',
        'style_guide_path',
        'color_palette_json',
        'copy_text',
        'stock_license_needed',
        'deadline',
        'priority_override',
    ];

    protected $casts = [
        'color_palette_json' => 'array',
        'stock_license_needed' => 'boolean',
        'deadline' => 'date',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function getColorPaletteAttribute(): array
    {
        return $this->color_palette_json ?? [];
    }

    public function isRush(): bool
    {
        return $this->priority_override === 'RUSH';
    }

    public function getSlaHours(): int
    {
        return $this->isRush() ? 1 : 4;
    }

    public function isRushDeadline(): bool
    {
        return $this->deadline->diffInBusinessDays(now()) <= 1;
    }

    public function getDeliverableTypeFormatted(): string
    {
        return str_replace('_', ' ', ucwords(strtolower($this->deliverable_type), '_'));
    }

    public function hasStyleGuide(): bool
    {
        return !empty($this->style_guide_path);
    }

    public function hasColorPalette(): bool
    {
        return !empty($this->getColorPaletteAttribute());
    }

    public function requiresStockLicense(): bool
    {
        return $this->stock_license_needed;
    }
}
