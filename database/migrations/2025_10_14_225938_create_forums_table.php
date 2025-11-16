<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('forums', function (Blueprint $table) {
            $table->id();
            
            $table->string('title');
            $table->text('description')->nullable(false);

            $table->timestamp('start_at')->useCurrent();
            $table->enum('status', ['aberto', 'fechado'])->default('aberto');

            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->unsignedInteger('comments_count')->default(0);
            $table->integer('votes_count')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forums');
    }
};