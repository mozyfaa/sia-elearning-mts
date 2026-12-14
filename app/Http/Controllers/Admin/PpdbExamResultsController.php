<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamPackage;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PpdbExamResultsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', PpdbExamAssignment::class);
        $filters = $request->validate(['year' => ['nullable', 'integer', 'min:1'], 'wave' => ['nullable', 'integer', 'min:1'], 'track' => ['nullable', 'integer', 'min:1'], 'package' => ['nullable', 'integer', 'min:1'], 'status' => ['nullable', Rule::in(['not_started', 'in_progress', 'submitted', 'expired'])], 'q' => ['nullable', 'string', 'max:100']]);
        $query = PpdbExamAssignment::query()->with(['registration.academicYear', 'registration.wave', 'registration.track', 'version' => fn ($q) => $q->withCount('questions')->with('package'), 'assignedBy', 'attempt' => fn ($q) => $q->withCount('answers')]);
        foreach (['year' => 'academic_year_id', 'wave' => 'ppdb_wave_id', 'track' => 'ppdb_track_id'] as $key => $column) {
            if (! empty($filters[$key])) {
                $query->whereHas('registration', fn ($q) => $q->where($column, $filters[$key]));
            }
        }
        if (! empty($filters['package'])) {
            $query->whereHas('version', fn ($q) => $q->where('package_id', $filters['package']));
        }
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->whereHas('registration', fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', '%'.$term.'%')->orWhere('registration_number', 'like', '%'.$term.'%')));
        }
        if (! empty($filters['status'])) {
            $filters['status'] === 'not_started' ? $query->whereDoesntHave('attempt') : $query->whereHas('attempt', fn ($q) => $q->where('status', $filters['status']));
        }
        $assignments = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $years = AcademicYear::orderByDesc('start_date')->get();
        $waves = PpdbWave::with('academicYear')->orderBy('name')->get();
        $tracks = PpdbTrack::orderBy('name')->get();
        $packages = PpdbExamPackage::orderBy('name')->get();
        $statsQuery = PpdbExamAssignment::query();
        $stats = ['ditugaskan' => (clone $statsQuery)->count(), 'belum' => (clone $statsQuery)->whereDoesntHave('attempt')->count()];
        foreach (['in_progress' => 'berlangsung', 'submitted' => 'selesai', 'expired' => 'waktu_habis'] as $status => $label) {
            $stats[$label] = (clone $statsQuery)->whereHas('attempt', fn ($q) => $q->where('status', $status))->count();
        }
        $stats['hasil_final'] = (clone $statsQuery)->whereHas('attempt', fn ($q) => $q->whereIn('status', ['submitted', 'expired'])->whereNotNull('score'))->count();

        return view('admin.exams.results-index', compact('assignments', 'filters', 'years', 'waves', 'tracks', 'packages', 'stats'));
    }

    public function show(PpdbExamAssignment $assignment)
    {
        Gate::authorize('view', $assignment);
        $assignment->load(['registration.academicYear', 'registration.wave', 'registration.track', 'version.package', 'attempt.answers.selectedOption']);
        $questionIds = $assignment->version->questions()->pluck('id');
        $total = $questionIds->count();
        $final = $assignment->attempt && in_array($assignment->attempt->status->value, ['submitted', 'expired'], true);
        $answers = $final ? $assignment->attempt->answers->filter(fn ($answer) => $questionIds->contains($answer->question_id) && $answer->selectedOption?->question_id === $answer->question_id) : collect();
        $answered = $final ? $answers->count() : null;
        $correct = $final ? $answers->filter(fn ($answer) => $answer->selectedOption?->is_correct)->count() : null;

        return view('admin.exams.results-show', compact('assignment', 'total', 'final', 'answered', 'correct'));
    }
}
