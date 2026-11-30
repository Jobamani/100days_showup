<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return; // sqlite has no FULLTEXT; the scope falls back to LIKE
        }

        Schema::table('questions', fn (Blueprint $table) => $table->fullText(['title', 'body']));
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('questions', fn (Blueprint $table) => $table->dropFullText(['title', 'body']));
    }
};