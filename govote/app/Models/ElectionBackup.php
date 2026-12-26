<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectionBackup extends Model
{
    public $timestamps = false;
    protected $fillable = ['election_id', 'created_by', 'label', 'payload', 'size_bytes', 'created_at'];
    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function election() { return $this->belongsTo(Election::class); }
}
