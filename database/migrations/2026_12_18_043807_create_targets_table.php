<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['api', 'ssl', 'uptime']);
            $table->string('url');
            $table->string('method')->default('GET');
            $table->json('headers')->nullable();
            $table->json('body')->nullable();
            $table->json('expected_schema')->nullable();
            $table->integer('interval_seconds')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
