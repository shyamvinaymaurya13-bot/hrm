<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabDocument extends Model
{
    protected $fillable = [
        'patient_id',
        'document_name',
        'file_path',
        'category',
        'file_size',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
