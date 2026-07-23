<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            'tahun_ajaran_aktif' => '2023/2024',
            'semester_aktif' => 'Ganjil',
            'kepala_sekolah' => 'Dr. KH. Abdullah Mansur, M.A',
            'nip_kepala_sekolah' => '19790513 200501 1 004',
            'nama_sekolah' => 'Madrasah Ibtidaiyah Muhammadiyah Al-Akbar Pandeyan',
            'alamat_sekolah' => 'Jl. Garen Pandeyan, Ngemplak, Boyolali 57375',
            'telepon_sekolah' => '0271 7894358',
            'email_sekolah' => 'mim.alakbarpandeyan@yahoo.com',
            'website_sekolah' => 'https://mimpandeyan.sch.id',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
