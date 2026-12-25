<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
{
    Schema::create('complaints', function (Blueprint $table) {
        $table->id();
        $table->string('student_name', 100);
        $table->string('roll_no', 50);
        $table->string('email', 150)->nullable();
        $table->string('phone', 30)->nullable();
        $table->string('department', 100);
        $table->string('semester', 50)->nullable();
        $table->string('category', 100);
        $table->string('priority', 30);
        $table->string('subject', 150);
        $table->text('description');
        $table->string('status')->default('Pending');
        $table->timestamps();
    });
}

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};

