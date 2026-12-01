<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('khoa', 'last_student_sequence')) {
            return;
        }

        Schema::table('khoa', function (Blueprint $table) {
            $table->unsignedSmallInteger('last_student_sequence')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('khoa', function (Blueprint $table) {
            $table->dropColumn('last_student_sequence');
        });
    }
};
