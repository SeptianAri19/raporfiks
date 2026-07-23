<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahfidzScore extends Model
{
    protected $fillable = [
        'student_id',
        'academic_year',
        'semester',
        'month_year',
        'juz',
        'surah',
        'nilai_harian',
        'prestasi_harian',
        'nilai_uts',
        'prestasi_uts',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
