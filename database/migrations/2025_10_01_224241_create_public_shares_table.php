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
        Schema::create('public_shares', function (Blueprint $table) {
            $table->id();

            // Short token untuk URL (8-10 karakter, seperti Google Drive)
            $table->string('short_token', 12)->unique()->index();

            // Long token untuk keamanan tambahan (optional)
            $table->string('secure_token', 64)->unique()->nullable();

            // Document reference
            $table->unsignedBigInteger('document_id');

            // User yang membagikan
            $table->unsignedBigInteger('shared_by_user_id')->nullable();

            // Expiration (optional, bisa null untuk permanent)
            $table->timestamp('expires_at')->nullable();

            // Access tracking
            $table->integer('access_count')->default(0);
            $table->integer('max_access_count')->nullable(); // Batasi jumlah akses
            $table->timestamp('last_accessed_at')->nullable();

            // Security features
            $table->string('password_hash')->nullable(); // Optional password protection
            $table->boolean('is_active')->default(true);
            $table->boolean('require_verification')->default(false); // Email verification

            // Analytics
            $table->json('access_logs')->nullable(); // Track IP, user agent, dll

            $table->timestamps();
            $table->softDeletes(); // Soft delete untuk history

            // Foreign keys
            $table->foreign('document_id')
                  ->references('id')
                  ->on('documents')
                  ->onDelete('cascade');

            $table->foreign('shared_by_user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');

            // Indexes untuk performa
            $table->index(['short_token', 'is_active']);
            $table->index('document_id');
            $table->index('created_at');
        });

        // Create index untuk searching
        Schema::table('public_shares', function (Blueprint $table) {
            $table->index(['is_active', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('public_shares');
    }
};