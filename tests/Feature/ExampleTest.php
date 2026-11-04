<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->withoutVite();
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        foreach (['/', '/profil', '/berita', '/ppdb'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_public_pages_use_fixtures_and_only_publish_available_articles(): void
    {
        SchoolProfile::create(['name' => 'Madrasah Fixture', 'address' => 'Alamat uji', 'email' => 'school@example.test', 'phone' => '0800000000', 'service_hours' => 'Senin–Sabtu', 'welcome_message' => 'Sambutan uji', 'headmaster_name' => 'Kepala Uji', 'history' => 'Sejarah', 'vision' => 'Visi', 'mission' => 'Misi', 'treasurer_name' => 'Bendahara Uji', 'ppdb_requirements' => 'Berkas wajib', 'ppdb_flow' => 'Alur pendaftaran']);
        $user = User::factory()->create();
        $article = Announcement::create(['title' => 'Berita Terbit Uji', 'slug' => 'berita-terbit-uji', 'content' => 'Isi uji', 'excerpt' => 'Ringkasan uji', 'category' => 'berita', 'is_published' => true, 'published_at' => now()->subMinute(), 'author_id' => $user->id]);
        $draft = $article->replicate();
        $draft->title = 'Berita Masa Depan';
        $draft->slug = 'berita-masa-depan';
        $draft->published_at = now()->addDay();
        $draft->save();
        $this->get('/')->assertOk()->assertSee('Madrasah Fixture')->assertSee($article->title)->assertDontSee($draft->title)->assertSee('name="description"', false);
        $this->get('/berita/'.$article->slug)->assertOk();
        $this->get('/berita/'.$draft->slug)->assertNotFound();
        $draft->update(['is_published' => false, 'published_at' => now()->subDay()]);
        $this->get('/berita/'.$draft->slug)->assertNotFound();
    }
}
