<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('content');
            $table->timestamp('archived_at')->nullable()->after('is_pinned');
            $table->softDeletes()->after('updated_at');

            $table->index(['deleted_at', 'archived_at', 'is_pinned', 'updated_at'], 'notes_listing_idx');
            $table->index('title', 'notes_title_idx');
            $table->index('updated_at', 'notes_updated_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex('notes_listing_idx');
            $table->dropIndex('notes_title_idx');
            $table->dropIndex('notes_updated_at_idx');
            $table->dropSoftDeletes();
            $table->dropColumn(['is_pinned', 'archived_at']);
        });
    }
};
