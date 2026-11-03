<?php

namespace Database\Seeders;

use App\Enums\AnnouncementCategory;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('email', 'admin@mts.com')->firstOrFail();
        foreach ([
            ['informasi-ppdb-2026', 'Informasi PPDB Tahun Ajaran 2026/2027', AnnouncementCategory::PENGUMUMAN],
            ['kegiatan-belajar-madrasah', 'Kegiatan Belajar di Madrasah', AnnouncementCategory::BERITA],
            ['agenda-madrasah-2026', 'Agenda Madrasah Tahun 2026', AnnouncementCategory::PENGUMUMAN],
        ] as [$slug, $title, $category]) {
            Announcement::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'excerpt' => 'Informasi contoh untuk warga madrasah.',
                'content' => '<p>Informasi ini merupakan contoh dan dapat diperbarui oleh pengelola.</p>',
                'category' => $category,
                'is_important' => false,
                'is_published' => true,
                'published_at' => '2026-07-01 08:00:00',
                'author_id' => $author->id,
            ]);
        }
    }
}
