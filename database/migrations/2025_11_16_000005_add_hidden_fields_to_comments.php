<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->boolean('hidden')->default(false);
            $table->foreignId('hidden_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('hidden_reason')->nullable();
            $table->timestamp('hidden_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn(['hidden', 'hidden_by', 'hidden_reason', 'hidden_at']);
        });
    }
};
