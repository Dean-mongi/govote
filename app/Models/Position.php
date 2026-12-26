<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    protected $fillable = ['election_id', 'title', 'description', 'sort_order', 'max_choices'];
    public function election() { return $this->belongsTo(Election::class); }
    public function candidates() { return $this->hasMany(Candidate::class)->orderBy('sort_order')->orderBy('id'); }
    public function votes() { return $this->hasMany(Vote::class); }
}
