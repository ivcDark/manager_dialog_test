<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dialogs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('manager_id')->constrained('users')->cascadeOnDelete();
            $table->string('client_name');
            $table->string('client_phone')->nullable();
            $table->string('result', 20);
            $table->timestamp('started_at');
            $table->timestamps();

            $table->index('result');
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dialogs');
    }
};
