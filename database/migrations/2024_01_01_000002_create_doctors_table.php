<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('specialization')->nullable(); // الاختصاص الطبي
            $table->string('university')->nullable(); // الجامعة المتخرج منها
            $table->year('graduation_year')->nullable(); // سنة التخرج
            $table->integer('years_of_experience')->nullable(); // عدد سنوات الخبرة
            $table->string('syndicate_id_photo')->nullable(); // صورة الهوية النقابية
            $table->string('certificate_photo')->nullable(); // صورة الشهادة
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
