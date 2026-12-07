<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicPeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'report_date' => 'date',
        ];
    }

    public function placements()
    {
        return $this->hasMany(StudentPlacement::class);
    }

    public function classAssignments()
    {
        return $this->hasMany(ClassAssignment::class);
    }
}
