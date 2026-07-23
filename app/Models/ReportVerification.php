<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReportVerification extends Model
{
    public const ROLE_GURU = 'guru';

    public const ROLE_HOMEROOM = 'wali_kelas';

    public const ROLE_PRINCIPAL = 'kepala_madrasah';

    public const ROLES = [
        self::ROLE_GURU,
        self::ROLE_HOMEROOM,
        self::ROLE_PRINCIPAL,
    ];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::creating(function (ReportVerification $verification): void {
            if (blank($verification->uuid)) {
                $verification->uuid = (string) Str::uuid();
            }
        });
    }

    public function studentPlacement()
    {
        return $this->belongsTo(StudentPlacement::class);
    }
}
