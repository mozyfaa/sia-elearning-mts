<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['superadmin@mts.com', 'Superadmin', UserRole::SUPERADMIN],
            ['admin@mts.com', 'Admin TU', UserRole::ADMIN],
            ['guru@mts.com', 'Ahmad Fauzi', UserRole::GURU],
            ['siswa@mts.com', 'Muhammad Rizky Pratama', UserRole::SISWA],
        ] as [$email, $name, $role]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make(bin2hex(random_bytes(24))),
                'role' => $role,
                'is_active' => true,
            ]);
        }

        $teacher = User::where('email', 'guru@mts.com')->firstOrFail();
        Teacher::firstOrCreate(['user_id' => $teacher->id], [
            'subject' => 'Matematika',
            'position' => 'Wali kelas VII A',
            'show_on_profile' => true,
        ]);
    }
}
