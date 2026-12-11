<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\PackageRequest;
use App\Http\Requests\Exam\QuestionRequest;
use App\Http\Requests\Exam\VersionRequest;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamQuestion;
use App\Models\PpdbExamVersion;
use App\Services\PpdbExamService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PpdbExamController extends Controller
{
    private function version(PpdbExamPackage $package, PpdbExamVersion $version): void
    {
        abort_unless($version->package_id === $package->id, 404);
    }

    private function question(PpdbExamVersion $version, PpdbExamQuestion $question): void
    {
        abort_unless($question->exam_version_id === $version->id, 404);
    }

    private function safely(callable $action): mixed
    {
        try {
            return $action();
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['exam' => 'Data berubah atau sedang digunakan. Muat ulang halaman dan coba lagi.']);
        }
    }

    public function index()
    {
        Gate::authorize('viewAny', PpdbExamPackage::class);
        $packages = PpdbExamPackage::withCount('versions')->with(['versions' => fn ($q) => $q->withCount('questions')->orderByDesc('version_number')])->orderBy('name')->paginate(15);

        return view('admin.exams.index', compact('packages'));
    }

    public function create()
    {
        Gate::authorize('create', PpdbExamPackage::class);

        return view('admin.exams.package-form');
    }

    public function store(PackageRequest $request, PpdbExamService $service)
    {
        Gate::authorize('create', PpdbExamPackage::class);
        if (! Schema::hasTable('ppdb_exam_package_requests')) {
            throw ValidationException::withMessages(['request_id' => 'Pembuatan paket belum tersedia sampai migration idempotensi diterapkan oleh pengelola.']);
        }
        $package = $this->safely(fn () => $service->createPackage($request->validated(), $request->user()->id));

        return redirect()->route('admin.exams.show', $package)->with('success', 'Paket berhasil dibuat.');
    }

    public function show(PpdbExamPackage $package)
    {
        Gate::authorize('view', $package);
        $package->load(['versions' => fn ($q) => $q->withCount('questions')->orderByDesc('version_number')]);

        return view('admin.exams.package', compact('package'));
    }

    public function edit(PpdbExamPackage $package)
    {
        Gate::authorize('update', $package);
        $fingerprint = app(PpdbExamService::class)->packageFingerprint($package);

        return view('admin.exams.package-form', compact('package', 'fingerprint'));
    }

    public function update(PackageRequest $request, PpdbExamPackage $package, PpdbExamService $service)
    {
        Gate::authorize('update', $package);
        $this->safely(fn () => $service->updatePackage($package, $request->validated()));

        return redirect()->route('admin.exams.show', $package)->with('success', 'Paket berhasil diperbarui.');
    }

    public function createVersion(VersionRequest $request, PpdbExamPackage $package, PpdbExamService $service)
    {
        Gate::authorize('create', PpdbExamVersion::class);
        $version = $this->safely(fn () => $service->createVersion($package, $request->validated()));

        return redirect()->route('admin.exams.versions.show', [$package, $version])->with('success', 'Versi draft berhasil dibuat.');
    }

    public function showVersion(PpdbExamPackage $package, PpdbExamVersion $version)
    {
        $this->version($package, $version);
        Gate::authorize('view', $version);
        $version->load(['questions' => fn ($q) => $q->orderBy('position')->with('options')]);
        $editable = Gate::allows('update', $version);
        $durationFingerprint = app(PpdbExamService::class)->durationFingerprint($version);
        $valid = true;
        try {
            $version->validateForPublication();
        } catch (ValidationException $e) {
            $valid = false;
        }

        return view('admin.exams.version', compact('package', 'version', 'editable', 'valid', 'durationFingerprint'));
    }

    public function updateDuration(Request $request, PpdbExamPackage $package, PpdbExamVersion $version, PpdbExamService $service)
    {
        $this->version($package, $version);
        Gate::authorize('update', $version);
        $data = $request->validate(['duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'], 'expected_duration_fingerprint' => ['required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/']], ['duration_minutes.required' => 'Durasi wajib diisi.', 'duration_minutes.integer' => 'Durasi harus berupa angka bulat.', 'duration_minutes.min' => 'Durasi harus lebih dari nol.', 'duration_minutes.max' => 'Durasi maksimal 1440 menit.', 'expected_duration_fingerprint.*' => 'Identitas formulir tidak valid. Muat ulang halaman.']);
        $this->safely(fn () => $service->duration($version, (int) $data['duration_minutes'], $data['expected_duration_fingerprint']));

        return back()->with('success', 'Durasi diperbarui.');
    }

    public function createQuestion(PpdbExamPackage $package, PpdbExamVersion $version)
    {
        $this->version($package, $version);
        Gate::authorize('create', [PpdbExamQuestion::class, $version]);

        return view('admin.exams.question-form', compact('package', 'version'));
    }

    public function storeQuestion(QuestionRequest $request, PpdbExamPackage $package, PpdbExamVersion $version, PpdbExamService $service)
    {
        $this->version($package, $version);
        Gate::authorize('create', [PpdbExamQuestion::class, $version]);
        $this->safely(fn () => $service->saveQuestion($version, null, $request->validated()));

        return redirect()->route('admin.exams.versions.show', [$package, $version])->with('success', 'Soal berhasil ditambahkan.');
    }

    public function editQuestion(PpdbExamPackage $package, PpdbExamVersion $version, PpdbExamQuestion $question)
    {
        $this->version($package, $version);
        $this->question($version, $question);
        Gate::authorize('update', $question);
        $question->load('options');
        $fingerprint = app(PpdbExamService::class)->questionFingerprint($question);

        return view('admin.exams.question-form', compact('package', 'version', 'question', 'fingerprint'));
    }

    public function updateQuestion(QuestionRequest $request, PpdbExamPackage $package, PpdbExamVersion $version, PpdbExamQuestion $question, PpdbExamService $service)
    {
        $this->version($package, $version);
        $this->question($version, $question);
        Gate::authorize('update', $question);
        $this->safely(fn () => $service->saveQuestion($version, $question, $request->validated()));

        return redirect()->route('admin.exams.versions.show', [$package, $version])->with('success', 'Soal berhasil diperbarui.');
    }

    public function deleteQuestion(PpdbExamPackage $package, PpdbExamVersion $version, PpdbExamQuestion $question, PpdbExamService $service)
    {
        $this->version($package, $version);
        $this->question($version, $question);
        Gate::authorize('delete', $question);
        $this->safely(fn () => $service->deleteQuestion($version, $question));

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function publish(PpdbExamPackage $package, PpdbExamVersion $version, PpdbExamService $service)
    {
        $this->version($package, $version);
        Gate::authorize('publish', $version);
        $this->safely(fn () => $service->publish($version));

        return back()->with('success', 'Versi tes berhasil diterbitkan.');
    }
}
