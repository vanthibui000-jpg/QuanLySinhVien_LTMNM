<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhom_tu_chon', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('semester_number');
            $table->unsignedTinyInteger('number');
            $table->unsignedTinyInteger('required_credits');
            $table->boolean('counts_toward_degree');
            $table->unique(['semester_number', 'number']);
        });

        Schema::create('hoc_phan_khung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->unique()->constrained('mon_hoc')->restrictOnDelete();
            $table->foreignId('elective_group_id')->nullable()->constrained('nhom_tu_chon')->restrictOnDelete();
            $table->unsignedTinyInteger('semester_number');
            $table->unsignedSmallInteger('position');
            $table->boolean('counts_toward_degree');
            $table->index(['semester_number', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoc_phan_khung');
        Schema::dropIfExists('nhom_tu_chon');
    }
};
