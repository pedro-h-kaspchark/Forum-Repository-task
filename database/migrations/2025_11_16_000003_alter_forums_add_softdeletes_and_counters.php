<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forums', function (Blueprint $table) {
            if (!Schema::hasColumn('forums', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('title');
            }
            if (!Schema::hasColumn('forums', 'comments_count')) {
                $table->unsignedInteger('comments_count')->default(0)->after('user_id');
            }
            if (!Schema::hasColumn('forums', 'last_activity_at')) {
                $table->timestamp('last_activity_at')->nullable()->after('comments_count');
            }
            if (!Schema::hasColumn('forums', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        Schema::table('forums', function (Blueprint $table) {
            if (Schema::hasColumn('forums', 'slug')) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            }
            if (Schema::hasColumn('forums', 'comments_count')) {
                $table->dropColumn('comments_count');
            }
            if (Schema::hasColumn('forums', 'last_activity_at')) {
                $table->dropColumn('last_activity_at');
            }
            if (Schema::hasColumn('forums', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
