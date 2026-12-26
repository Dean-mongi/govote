<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    protected $fillable = ['position_id', 'name', 'class_name', 'registration_no', 'photo_path', 'slogan', 'manifesto', 'sort_order'];
    public function position() { return $this->belongsTo(Position::class); }
    public function votes() { return $this->hasMany(Vote::class); }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $out = '';
        foreach (array_slice($parts, 0, 2) as $p) $out .= mb_strtoupper(mb_substr($p, 0, 1));
        return $out ?: '?';
    }
    public function photoUrl(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }
}
