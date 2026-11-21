<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 8. HỌC KỲ
        Schema::create('hoc_ky', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();          // VD: HK1-2026
            $table->string('name');                         // VD: Học kỳ 1 năm học 2026-2027
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_registration_open')->default(false); // Mở / khóa đăng ký môn
            $table->timestamps();
        });

        // Chuyển các học kỳ đã có trong dữ liệu cũ sang bảng hoc_ky
        $existing = DB::table('dang_ky_mon_hoc')->distinct()->pluck('semester')
            ->merge(DB::table('diem')->distinct()->pluck('semester'))
            ->unique();

        foreach ($existing as $code) {
            DB::table('hoc_ky')->insert([
                'code' => $code,
                'name' => 'Học kỳ ' . $code,
                'is_registration_open' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Ràng buộc khóa ngoại: học kỳ trong đăng ký môn và bảng điểm phải tồn tại trong hoc_ky
        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->foreign('semester')->references('code')->on('hoc_ky')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::table('diem', function (Blueprint $table) {
            $table->foreign('semester')->references('code')->on('hoc_ky')
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        // 9. KHOA
        Schema::create('khoa', function (Blueprint $table) {
            $table->id();
            $table->string('department_code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        // Lớp học thuộc về một khoa (cho phép trống với lớp cũ)
        Schema::table('lop_hoc', function (Blueprint $table) {
            $table->foreignId('department_id')
                ->nullable()
                ->after('name')
                ->constrained('khoa')
                ->nullOnDelete();
        });

        // 10. THÔNG BÁO
        Schema::create('thong_bao', function (Blueprint $table) {
            $table->id();

            // Người đăng (Admin)
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('tai_khoan')
                ->nullOnDelete();

            $table->string('title');
            $table->text('content');
            $table->boolean('is_pinned')->default(false); // Ghim lên đầu
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thong_bao');

        Schema::table('lop_hoc', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
        Schema::dropIfExists('khoa');

        Schema::table('diem', function (Blueprint $table) {
            $table->dropForeign(['semester']);
        });
        Schema::table('dang_ky_mon_hoc', function (Blueprint $table) {
            $table->dropForeign(['semester']);
        });
        Schema::dropIfExists('hoc_ky');
    }
};
