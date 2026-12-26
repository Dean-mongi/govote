<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('student_name');
            $table->string('class_name')->nullable();
            $table->string('admission_no')->nullable();
            $table->boolean('is_eligible')->default(true);
            $table->timestamps();
            $table->index(['election_id', 'admission_no']);
        });

        Schema::create('voter_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash', 64);
            $table->string('code_salt', 32);
            $table->string('code_hint', 4);
            $table->string('status', 16)->default('active'); // active | used | revoked
            $table->dateTime('used_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['election_id', 'status']);
            $table->index('code_hash');
        });
    }
    public function down(): void {
        Schema::dropIfExists('voter_codes');
        Schema::dropIfExists('voters');
    }
};
