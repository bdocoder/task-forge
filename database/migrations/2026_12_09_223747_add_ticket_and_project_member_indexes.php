<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->index('project_id');
            $table->index('assignee_id');
            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'type']);
            $table->index(['project_id', 'assignee_id', 'status']);
            $table->index(['project_id', 'status', 'resolved_at']);
        });

        Schema::table('project_members', function (Blueprint $table) {
            $table->index(['project_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_members', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'user_id']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropIndex(['assignee_id']);
            $table->dropIndex(['project_id', 'status']);
            $table->dropIndex(['project_id', 'type']);
            $table->dropIndex(['project_id', 'assignee_id', 'status']);
            $table->dropIndex(['project_id', 'status', 'resolved_at']);
        });
    }
};
