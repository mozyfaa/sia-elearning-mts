<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\PpdbExamAttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamQuestion;
use App\Services\PpdbExamAttemptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class PpdbExamController extends Controller
{
    private function owned(PpdbExamAssignment $assignment): void
    {
        Gate::authorize('view', $assignment);
        abort_unless($assignment->registration()->where('user_id', auth()->id())->exists(), 404);
        abort_unless(Schema::hasColumn('ppdb_exam_answers', 'revision'), 503, 'Tes belum tersedia. Hubungi pihak madrasah.');
    }

    public function index(Request $request, PpdbExamAttemptService $service)
    {
        $ready = Schema::hasColumn('ppdb_exam_answers', 'revision');
        if (! $ready) {
            return response()->view('siswa.exam.index', ['assignments' => collect(), 'service' => $service, 'ready' => false])->header('Cache-Control', 'private, no-store');
        }
        $assignments = PpdbExamAssignment::whereHas('registration', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(['registration.track', 'registration.documents', 'version.package'])->orderByDesc('assigned_at')->get();
        foreach ($assignments as $assignment) {
            $assignment->setRelation('attempt', $service->current($assignment));
        }

        return response()->view('siswa.exam.index', compact('assignments', 'service', 'ready'))->header('Cache-Control', 'private, no-store');
    }

    public function instructions(PpdbExamAssignment $assignment, PpdbExamAttemptService $service)
    {
        $this->owned($assignment);
        $attempt = $service->current($assignment);
        if ($attempt) {
            return redirect()->route($attempt->status === PpdbExamAttemptStatus::IN_PROGRESS ? 'siswa.ppdb.exam.work' : 'siswa.ppdb.exam.finished', $assignment);
        }
        abort_unless($service->eligible($assignment->load(['registration.track', 'registration.documents', 'version.package'])), 403, 'Tes belum tersedia.');
        $total = $assignment->version->questions()->count();

        return response()->view('siswa.exam.instructions', compact('assignment', 'total'))->header('Cache-Control', 'private, no-store');
    }

    public function start(PpdbExamAssignment $assignment, PpdbExamAttemptService $service)
    {
        $this->owned($assignment);
        $attempt = $service->start($assignment);

        return redirect()->route($attempt->status === PpdbExamAttemptStatus::IN_PROGRESS ? 'siswa.ppdb.exam.work' : 'siswa.ppdb.exam.finished', $assignment);
    }

    public function work(PpdbExamAssignment $assignment, PpdbExamAttemptService $service)
    {
        $this->owned($assignment);
        $attempt = $service->current($assignment);
        if (! $attempt) {
            return redirect()->route('siswa.ppdb.exam.instructions', $assignment);
        }
        if ($attempt->status !== PpdbExamAttemptStatus::IN_PROGRESS) {
            return redirect()->route('siswa.ppdb.exam.finished', $assignment);
        }
        $questions = PpdbExamQuestion::where('exam_version_id', $assignment->exam_version_id)
            ->select(['id', 'exam_version_id', 'position', 'question_text'])->with(['options' => fn ($q) => $q->select(['id', 'question_id', 'option_code', 'option_text'])->orderBy('option_code')])->orderBy('position')->get();
        $answers = $attempt->answers()->get(['question_id', 'selected_option_id', 'revision'])->keyBy('question_id');
        $remaining = max(0, now()->diffInMilliseconds($attempt->expires_at, false));
        $assignment->load('version.package');

        return response()->view('siswa.exam.work', compact('assignment', 'questions', 'answers', 'remaining'))->header('Cache-Control', 'private, no-store');
    }

    public function answer(Request $request, PpdbExamAssignment $assignment, PpdbExamAttemptService $service)
    {
        $this->owned($assignment);
        $data = $request->validate(['question_id' => ['required', 'integer', 'min:1'], 'option_id' => ['required', 'integer', 'min:1'], 'expected_revision' => ['required', 'integer', 'min:0']]);
        $saved = $service->save($assignment, (int) $data['question_id'], (int) $data['option_id'], (int) $data['expected_revision']);
        $result = $saved['result'];
        $messages = ['not_started' => 'Tes belum dimulai.', 'finished' => 'Tes telah selesai.', 'invalid' => 'Jawaban tidak sesuai dengan soal.', 'conflict' => 'Jawaban berubah di tab lain. Muat ulang halaman.'];

        return response()->json($result === 'saved' ? ['message' => 'Tersimpan.', 'revision' => $saved['revision']] : ['message' => $messages[$result], 'finished' => $result === 'finished'], $result === 'saved' ? 200 : 409)->header('Cache-Control', 'private, no-store');
    }

    public function submit(PpdbExamAssignment $assignment, PpdbExamAttemptService $service)
    {
        $this->owned($assignment);
        if (! $service->submit($assignment)) {
            return redirect()->route('siswa.ppdb.exam.instructions', $assignment);
        }

        return redirect()->route('siswa.ppdb.exam.finished', $assignment);
    }

    public function finished(PpdbExamAssignment $assignment, PpdbExamAttemptService $service)
    {
        $this->owned($assignment);
        $attempt = $service->current($assignment);
        if (! $attempt || $attempt->status === PpdbExamAttemptStatus::IN_PROGRESS) {
            return redirect()->route('siswa.ppdb.exam.index');
        }
        $assignment->load('version.package');

        return response()->view('siswa.exam.finished', compact('assignment', 'attempt'))->header('Cache-Control', 'private, no-store');
    }
}
