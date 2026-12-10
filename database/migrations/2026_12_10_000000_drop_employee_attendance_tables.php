<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('attendance_logs');
        Schema::dropIfExists('employees');
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Legacy employee and attendance tables are outside the restaurant ERD.
        // They are intentionally not recreated.
    }
};
