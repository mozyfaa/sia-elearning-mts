<?php

namespace Database\Seeders;

use App\Models\SchoolProfile;
use Illuminate\Database\Seeder;

class SchoolProfileSeeder extends Seeder
{
    public function run(): void
    {
        SchoolProfile::firstOrCreate(['id' => 1], [
            'name' => 'MTs SA Raudhotut Tholibin Kembaran',
            'official_name' => 'MTsS SA Raudhotut Tholibin Kembaran',
            'npsn' => '20363426',
            'school_status' => 'Swasta',
            'founded_date' => '2010-10-20',
            'accreditation' => 'B',
            'accreditation_sk' => '137/BAP-SM/X/2014',
            'address' => 'Kembaran, Kabupaten Banyumas, Jawa Tengah',
            'email' => 'info@mts.example',
            'phone' => '080000000000',
            'service_hours' => 'Senin–Sabtu, 07.00–14.30 WIB',
            'welcome_message' => 'Selamat datang di situs madrasah.',
            'headmaster_name' => 'Kepala Madrasah',
            'history' => 'Profil dan sejarah madrasah dapat dilengkapi oleh pengelola.',
            'vision' => 'Mewujudkan peserta didik berakhlak dan berprestasi.',
            'mission' => 'Menyelenggarakan pendidikan yang bermutu dan berkarakter.',
            'treasurer_name' => 'Bendahara Madrasah',
            'ppdb_requirements' => 'Lengkapi biodata dan dokumen persyaratan pendaftaran.',
            'ppdb_flow' => 'Daftar, unggah dokumen, dan tunggu hasil verifikasi.',
        ]);
    }
}
