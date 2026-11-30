<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'university_id', 'role', 'phone'];

    protected $attributes = ['role' => 'student', 'enabled' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'enabled' => 'boolean', 'university_id' => 'integer'];
    }

    public function tenant(): Tenant
    {
        abort_unless($this->university_id, 403);

        return new Tenant($this->university_id);
    }

    public function canTrack(): bool
    {
        return $this->enabled && $this->university_id && $this->tenant()->operational()
            && ($this->role === 'admin' || ($this->role === 'student'
                && $this->tenant()->validPasses($this->id)->exists()));
    }
}
