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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();

            $table->string('username', 100);
            $table->string('platform', 20)->default('instagram');
            $table->string('status', 20)->default('pending');

            $table->text('error_message')->nullable();

            $table->bigInteger('followers_count')->nullable();
            $table->bigInteger('following_count')->nullable();
            $table->bigInteger('posts_count')->nullable();

            $table->text('bio')->nullable();
            $table->string('profile_picture_url')->nullable();
            $table->string('full_name')->nullable();

            $table->timestamp('last_refreshed_at')->nullable();

            // Unique username + platform
            $table->unique(
                ['username', 'platform'],
                'profiles_username_platform_unique'
            );

            // Composite index
            $table->index(
                ['status', 'last_refreshed_at'],
                'profiles_status_refreshed_idx'
            );

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};