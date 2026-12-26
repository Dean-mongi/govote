<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voter extends Model
{
    protected $fillable = ['election_id', 'student_name', 'class_name', 'admission_no', 'is_eligible'];
    protected function casts(): array { return ['is_eligible' => 'boolean']; }
    public function election() { return $this->belongsTo(Election::class); }
    public function codes() { return $this->hasMany(VoterCode::class); }
    public function activeCode() { return $this->hasOne(VoterCode::class)->where('status', 'active')->latestOfMany(); }
}
