<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShortLink extends Model
{
    use HasUuids;

    protected $fillable = [
        'slug',
        'target_url',
        'title',
        'workspace_type',
        'workspace_ref',
        'owner_core_user_id',
        'owner_name',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'expires_at',
        'max_clicks',
        'is_active',
        'clicks_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'clicks_count' => 'integer',
            'max_clicks' => 'integer',
        ];
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(LinkClick::class);
    }

    public function resolvedUrl(): string
    {
        $utm = array_filter([
            'utm_source' => $this->utm_source,
            'utm_medium' => $this->utm_medium,
            'utm_campaign' => $this->utm_campaign,
        ]);

        if ($utm === []) {
            return $this->target_url;
        }

        $sep = str_contains($this->target_url, '?') ? '&' : '?';

        return $this->target_url.$sep.http_build_query($utm);
    }

    public function isExpired(): bool
    {
        return ($this->expires_at !== null && $this->expires_at->isPast())
            || ($this->max_clicks !== null && $this->clicks_count >= $this->max_clicks);
    }
}
