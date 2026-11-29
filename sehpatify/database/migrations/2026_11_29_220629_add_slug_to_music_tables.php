<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['tracks', 'artists', 'albums', 'playlists', 'genres'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'slug')) {
                    $table->string('slug')->nullable()->unique();
                }
            });
        }
    }

    public function down(): void
    {
        $tables = ['tracks', 'artists', 'albums', 'playlists', 'genres'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'slug')) {
                    $table->dropUnique([$tableName . '_slug_unique']);
                    $table->dropColumn('slug');
                }
            });
        }
    }
};