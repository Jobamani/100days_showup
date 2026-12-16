
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('image_disk')->default('public');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_disk')->default('public');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('image_disk');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_disk');
        });
    }
};
