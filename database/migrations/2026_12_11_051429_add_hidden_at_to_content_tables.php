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
        foreach (['questions', 'answers', 'comments'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->timestamp('hidden_at')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['questions', 'answers', 'comments'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('hidden_at'));
        }
    }
};
