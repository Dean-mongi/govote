<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    protected $fillable = ['owner_id', 'name', 'slug', 'motto', 'logo_text', 'region'];

    public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
    public function members() { return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps(); }
    public function elections() { return $this->hasMany(Election::class); }
    public function auditLogs() { return $this->hasMany(AuditLog::class); }

    public function roleFor(User $user): ?string
    {
        if ($user->isAdmin()) return 'admin';
        if ($this->owner_id === $user->id) return 'owner';
        $pivot = $this->members()->where('user_id', $user->id)->first();
        return $pivot?->pivot?->role;
    }

    public function canManage(User $user): bool
    {
        return in_array($this->roleFor($user), ['owner', 'admin', 'officer'], true);
    }

    public function initials(): string
    {
        if ($this->logo_text) return strtoupper($this->logo_text);
        $parts = preg_split('/\s+/', trim($this->name));
        $out = '';
        foreach (array_slice($parts, 0, 2) as $p) $out .= mb_strtoupper(mb_substr($p, 0, 1));
        return $out ?: 'GV';
    }
}
