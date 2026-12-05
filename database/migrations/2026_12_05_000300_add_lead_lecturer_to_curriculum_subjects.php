<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hoc_phan_khung', function (Blueprint $table) {
            $table->string('lead_lecturer_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hoc_phan_khung', function (Blueprint $table) {
            $table->dropColumn('lead_lecturer_name');
        });
    }
};
