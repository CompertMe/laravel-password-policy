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
            // With UUID or ULID user keys, use foreignUuid() or foreignUlid().
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('hash');
            $table->timestamp('created_at');

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_history');
    }
};
