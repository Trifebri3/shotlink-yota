<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LinkClick extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['short_link_id', 'ip_hash', 'device_type', 'referer', 'clicked_at'];

    protected function casts(): array
    {
        return ['clicked_at' => 'datetime'];
    }
}
