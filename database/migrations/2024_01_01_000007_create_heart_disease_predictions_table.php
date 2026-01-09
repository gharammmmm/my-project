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
        Schema::create('heart_disease_predictions', function (Blueprint $table) {
            $table->id();
            
            // معلومات المريض
            $table->foreignId('patient_id')
                ->nullable() 
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('معرف المريض');
            
            // البيانات الطبية
            $table->integer('age')->comment('العمر');
            $table->enum('sex', ['M', 'F'])->comment('الجنس: M=ذكر, F=أنثى');
            
            $table->enum('chest_pain_type', ['TA', 'ATA', 'NAP', 'ASY'])
                ->comment('نوع ألم الصدر: TA=نموذجي, ATA=غير نموذجي, NAP=غير ذبحي, ASY=بدون أعراض');
            
            $table->integer('resting_bp')->comment('ضغط الدم أثناء الراحة');
            $table->integer('cholesterol')->comment('الكوليسترول');
            
            $table->tinyInteger('fasting_bs')
                ->comment('سكر الدم الصيامي: 1 إذا كان >120 mg/dl, 0 خلاف ذلك');
            
            $table->enum('resting_ecg', ['Normal', 'ST', 'LVH'])
                ->comment('نتائج تخطيط القلب: Normal=طبيعي, ST=تشوه ST-T, LVH=تضخم البطين الأيسر');
            
            $table->integer('max_hr')->comment('أقصى معدل ضربات القلب');
            
            $table->enum('exercise_angina', ['N', 'Y'])
                ->comment('الذبحة الصدرية أثناء التمرين: Y=نعم, N=لا');
            
            $table->decimal('oldpeak', 8, 2)
                ->comment('انخفاض ST الناتج عن التمرين مقارنة بالراحة');
            
            $table->enum('st_slope', ['Up', 'Flat', 'Down'])
                ->comment('ميل قطعة ST: Up=صاعد, Flat=مسطح, Down=هابط');
            
            // نتيجة التنبؤ
            $table->tinyInteger('prediction_result')
                ->nullable()
                ->comment('نتيجة التنبؤ: 1=يوجد مرض, 0=لا يوجد مرض, null=قيد المعالجة');
            
            $table->timestamps();
            
            // الفهارس
            $table->index('patient_id');
            $table->index('prediction_result');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('heart_disease_predictions');
    }
};