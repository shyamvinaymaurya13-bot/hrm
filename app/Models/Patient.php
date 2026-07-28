<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'user_id',
        'age',
        'gender',
        'blood_group',
        'disease',
        'number',
        'address',
        'profile',
    ];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function appointments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }


    public function prescriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Prescription::class);
    }
    public function labDocuments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LabDocument::class);
    }

     public function invoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Invoice::class);
    }

     public function getProfilePhotoUrlAttribute()
    {
        $photo = $this->profile;
        if (!empty($photo)) {
            if (!empty($photo)) {
                if (
                    str_starts_with($photo, 'http://') ||
                    str_starts_with($photo, 'https://')
                ) {
                    return $photo;
                }
            }
            $possiblePaths = [
                $photo,
                'super-admin/profile/' . $photo,
                'doctors/profile/' . $photo,
                'uploads/profile/' . $photo,
                'uploads/profile_photos/' . $photo,

            ];

            foreach ($possiblePaths as $path) {

                if (file_exists(public_path($path))) {
                    return asset($path);
                }
            }
        }
        $name = $this->user->name ? : 'Patient';


    }
}
