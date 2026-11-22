<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mon_hoc', function (Blueprint $table) {
            $table->string('semester', 30)
                ->nullable()
                ->after('credits')
                ->index();

            $table->foreign('semester')
                ->references('code')
                ->on('hoc_ky')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mon_hoc', function (Blueprint $table) {
            $table->dropForeign(['semester']);
            $table->dropIndex(['semester']);
            $table->dropColumn('semester');
        });
    }
};
