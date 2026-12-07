<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_history', function (Blueprint $table) {
            $table->id();
            // The user model's table and key: models on two tables keep separate rows, a subclass shares them.
            $table->string('user_type');
            // With UUID or ULID user keys, make this uuid('user_id') or ulid('user_id').
            $table->unsignedBigInteger('user_id');
            $table->string('hash');
            $table->timestamp('created_at');

            $table->index(['user_type', 'user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_history');
    }
};
