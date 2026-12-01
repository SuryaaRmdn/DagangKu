<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // role & is_active sengaja tidak mass-assignable: hanya diubah lewat kode yang disengaja.
    protected $fillable = ['name', 'email', 'password', 'photo'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function business(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
