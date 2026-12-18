<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schema_drifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('old_snapshot_id')->constrained('schema_snapshots')->cascadeOnDelete();
            $table->foreignId('new_snapshot_id')->constrained('schema_snapshots')->cascadeOnDelete();
            $table->json('diff_json');
            $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');
            $table->timestamp('detected_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_drifts');
    }
};
