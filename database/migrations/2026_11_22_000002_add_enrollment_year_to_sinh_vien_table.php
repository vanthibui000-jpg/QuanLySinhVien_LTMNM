<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sinh_vien', function (Blueprint $table) {
            $table->unsignedSmallInteger('enrollment_year')
                ->default(2026)
                ->after('student_code');
        });
    }

    public function down(): void
    {
        Schema::table('sinh_vien', function (Blueprint $table) {
            $table->dropColumn('enrollment_year');
        });
    }
};
