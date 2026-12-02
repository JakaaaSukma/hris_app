<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'face_reference_photo')) {
                $table->string('face_reference_photo')->nullable()->after('avatar_url');
            }
            if (!Schema::hasColumn('employees', 'face_reference_captured_at')) {
                $table->timestamp('face_reference_captured_at')->nullable()->after('face_reference_photo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = array_filter(['face_reference_photo', 'face_reference_captured_at'], fn ($col) => Schema::hasColumn('employees', $col));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
