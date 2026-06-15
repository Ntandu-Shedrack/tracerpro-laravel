<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Determine if the migration should be run within a transaction.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index('current_organization_id');
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->index('organization_id');
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->index('organization_id');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->index('organization_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index('project_id');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->index('project_id');
            $table->index('category_id');
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->index('user_id');
            $table->index(['project_id', 'created_at']);
        });

        Schema::table('join_requests', function (Blueprint $table) {
            $table->index('organization_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('join_requests', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['project_id', 'created_at']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropIndex(['category_id']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->dropIndex(['organization_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['current_organization_id']);
        });
    }
};
