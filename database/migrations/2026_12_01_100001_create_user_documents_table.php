<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 50)->default('sertifikat');
            $table->string('original_filename');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->longText('file_content');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'category']);
            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_documents');
    }
};
