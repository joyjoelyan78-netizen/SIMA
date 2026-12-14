<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            // Migration pertama belum mengubah kolom ini.
            $table->decimal('gps_accuracy_m', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Kolom tetap nullable untuk menjaga keamanan
        // data absensi manual yang sudah tersimpan.
    }
};
