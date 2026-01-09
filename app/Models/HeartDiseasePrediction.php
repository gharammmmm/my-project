<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeartDiseasePrediction extends Model
{
    use HasFactory;

    /**
     * اسم الجدول
     */
    protected $table = 'heart_disease_predictions';

    /**
     * الحقول القابلة للتعبئة
     */
    protected $fillable = [
        'patient_id',
        'age',
        'sex',
        'chest_pain_type',
        'resting_bp',
        'cholesterol',
        'fasting_bs',
        'resting_ecg',
        'max_hr',
        'exercise_angina',
        'oldpeak',
        'st_slope',
        'prediction_result',
    ];

    /**
     * أنواع البيانات
     */
    protected $casts = [
        'age' => 'integer',
        'resting_bp' => 'integer',
        'cholesterol' => 'integer',
        'fasting_bs' => 'integer',
        'max_hr' => 'integer',
        'oldpeak' => 'decimal:2',
        'prediction_result' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * العلاقة مع المريض
     */
    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    /**
     * الحصول على نص نتيجة التنبؤ
     */
    public function getPredictionResultTextAttribute()
    {
        if ($this->prediction_result === null) {
            return 'قيد المعالجة';
        }
        
        return $this->prediction_result === 1 ? 'يوجد خطر' : 'لا يوجد خطر';
    }

    /**
     * الحصول على لون نتيجة التنبؤ
     */
    public function getPredictionResultColorAttribute()
    {
        if ($this->prediction_result === null) {
            return 'gray';
        }
        
        return $this->prediction_result === 1 ? 'red' : 'green';
    }

    /**
     * Scopes
     */
    
    // التنبؤات التي تشير لوجود مرض
    public function scopeWithDisease($query)
    {
        return $query->where('prediction_result', 1);
    }

    // التنبؤات التي تشير لعدم وجود مرض
    public function scopeWithoutDisease($query)
    {
        return $query->where('prediction_result', 0);
    }

    // التنبؤات قيد الانتظار
    public function scopePending($query)
    {
        return $query->whereNull('prediction_result');
    }

    // التنبؤات الحديثة
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}