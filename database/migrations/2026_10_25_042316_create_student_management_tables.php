
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. TÀI KHOẢN
        // Bảng đã được tạo trong Migration mặc định
        // Bổ sung cột phân quyền Admin / Student
        Schema::table('tai_khoan', function (Blueprint $table) {
            $table->enum('role', ['admin', 'student'])
                ->default('student');
        });

        // 2. LỚP HỌC
        Schema::create('lop_hoc', function (Blueprint $table) {
            $table->id();
            $table->string('class_code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        // 3. SINH VIÊN
        Schema::create('sinh_vien', function (Blueprint $table) {
            $table->id();

            // Liên kết tài khoản đăng nhập
            $table->foreignId('user_id')
                ->unique()
                ->constrained('tai_khoan')
                ->cascadeOnDelete();

            // Liên kết lớp học
            $table->foreignId('class_id')
                ->constrained('lop_hoc')
                ->restrictOnDelete();

            $table->string('student_code', 30)->unique();
            $table->date('dob')->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamps();
        });

        // 4. MÔN HỌC
        Schema::create('mon_hoc', function (Blueprint $table) {
            $table->id();
            $table->string('subject_code', 30)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('credits');
            $table->timestamps();
        });

        // 5. ĐĂNG KÝ MÔN HỌC
        Schema::create('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('sinh_vien')
                ->cascadeOnDelete();

            $table->foreignId('subject_id')
                ->constrained('mon_hoc')
                ->restrictOnDelete();

            $table->string('semester', 30);
            $table->enum('status', ['pending', 'approved'])
                ->default('pending');

            $table->timestamps();

            // Không đăng ký trùng môn trong một học kỳ
            $table->unique(
                ['student_id', 'subject_id', 'semester'],
                'unique_registration'
            );
        });

        // 6. ĐIỂM DANH
        Schema::create('diem_danh', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('sinh_vien')
                ->cascadeOnDelete();

            $table->foreignId('subject_id')
                ->constrained('mon_hoc')
                ->restrictOnDelete();

            $table->date('date');
            $table->enum('status', [
                'present',
                'absent',
                'late'
            ]);
            $table->timestamps();

            // Không điểm danh trùng môn/ngày/sinh viên
            $table->unique(
                ['student_id', 'subject_id', 'date'],
                'unique_attendance'
            );
        });
    }

    public function down(): void
    {
        // Xóa bảng theo thứ tự quan hệ khóa ngoại
        Schema::dropIfExists('diem_danh');
        Schema::dropIfExists('dang_ky_mon_hoc');
        Schema::dropIfExists('mon_hoc');
        Schema::dropIfExists('sinh_vien');
        Schema::dropIfExists('lop_hoc');

        // Xóa cột phân quyền
        Schema::table('tai_khoan', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
