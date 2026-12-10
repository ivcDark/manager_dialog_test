<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dialog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('analysis_rules')->nullOnDelete();
            // Снимок slug/названия правила, чтобы событие оставалось читаемым,
            // даже если правило переименуют или удалят.
            $table->string('rule_slug', 50);
            $table->string('rule_name');
            $table->string('severity', 10);
            $table->string('title');
            $table->text('description');
            $table->unsignedBigInteger('reference_message_id')->nullable();
            $table->jsonb('related_message_ids')->default('[]');
            $table->jsonb('payload')->default('{}');
            $table->timestamps();

            $table->index(['dialog_id', 'severity']);
            $table->index('rule_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_events');
    }
};
