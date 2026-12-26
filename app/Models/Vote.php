<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    public $timestamps = false;
    protected $fillable = ['election_id', 'position_id', 'candidate_id', 'ballot_id', 'created_at'];
    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function election() { return $this->belongsTo(Election::class); }
    public function position() { return $this->belongsTo(Position::class); }
    public function candidate() { return $this->belongsTo(Candidate::class); }
}
