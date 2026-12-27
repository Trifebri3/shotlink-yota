<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;

class LinkUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'link_users';

    protected $fillable = ['core_user_id', 'yota_id', 'full_name', 'email', 'role'];

    protected $hidden = ['remember_token'];

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'executive_director', 'app_admin'], true);
    }
}
