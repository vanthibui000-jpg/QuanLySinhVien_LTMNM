<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mon_hoc', function (Blueprint $table) {
            $table->unsignedSmallInteger('theory_hours')->default(30)->after('credits');
            $table->unsignedSmallInteger('practice_hours')->default(0)->after('theory_hours');
            $table->unsignedTinyInteger('periods_per_session')->default(3)->after('practice_hours');
            $table->unsignedTinyInteger('periods_per_week')->default(3)->after('periods_per_session');
            $table->unsignedTinyInteger('day_of_week')->default(2)->after('periods_per_week'); // 2 = Thứ 2 .. 7 = Thứ 7
            $table->unsignedTinyInteger('start_period')->default(1)->after('day_of_week');     // Tiết 1 .. 16
            $table->unsignedTinyInteger('end_period')->default(3)->after('start_period');      // Tiết 1 .. 16
            $table->text('lecturers')->nullable()->after('end_period');                        // Danh sách giảng viên dạy môn học
        });

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->string('lecturer_name')->nullable()->after('semester');
        });
    }

    public function down(): void
    {
        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->dropColumn('lecturer_name');
        });

        Schema::table('mon_hoc', function (Blueprint $table) {
            $table->dropColumn([
                'theory_hours',
                'practice_hours',
                'periods_per_session',
                'periods_per_week',
                'day_of_week',
                'start_period',
                'end_period',
                'lecturers',
            ]);
        });
    }
};
