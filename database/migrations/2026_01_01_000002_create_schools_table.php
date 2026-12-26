<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('motto')->nullable();
            $table->string('logo_text', 8)->nullable();
            $table->string('region')->nullable();
            $table->timestamps();
        });

        Schema::create('school_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('officer'); // owner | officer | viewer
            $table->timestamps();
            $table->unique(['school_id', 'user_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('school_user');
        Schema::dropIfExists('schools');
    }
};
