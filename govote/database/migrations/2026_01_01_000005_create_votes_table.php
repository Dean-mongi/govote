<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Anonymous ballots: no voter_id, no code_id. A random ballot_id groups
        // the selections of one submission and enforces one choice per position.
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('ballot_id', 40);
            $table->dateTime('created_at')->useCurrent();
            $table->unique(['ballot_id', 'position_id']);
            $table->index(['election_id', 'position_id', 'candidate_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('votes');
    }
};
