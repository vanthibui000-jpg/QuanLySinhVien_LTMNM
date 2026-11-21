<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 7. ĐIỂM HỌC TẬP
        Schema::create('diem', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('sinh_vien')
                ->cascadeOnDelete();

            $table->foreignId('subject_id')
                ->constrained('mon_hoc')
                ->restrictOnDelete();

            $table->string('semester', 30);

            // Thang điểm 10, cho phép để trống khi chưa nhập
            $table->decimal('attendance_score', 4, 2)->nullable(); // Chuyên cần (10%)
            $table->decimal('midterm_score', 4, 2)->nullable();    // Giữa kỳ (30%)
            $table->decimal('final_score', 4, 2)->nullable();      // Cuối kỳ (60%)
            $table->decimal('total_score', 4, 2)->nullable();      // Tổng kết (tự tính)

            $table->timestamps();

            // Mỗi sinh viên chỉ có một bản ghi điểm cho một môn trong một học kỳ
            $table->unique(
                ['student_id', 'subject_id', 'semester'],
                'unique_grade'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diem');
    }
};
