<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoterCode extends Model
{
    protected $fillable = ['voter_id', 'election_id', 'code_hash', 'code_salt', 'code_hint', 'status', 'used_at', 'revoked_at'];
    protected function casts(): array { return ['used_at' => 'datetime', 'revoked_at' => 'datetime']; }
    public function voter() { return $this->belongsTo(Voter::class); }
    public function election() { return $this->belongsTo(Election::class); }
}
