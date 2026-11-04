<?php

namespace App\Http\Controllers;

use App\Enums\AnnouncementCategory;
use App\Enums\PpdbRegistrationStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\GalleryItem;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    private function publishedNews(): Builder
    {
        return Announcement::query()->published()->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    private function page(string $view, string $title, string $description, array $data = []): View
    {
        return view('public.'.$view, array_merge([
            'school' => SchoolProfile::first() ?? new SchoolProfile(['name' => 'Madrasah']),
            'pageTitle' => $title,
            'metaDescription' => Str::limit(Str::squish(strip_tags($description)), 157),
        ], $data));
    }

    public function home(): View
    {
        $academicYear = AcademicYear::active()->first();
        $activeWave = $academicYear ? PpdbWave::open()->where('academic_year_id', $academicYear->id)->orderBy('start_date')->first() : null;
        $stats = [
            'students' => Student::where('status', StudentStatus::ACTIVE)->count(),
            'teachers' => Teacher::count(),
            'classrooms' => $academicYear ? Classroom::where('academic_year_id', $academicYear->id)->count() : 0,
            'ppdb_applicants' => $academicYear ? PpdbRegistration::where('academic_year_id', $academicYear->id)->count() : 0,
        ];
        $latestNews = $this->publishedNews()->with('author')->orderByDesc('is_important')->orderByDesc('published_at')->orderByDesc('id')->limit(3)->get();
        $gallery = GalleryItem::orderBy('sort_order')->orderBy('id')->limit(8)->get();

        return $this->page('home', 'Beranda', 'Portal madrasah: profil, kegiatan, berita, layanan akademik, dan informasi penerimaan peserta didik baru.', compact('academicYear', 'activeWave', 'stats', 'latestNews', 'gallery'));
    }

    public function profile(): View
    {
        $teachers = Teacher::with('user')->where('show_on_profile', true)->orderBy('id')->get();

        return $this->page('profile', 'Profil Madrasah', 'Kenali identitas resmi madrasah, sambutan kepala madrasah, sejarah, visi, misi, struktur organisasi, dan dewan guru.', compact('teachers'));
    }

    public function news(Request $request): View
    {
        $input = $request->query('category');
        $category = is_string($input) ? AnnouncementCategory::tryFrom($input) : null;
        $announcements = $this->publishedNews()->with('author')
            ->when($category, fn (Builder $query) => $query->where('category', $category))
            ->orderByDesc('is_important')->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(9)->withQueryString();

        return $this->page('news.index', 'Berita & Pengumuman', 'Berita kegiatan dan pengumuman resmi madrasah. Temukan informasi terbaru untuk siswa, orang tua, dan masyarakat.', compact('announcements', 'category'));
    }

    public function newsDetail(string $slug): View
    {
        $announcement = $this->publishedNews()->with('author')->where('slug', $slug)->firstOrFail();
        $related = $this->publishedNews()->with('author')->whereKeyNot($announcement->id)->where('category', $announcement->category)
            ->orderByDesc('is_important')->orderByDesc('published_at')->orderByDesc('id')->limit(3)->get();

        return $this->page('news.detail', $announcement->title, $announcement->excerpt, compact('announcement', 'related'));
    }

    public function ppdbInfo(): View
    {
        $academicYear = AcademicYear::active()->first();
        $waves = $academicYear ? PpdbWave::with('quotas')->where('academic_year_id', $academicYear->id)->orderBy('start_date')->orderBy('id')->get() : collect();
        $tracks = PpdbTrack::orderBy('id')->get();
        $activeWave = $waves->first(fn (PpdbWave $wave) => $wave->isOpen());
        $acceptedCounts = $academicYear ? PpdbRegistration::where('academic_year_id', $academicYear->id)
            ->where('status', PpdbRegistrationStatus::ACCEPTED)
            ->selectRaw('ppdb_wave_id, ppdb_track_id, COUNT(*) AS total')
            ->groupBy('ppdb_wave_id', 'ppdb_track_id')->get()->keyBy(fn ($row) => $row->ppdb_wave_id.':'.$row->ppdb_track_id) : collect();

        return $this->page('ppdb.info', 'Informasi PPDB', 'Persyaratan, alur, jadwal gelombang, pilihan jalur, dan sisa kuota penerimaan peserta didik baru madrasah.', compact('academicYear', 'waves', 'tracks', 'activeWave', 'acceptedCounts'));
    }
}
