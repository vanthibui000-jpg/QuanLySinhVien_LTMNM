<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tai_khoan', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->change();
        });

        Schema::create('giang_vien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('tai_khoan')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('khoa')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->timestamps();
        });

        Schema::create('lop_hoc_phan', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30);
            $table->foreignId('subject_id')->constrained('mon_hoc')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('hoc_ky')->restrictOnDelete();
            $table->foreignId('lecturer_id')->constrained('giang_vien')->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->unsignedTinyInteger('start_period');
            $table->unsignedTinyInteger('end_period');
            $table->unsignedSmallInteger('capacity');
            $table->boolean('registration_open')->default(true);
            $table->string('grade_status', 20)->default('draft');
            $table->text('return_reason')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'code']);
            $table->index(['lecturer_id', 'semester_id', 'day_of_week']);
        });

        Schema::create('buoi_hoc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained('lop_hoc_phan')->restrictOnDelete();
            $table->date('date');
            $table->timestamps();
            $table->unique(['course_section_id', 'date']);
        });

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->foreignId('course_section_id')->nullable()->constrained('lop_hoc_phan')->restrictOnDelete();
        });

        Schema::table('diem_danh', function (Blueprint $table) {
            $table->foreignId('course_session_id')->nullable()->constrained('buoi_hoc')->restrictOnDelete();
            $table->foreignId('course_registration_id')->nullable()->constrained('dang_ky_mon_hoc')->restrictOnDelete();
            $table->unique(['course_session_id', 'course_registration_id'], 'unique_section_attendance');
        });

        Schema::table('diem', function (Blueprint $table) {
            $table->foreignId('course_section_id')->nullable()->constrained('lop_hoc_phan')->restrictOnDelete();
            $table->foreignId('course_registration_id')->nullable()->unique()->constrained('dang_ky_mon_hoc')->restrictOnDelete();
        });

        Schema::table('thong_bao', function (Blueprint $table) {
            $table->foreignId('course_section_id')->nullable()->constrained('lop_hoc_phan')->restrictOnDelete();
        });

        Schema::create('nhat_ky_lop_hoc_phan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained('lop_hoc_phan')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('tai_khoan')->restrictOnDelete();
            $table->string('action', 32);
            $table->text('reason')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('lop_hoc_phan')->exists() || DB::table('giang_vien')->exists()) {
            throw new RuntimeException('Cần lưu trữ dữ liệu giảng viên và lớp học phần trước khi hoàn tác.');
        }

        Schema::dropIfExists('nhat_ky_lop_hoc_phan');

        Schema::table('thong_bao', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_section_id');
        });

        Schema::table('diem', function (Blueprint $table) {
            $table->dropUnique(['course_registration_id']);
            $table->dropConstrainedForeignId('course_registration_id');
            $table->dropConstrainedForeignId('course_section_id');
        });

        Schema::table('diem_danh', function (Blueprint $table) {
            $table->dropUnique('unique_section_attendance');
            $table->dropConstrainedForeignId('course_registration_id');
            $table->dropConstrainedForeignId('course_session_id');
        });

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_section_id');
        });

        Schema::dropIfExists('buoi_hoc');
        Schema::dropIfExists('lop_hoc_phan');
        Schema::dropIfExists('giang_vien');

        Schema::table('tai_khoan', function (Blueprint $table) {
            $table->enum('role', ['admin', 'student'])->default('student')->change();
        });
    }
};
