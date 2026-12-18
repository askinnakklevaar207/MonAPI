<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['down', 'slow', 'ssl_expiring', 'schema_drift']);
            $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');
            $table->string('dedup_key');
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();

            $table->index('dedup_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
