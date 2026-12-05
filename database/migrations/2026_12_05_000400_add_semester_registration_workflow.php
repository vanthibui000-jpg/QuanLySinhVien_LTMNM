<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hoc_ky', function (Blueprint $table) {
            $table->boolean('registration_by_section')->default(false);
        });

        Schema::create('dot_dang_ky', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('hoc_ky')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->unsignedSmallInteger('enrollment_year')->nullable();
            $table->index(['semester_id', 'opens_at']);
        });

        Schema::create('dieu_kien_dang_ky_sinh_vien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('hoc_ky')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('sinh_vien')->cascadeOnDelete();
            $table->string('hold_reason', 500)->nullable();
            $table->unsignedSmallInteger('minimum_credits')->nullable();
            $table->unsignedSmallInteger('maximum_credits')->nullable();
            $table->boolean('fees_paid')->default(false);
            $table->timestamps();
            $table->unique(['semester_id', 'student_id'], 'unique_student_term_condition');
        });

        Schema::create('hoc_phan_tien_quyet', function (Blueprint $table) {
            $table->foreignId('subject_id')->constrained('mon_hoc')->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('mon_hoc')->restrictOnDelete();
            $table->primary(['subject_id', 'prerequisite_id']);
        });

        Schema::create('yeu_cau_dang_ky_hoc_phan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('hoc_ky')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('sinh_vien')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('mon_hoc')->restrictOnDelete();
            $table->string('reason', 24);
            $table->text('note')->nullable();
            $table->text('response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('tai_khoan')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'student_id', 'subject_id'], 'unique_student_term_request');
        });

        Schema::table('lop_hoc_phan', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
        });

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('end_reason', 24)->nullable();
            $table->unsignedTinyInteger('active_key')->nullable()->default(1);
            $table->unique(['student_id', 'subject_id', 'semester', 'active_key'], 'unique_active_registration');
        });

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->dropUnique('unique_registration');
        });
    }

    public function down(): void
    {
        if (DB::table('dang_ky_mon_hoc')->whereNotNull('deleted_at')->exists()) {
            throw new RuntimeException('Cần lưu trữ lịch sử hủy và rút học phần trước khi hoàn tác.');
        }

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->unique(['student_id', 'subject_id', 'semester'], 'unique_registration');
        });

        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->dropUnique('unique_active_registration');
            $table->dropColumn(['active_key', 'end_reason', 'deleted_at']);
        });

        Schema::table('lop_hoc_phan', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'cancellation_reason']);
        });

        Schema::dropIfExists('yeu_cau_dang_ky_hoc_phan');
        Schema::dropIfExists('hoc_phan_tien_quyet');
        Schema::dropIfExists('dieu_kien_dang_ky_sinh_vien');
        Schema::dropIfExists('dot_dang_ky');

        Schema::table('hoc_ky', function (Blueprint $table) {
            $table->dropColumn('registration_by_section');
        });
    }
};
