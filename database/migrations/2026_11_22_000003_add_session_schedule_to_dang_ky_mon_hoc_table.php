<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->unsignedTinyInteger('day_of_week')->nullable()->after('lecturer_name');
            $table->unsignedTinyInteger('start_period')->nullable()->after('day_of_week');
            $table->unsignedTinyInteger('end_period')->nullable()->after('start_period');
        });
    }

    public function down(): void
    {
        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->dropColumn(['day_of_week', 'start_period', 'end_period']);
        });
    }
};
