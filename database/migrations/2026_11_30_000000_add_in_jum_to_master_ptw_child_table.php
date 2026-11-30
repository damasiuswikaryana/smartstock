<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom IN (jumlah masuk) per item PTW. Nullable: NULL berarti default ke qty PO.
     */
    public function up(): void
    {
        Schema::table('master_ptw_child', function (Blueprint $table) {
            $table->integer('in_jum')->nullable()->after('prf_jum');
        });
    }

    public function down(): void
    {
        Schema::table('master_ptw_child', function (Blueprint $table) {
            $table->dropColumn('in_jum');
        });
    }
};
