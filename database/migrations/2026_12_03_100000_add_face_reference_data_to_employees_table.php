<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'face_reference_data')) {
                $table->longText('face_reference_data')->nullable()->after('face_reference_photo');
            }
            if (!Schema::hasColumn('employees', 'face_reference_mime')) {
                $table->string('face_reference_mime', 50)->nullable()->after('face_reference_data');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = array_filter(['face_reference_data', 'face_reference_mime'], fn ($col) => Schema::hasColumn('employees', $col));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
