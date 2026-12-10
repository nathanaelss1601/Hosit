<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Users', function (Blueprint $table) {
            $table->string('Email', 255)->nullable()->unique()->after('Name');
            $table->string('Password', 255)->nullable()->after('Email');
        });
    }

    public function down(): void
    {
        Schema::table('Users', function (Blueprint $table) {
            $table->dropUnique(['Email']);
            $table->dropColumn(['Email', 'Password']);
        });
    }
};
