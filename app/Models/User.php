<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'type',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * العلاقة مع Doctor
     */
    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    /**
     * العلاقة مع Patient
     */
    public function patient()
    {
        return $this->hasOne(Patient::class);
    }

    /**
     * العلاقة مع المواعيد كطبيب
     */
    public function doctorAppointments()
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    /**
     * العلاقة مع المواعيد كمريض
     */
    public function patientAppointments()
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }

    /**
     * العلاقة مع المرضى المرتبطين (للمستخدمين من نوع doctor)
     */
    public function associatedPatients()
    {
        return $this->belongsToMany(User::class, 'doctor_patient', 'doctor_id', 'patient_id')
                    ->withTimestamps();
    }

    /**
     * العلاقة مع الأطباء المرتبطين (للمستخدمين من نوع patient)
     */
    public function associatedDoctors()
    {
        return $this->belongsToMany(User::class, 'doctor_patient', 'patient_id', 'doctor_id')
                    ->withTimestamps();
    }

    /**
     * العلاقة مع الأوقات المتاحة (للمستخدمين من نوع doctor)
     */
    public function availableTimes()
    {
        return $this->hasMany(\App\Models\AvailableTime::class, 'doctor_id');
    }
}
