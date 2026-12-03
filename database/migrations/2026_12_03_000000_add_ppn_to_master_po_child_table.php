<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Flag PPN per item PO (seperti pph). Default 1 agar PO lama tetap dihitung PPN untuk semua item.
     */
    public function up(): void
    {
        Schema::table('master_po_child', function (Blueprint $table) {
            $table->boolean('ppn')->default(1)->after('pph');
        });
    }

    public function down(): void
    {
        Schema::table('master_po_child', function (Blueprint $table) {
            $table->dropColumn('ppn');
        });
    }
};
