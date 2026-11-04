<?php

namespace Tests\Feature;

use App\Enums\AnnouncementCategory;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\GalleryItem;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Services\PublicContentFiles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContentManagementTest extends TestCase
{
    private array $users;

    protected function setUp(): void
    {
        parent::setUp();
        // No refresh/wipe commands: every test starts with a new isolated in-memory connection.
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        $this->withoutVite();
        Storage::fake('public');
        foreach (UserRole::cases() as $role) {
            $this->users[$role->value] = User::factory()->create(['role' => $role, 'is_active' => true]);
        }
    }

    private function article(array $extra = []): Announcement
    {
        return Announcement::create(array_merge($this->articleData(), ['slug' => 'artikel-uji', 'author_id' => $this->users['admin']->id], $extra));
    }

    private function articleData(array $extra = []): array
    {
        return array_merge(['title' => 'Artikel Uji', 'excerpt' => 'Ringkasan artikel', 'content' => 'Isi artikel aman.', 'category' => AnnouncementCategory::BERITA->value, 'is_important' => 0, 'is_published' => 0, 'published_at' => null], $extra);
    }

    private function profileData(array $extra = []): array
    {
        return array_merge(['name' => 'Madrasah Uji', 'official_name' => 'Madrasah Uji Resmi', 'npsn' => '20363426', 'school_status' => 'Swasta', 'founded_date' => '2010-10-20', 'address' => 'Alamat uji', 'email' => 'madrasah@example.test', 'phone' => '081234567890', 'service_hours' => 'Senin–Sabtu', 'welcome_message' => 'Sambutan uji', 'headmaster_name' => 'Kepala Uji', 'history' => 'Sejarah uji', 'vision' => 'Visi uji', 'mission' => 'Misi uji', 'accreditation' => 'B', 'accreditation_sk' => 'SK Uji', 'treasurer_name' => 'Bendahara Uji', 'ppdb_requirements' => 'Syarat uji', 'ppdb_flow' => 'Alur uji', 'social_links' => ['facebook' => 'https://example.test/sekolah']], $extra);
    }

    public function test_guest_and_role_authorization_on_every_content_action(): void
    {
        $article = $this->article();
        $photo = GalleryItem::create(['title' => 'Foto', 'image' => 'gallery/example.png', 'sort_order' => 0]);
        $requests = [['get', '/admin/announcements'], ['get', '/admin/announcements/create'], ['post', '/admin/announcements'], ['get', "/admin/announcements/$article->id/edit"], ['put', "/admin/announcements/$article->id"], ['delete', "/admin/announcements/$article->id"], ['get', '/admin/school-profile'], ['put', '/admin/school-profile'], ['get', '/admin/gallery'], ['post', '/admin/gallery'], ['get', "/admin/gallery/$photo->id/edit"], ['put', "/admin/gallery/$photo->id"], ['delete', "/admin/gallery/$photo->id"]];
        foreach ($requests as [$method,$url]) {
            $this->$method($url)->assertRedirect('/login');
        }
        foreach (['guru', 'siswa'] as $role) {
            $this->actingAs($this->users[$role]);
            foreach ($requests as [$method,$url]) {
                $this->$method($url)->assertForbidden();
            }
        }
        $this->actingAs($this->users['admin']);
        foreach (array_slice($requests, 6) as [$method,$url]) {
            $this->$method($url)->assertForbidden();
        }
        $this->get('/admin/announcements')->assertOk();
        $this->get('/admin/announcements/create')->assertOk();
        $this->get("/admin/announcements/$article->id/edit")->assertOk();
    }

    public function test_school_singleton_validation_and_public_integration(): void
    {
        $this->actingAs($this->users['superadmin']);
        $this->get('/admin/school-profile')->assertOk();
        $this->assertDatabaseCount('school_profiles', 0);
        $this->put('/admin/school-profile', $this->profileData(['logo' => UploadedFile::fake()->image('logo.png')]))->assertRedirect('/admin/school-profile');
        $profile = SchoolProfile::firstOrFail();
        $logo = $profile->logo;
        Storage::disk('public')->assertExists($logo);
        $this->put('/admin/school-profile', $this->profileData(['name' => 'Nama Diperbarui']))->assertRedirect();
        $this->assertDatabaseCount('school_profiles', 1);
        $this->assertSame($logo, $profile->fresh()->logo);
        $this->get('/profil')->assertOk()->assertSee('Madrasah Uji Resmi')->assertSee('Sejarah uji');
        $this->get('/')->assertOk()->assertSee('Nama Diperbarui');
        $this->get('/ppdb')->assertOk()->assertSee('Syarat uji')->assertSee('Alur uji');
        $this->put('/admin/school-profile', $this->profileData(['name' => str_repeat('a', 151), 'phone' => str_repeat('0', 31), 'social_links' => ['facebook' => 'javascript:alert(1)']]))->assertSessionHasErrors(['name', 'phone', 'social_links.facebook']);
        $this->put('/admin/school-profile', $this->profileData(['welcome_message' => str_repeat('界', 22000)]))->assertSessionHasErrors('welcome_message');
    }

    public function test_news_crud_slug_stability_author_and_publication(): void
    {
        foreach (['admin', 'superadmin'] as $role) {
            $this->actingAs($this->users[$role]);
            $this->post('/admin/announcements', $this->articleData(['author_id' => $this->users['siswa']->id, 'is_published' => 1]))->assertRedirect('/admin/announcements');
        }
        $all = Announcement::orderBy('id')->get();
        $this->assertSame(['artikel-uji', 'artikel-uji-2'], $all->pluck('slug')->all());
        $this->assertSame($this->users['admin']->id, $all[0]->author_id);
        $this->assertNotNull($all[0]->published_at);
        $article = $all[0];
        $this->get('/berita/'.$article->slug)->assertOk();
        $this->put('/admin/announcements/'.$article->id, $this->articleData(['title' => 'Judul Baru', 'is_published' => 1, 'author_id' => $this->users['siswa']->id]))->assertRedirect();
        $this->assertSame('artikel-uji', $article->fresh()->slug);
        $this->assertSame($this->users['admin']->id, $article->fresh()->author_id);
        $this->put('/admin/announcements/'.$article->id, $this->articleData(['slug' => 'artikel-uji-2']))->assertSessionHasErrors('slug');
        $this->put('/admin/announcements/'.$article->id, $this->articleData(['slug' => 'tautan-baru']))->assertRedirect();
        $this->get('/berita/artikel-uji')->assertNotFound();
        $this->get('/berita/tautan-baru')->assertNotFound(); // unpublished
        $this->delete('/admin/announcements/'.$article->id)->assertRedirect();
        $this->assertDatabaseMissing('announcements', ['id' => $article->id]);
    }

    public function test_draft_future_null_and_unpublished_are_hidden_and_important_first(): void
    {
        $now = now();
        foreach (['draft' => ['is_published' => false, 'published_at' => $now], 'future' => ['is_published' => true, 'published_at' => $now->copy()->addDay()], 'null-date' => ['is_published' => true, 'published_at' => null]] as $slug => $extra) {
            $this->article(array_merge(['slug' => $slug, 'title' => $slug], $extra));
        }
        $live = $this->article(['slug' => 'live-news', 'title' => 'Berita Terbit', 'is_published' => true, 'published_at' => $now->copy()->subHour()]);
        $important = $this->article(['slug' => 'important-news', 'title' => 'Berita Penting', 'is_published' => true, 'is_important' => true, 'published_at' => $now->copy()->subDay()]);
        $this->get('/berita')->assertOk()->assertViewHas('announcements', fn ($p) => $p->pluck('id')->all() === [$important->id, $live->id]);
        $this->get('/')->assertOk()->assertViewHas('latestNews', fn ($p) => $p->count() === 2);
        foreach (['draft', 'future', 'null-date'] as $slug) {
            $this->get('/berita/'.$slug)->assertNotFound();
        }
        $this->get('/berita/live-news')->assertOk()->assertDontSee('future')->assertDontSee('null-date');
    }

    public function test_xss_is_never_rendered_as_executable_html(): void
    {
        $this->actingAs($this->users['admin'])->post('/admin/announcements', $this->articleData(['slug' => 'xss-test', 'is_published' => 1, 'content' => '<script>alert(1)</script><p>Halo</p><img src=x onerror="alert(2)"><a href="javascript:alert(3)">Klik</a>']))->assertRedirect();
        $this->get('/berita/xss-test')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('onerror=', false)->assertDontSee('href="javascript:', false)->assertSee('Halo');
    }

    public function test_gallery_crud_replacement_order_and_public_integration(): void
    {
        $this->actingAs($this->users['superadmin'])->get('/admin/gallery')->assertOk()->assertSee('Belum ada foto galeri');
        $this->post('/admin/gallery', ['title' => 'Foto Pertama', 'sort_order' => 10, 'image' => UploadedFile::fake()->image('asal.png')])->assertRedirect();
        $photo = GalleryItem::firstOrFail();
        $old = $photo->image;
        $this->assertNotSame('gallery/asal.png', $old);
        Storage::disk('public')->assertExists($old);
        $this->get('/admin/gallery/'.$photo->id.'/edit')->assertOk();
        $this->put('/admin/gallery/'.$photo->id, ['title' => 'Foto Diperbarui', 'sort_order' => 1, 'image' => UploadedFile::fake()->image('baru.webp')])->assertRedirect();
        $new = $photo->fresh()->image;
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
        $this->post('/admin/gallery', ['title' => 'Foto Kedua', 'sort_order' => 0, 'image' => UploadedFile::fake()->image('dua.jpg')])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Foto Diperbarui')->assertViewHas('gallery', fn ($p) => $p->pluck('sort_order')->all() === [0, 1]);
        $this->delete('/admin/gallery/'.$photo->id)->assertRedirect();
        Storage::disk('public')->assertMissing($new);
        $this->assertDatabaseMissing('gallery_items', ['id' => $photo->id]);
    }

    public function test_invalid_images_and_ddl_limits_are_rejected(): void
    {
        $this->actingAs($this->users['superadmin']);
        foreach ([UploadedFile::fake()->create('virus.svg', 1, 'image/svg+xml'), UploadedFile::fake()->image('big.png')->size(2049), UploadedFile::fake()->create('fake.jpg', 10, 'text/plain')] as $image) {
            $this->post('/admin/gallery', ['title' => 'Foto', 'sort_order' => 0, 'image' => $image])->assertSessionHasErrors('image');
        }
        $this->post('/admin/gallery', ['title' => str_repeat('x', 151), 'sort_order' => -1])->assertSessionHasErrors(['title', 'sort_order', 'image']);
        $this->post('/admin/announcements', $this->articleData(['category' => 'invalid', 'excerpt' => str_repeat('x', 501), 'slug' => '../bad', 'image' => UploadedFile::fake()->image('a.gif')]))->assertSessionHasErrors(['category', 'excerpt', 'slug', 'image']);
        $this->assertDatabaseCount('gallery_items', 0);
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_failed_database_save_keeps_old_file_and_cleans_new_upload(): void
    {
        Storage::disk('public')->put('announcements/old.png', 'old');
        $article = $this->article(['image' => 'announcements/old.png']);
        $this->article(['slug' => 'collision']);
        try {
            app(PublicContentFiles::class)->save($article, ['slug' => 'collision'], ['image' => UploadedFile::fake()->image('new.png')], 'announcements');
            $this->fail('Expected unique constraint error');
        } catch (UniqueConstraintViolationException $e) {
            Storage::disk('public')->assertExists('announcements/old.png');
            $this->assertSame(['announcements/old.png'], Storage::disk('public')->allFiles('announcements'));
        }
    }

    public function test_content_filters_pagination_empty_states_and_public_regression(): void
    {
        $this->actingAs($this->users['admin'])->get('/admin/announcements')->assertOk()->assertSee('Belum ada berita');
        for ($i = 0; $i < 12; $i++) {
            $this->article(['slug' => 'page-'.$i, 'category' => $i === 0 ? AnnouncementCategory::PENGUMUMAN : AnnouncementCategory::BERITA, 'is_published' => true, 'published_at' => now()]);
        }
        $this->get('/admin/announcements?page=2')->assertOk()->assertViewHas('announcements', fn ($p) => $p->currentPage() === 2 && $p->count() === 2);
        $this->get('/admin/announcements?category=pengumuman&publication=published')->assertOk()->assertViewHas('announcements', fn ($p) => $p->total() === 1);
        $this->get('/berita?category=berita&page=2')->assertOk()->assertViewHas('announcements', fn ($p) => $p->total() === 11 && $p->count() === 2);
        foreach (['/', '/profil', '/berita', '/ppdb'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="description"', false)->assertSee('rel="canonical"', false);
        }
        $stats = $this->get('/')->viewData('stats');
        $this->assertSame(0, $stats['students']);
        $this->assertSame(0, $stats['ppdb_applicants']);
        $this->get('/ppdb')->assertViewHas('waves', fn ($waves) => $waves->isEmpty())->assertViewHas('activeWave', null);
    }

    public function test_invalid_storage_dates_and_shared_asset_safety(): void
    {
        $this->actingAs($this->users['admin'])->post('/admin/announcements', $this->articleData(['published_at' => '2099-01-01', 'is_published' => 1]))->assertSessionHasErrors('published_at');
        Storage::disk('public')->put('gallery/shared.png', 'shared');
        $one = GalleryItem::create(['title' => 'Satu', 'image' => 'gallery/shared.png', 'sort_order' => 0]);
        $two = GalleryItem::create(['title' => 'Dua', 'image' => 'gallery/shared.png', 'sort_order' => 1]);
        $this->actingAs($this->users['superadmin'])->delete('/admin/gallery/'.$one->id)->assertRedirect();
        Storage::disk('public')->assertExists('gallery/shared.png');
        $this->delete('/admin/gallery/'.$two->id)->assertRedirect();
        Storage::disk('public')->assertMissing('gallery/shared.png');
    }

    public function test_content_forms_render_for_superadmin(): void
    {
        SchoolProfile::create($this->profileData());
        $this->actingAs($this->users['superadmin']);
        foreach (['profile' => '/admin/school-profile', 'news' => '/admin/announcements/create', 'gallery' => '/admin/gallery'] as $name => $url) {
            $response = $this->get($url)->assertOk();
            if ($dir = getenv('CONTENT_PREVIEW_DIR')) {
                $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
                $css = 'file:///'.str_replace('\\', '/', public_path('build/'.$manifest['resources/css/app.css']['file']));
                $js = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));
                $html = str_replace('</head>', '<link rel="stylesheet" href="'.$css.'"></head>', $response->getContent());
                $html = str_replace('</body>', '<script type="module">'.str_replace('</script', '<\/script', $js).'</script></body>', $html);
                file_put_contents($dir.'/'.$name.'.html', $html);
            }
        }
    }
}
