<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lop_hoc_phan', function (Blueprint $table) {
            $table->date('teaching_starts_on')->nullable();
            $table->date('teaching_ends_on')->nullable();
            $table->string('room', 120)->nullable();
            $table->date('exam_date')->nullable();
            $table->unsignedTinyInteger('exam_start_period')->nullable();
            $table->unsignedTinyInteger('exam_end_period')->nullable();
            $table->string('exam_room', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lop_hoc_phan', function (Blueprint $table) {
            $table->dropColumn(['teaching_starts_on', 'teaching_ends_on', 'room', 'exam_date', 'exam_start_period', 'exam_end_period', 'exam_room']);
        });
    }
};
