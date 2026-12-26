<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function schools() { return $this->belongsToMany(School::class)->withPivot('role')->withTimestamps(); }
    public function ownedSchools() { return $this->hasMany(School::class, 'owner_id'); }
    public function isAdmin(): bool { return $this->role === 'admin'; }
}
