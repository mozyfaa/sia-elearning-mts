<?php

namespace App\Http\Controllers;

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
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function home(): View
    {
        $school = SchoolProfile::first();
        $today = Carbon::today();

        $activeWave = PpdbWave::where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        $activeAcademicYear = AcademicYear::where('is_active', true)->first();

        $stats = [
            'students' => Student::where('status', 'active')->count(),
            'teachers' => Teacher::count(),
            'classrooms' => Classroom::count(),
            'ppdb_applicants' => $activeAcademicYear
                ? PpdbRegistration::where('academic_year_id', $activeAcademicYear->id)->count()
                : PpdbRegistration::count(),
            'accreditation' => $school?->accreditation ?? 'A',
        ];

        $latestNews = Announcement::where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('is_important')
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        $gallery = GalleryItem::orderBy('sort_order')->take(8)->get();

        return view('public.home', compact('school', 'activeWave', 'stats', 'latestNews', 'gallery'));
    }

    public function profile(): View
    {
        $school = SchoolProfile::first();
        $teachers = Teacher::with('user')
            ->where('show_on_profile', true)
            ->get();

        return view('public.profile', compact('school', 'teachers'));
    }

    public function news(Request $request): View
    {
        $category = $request->get('category');

        $query = Announcement::with('author')
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());

        if ($category && in_array($category, ['berita', 'pengumuman'])) {
            $query->where('category', $category);
        }

        $announcements = $query->orderByDesc('is_important')
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.news.index', compact('announcements', 'category'));
    }

    public function newsDetail(string $slug): View
    {
        $announcement = Announcement::with('author')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $related = Announcement::where('id', '!=', $announcement->id)
            ->where('is_published', true)
            ->where('category', $announcement->category)
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('public.news.detail', compact('announcement', 'related'));
    }

    public function ppdbInfo(): View
    {
        $school = SchoolProfile::first();
        $today = Carbon::today();

        $activeAcademicYear = AcademicYear::where('is_active', true)->first();

        $waves = PpdbWave::when($activeAcademicYear, fn($q) => $q->where('academic_year_id', $activeAcademicYear->id))
            ->orderBy('start_date')
            ->get();

        $tracks = PpdbTrack::with(['quotas.wave'])->get();

        $activeWave = PpdbWave::where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        return view('public.ppdb.info', compact('school', 'waves', 'tracks', 'activeWave'));
    }
}
