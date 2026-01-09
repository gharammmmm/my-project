<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'specialization',
        'university',
        'graduation_year',
        'years_of_experience',
        'syndicate_id_photo',
        'certificate_photo',
    ];

    /**
     * العلاقة مع User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * العلاقة مع المرضى المرتبطين
     */
    public function patients()
    {
        return $this->belongsToMany(User::class, 'doctor_patient', 'doctor_id', 'patient_id')
                    ->withTimestamps();
    }

    /**
     * العلاقة مع الأوقات المتاحة
     */
    public function availableTimes()
    {
        return $this->hasMany(AvailableTime::class, 'doctor_id', 'user_id');
    }

    /**
     * العلاقة مع المواعيد
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }
}
