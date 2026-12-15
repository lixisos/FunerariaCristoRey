<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expedientes', function (Blueprint $table) {
            $table->date('fecha_contratacion')->nullable()->index();
        });

        DB::table('expedientes')
            ->whereNull('fecha_contratacion')
            ->update(['fecha_contratacion' => DB::raw('DATE(created_at)')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expedientes', function (Blueprint $table) {
            $table->dropIndex(['fecha_contratacion']);
            $table->dropColumn('fecha_contratacion');
        });
    }
};
