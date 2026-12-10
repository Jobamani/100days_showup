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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');                       // snapshot: survives account deletion
            $table->string('action', 40);
            // plain columns, deliberately no foreign keys: the log must outlive reports, content and users
            $table->unsignedBigInteger('report_id')->nullable();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();       // no updated_at: rows never change

            $table->index(['action', 'created_at']);             // filtered list
            $table->index('created_at');                         // unfiltered list
            $table->index('target_user_id');                     // "what happened to this user?"
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
