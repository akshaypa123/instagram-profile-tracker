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
        Schema::create('webhook_nonces', function (Blueprint $table) {

            $table->id();

            $table->string('nonce', 255)->unique();

            $table->string('provider', 50);

            $table->timestamp('received_at')->useCurrent();

            $table->timestamps();

            $table->index(
                ['provider', 'received_at'],
                'webhook_nonces_provider_received_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_nonces');
    }
};