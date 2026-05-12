<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Migration for creating tasks table
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        // Ensure the Postgres enum type exists for priority
        try {
            DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'task_priority') THEN CREATE TYPE task_priority AS ENUM ('low','medium','high'); END IF; END$$;");
        } catch (\Throwable $e) {
            // ignore - if not Postgres or already exists
        }

        Schema::create('tasks', function (Blueprint $table) {
            // Use UUID primary key for tasks (application will set UUID values)
            $table->uuid('id')->primary();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_completed')->default(false);
            // Use DB enum type 'task_priority' where available; Laravel will map enum accordingly
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            // Índices simples
            $table->index('user_id');
            $table->index('is_completed');
            $table->index('priority');
            
            // Índices compuestos para optimizar consultas filtradas y paginadas
            $table->index(['user_id', 'is_completed']);
            $table->index(['user_id', 'priority']);
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'is_completed', 'created_at']);
            $table->index(['user_id', 'priority', 'created_at']);
            
            // Ensure uniqueness per user for a given title so we can safely upsert
            $table->unique(['user_id', 'title']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
