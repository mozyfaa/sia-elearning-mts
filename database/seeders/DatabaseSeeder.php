<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DemoSeederGuard::password();

        $this->call([
            SchoolProfileSeeder::class,
            UserSeeder::class,
            AcademicDataSeeder::class,
            AnnouncementSeeder::class,
            ExampleStudentSeeder::class,
        ]);
    }
}
