<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Election extends Model
{
    protected $fillable = ['school_id', 'created_by', 'title', 'description', 'status', 'starts_at', 'ends_at', 'results_published', 'public_slug', 'allow_abstain'];
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'results_published' => 'boolean', 'allow_abstain' => 'boolean'];
    }

    public function school() { return $this->belongsTo(School::class); }
    public function positions() { return $this->hasMany(Position::class)->orderBy('sort_order')->orderBy('id'); }
    public function voters() { return $this->hasMany(Voter::class); }
    public function voterCodes() { return $this->hasMany(VoterCode::class); }
    public function votes() { return $this->hasMany(Vote::class); }
    public function backups() { return $this->hasMany(ElectionBackup::class); }

    public function isOpen(): bool { return $this->status === 'open'; }
    public function isClosed(): bool { return $this->status === 'closed'; }
    public function isDraft(): bool { return $this->status === 'draft'; }

    public function effectiveStatus(): string
    {
        if ($this->status === 'open' && $this->ends_at && $this->ends_at->isPast()) return 'closed';
        return $this->status;
    }

    public function turnout(): array
    {
        $eligible = $this->voters()->where('is_eligible', true)->count();
        $used = $this->voterCodes()->where('status', 'used')->count();
        return ['eligible' => $eligible, 'voted' => $used, 'percent' => $eligible > 0 ? round($used / $eligible * 100, 1) : 0.0];
    }
}
