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
        Schema::create('profile_snapshots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('profile_id')
                ->constrained('profiles')
                ->cascadeOnDelete();

            $table->bigInteger('followers_count')->nullable();
            $table->bigInteger('following_count')->nullable();
            $table->bigInteger('posts_count')->nullable();

            $table->text('bio')->nullable();
            $table->string('profile_picture_url')->nullable();

            $table->bigInteger('follower_delta')->default(0);

            $table->timestamp('fetched_at')->useCurrent();

            // Composite index
            $table->index(
                ['profile_id', 'fetched_at'],
                'snapshots_profile_fetched_idx'
            );

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_snapshots');
    }
};