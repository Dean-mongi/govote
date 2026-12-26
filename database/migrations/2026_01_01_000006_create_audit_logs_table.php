<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('election_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80);
            $table->string('detail', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->index(['school_id', 'created_at']);
        });

        Schema::create('election_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('label')->nullable();
            $table->longText('payload');
            $table->unsignedInteger('size_bytes')->default(0);
            $table->dateTime('created_at')->useCurrent();
        });
    }
    public function down(): void {
        Schema::dropIfExists('election_backups');
        Schema::dropIfExists('audit_logs');
    }
};
