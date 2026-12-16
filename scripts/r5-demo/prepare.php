<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbDocument;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamVersion;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppTariff;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ConvertRegistrationToStudent;
use App\Services\PpdbExamAssignmentService;
use App\Services\PpdbExamAttemptService;
use App\Services\PpdbExamRequirementService;
use App\Services\RecordSppPayment;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $exception): void {
    fwrite(STDERR, 'Penyiapan demo gagal: '.$exception->getMessage()."\n");
    exit(1);
});
$cfg = config('database.connections.mysql');
$dbName = getenv('R5_DEMO_DATABASE') ?: '';
$owner = getenv('R5_DEMO_OWNER') ?: '';
$password = getenv('R5_DEMO_PASSWORD') ?: '';
$storage = realpath(storage_path('app/private'));
$allowedStorage = realpath(getenv('R5_DEMO_STORAGE') ?: '');
$temp = realpath(sys_get_temp_dir());
if (! $app->environment('testing') || $app->configurationIsCached() || config('database.default') !== 'mysql'
    || ($cfg['host'] ?? '') !== '127.0.0.1' || (string) ($cfg['port'] ?? '') !== '3306'
    || ! empty($cfg['url']) || ($cfg['database'] ?? '') !== $dbName
    || ! preg_match('/^sia_r5_demo_[a-f0-9]{12}$/D', $dbName)
    || strlen($owner) < 24 || strlen($password) < 12 || ! $storage || ! $allowedStorage || ! $temp
    || strcasecmp($storage, $allowedStorage) !== 0
    || ! str_starts_with(strtolower($storage), strtolower($temp.DIRECTORY_SEPARATOR))) {
    fwrite(STDERR, "Guard demo menolak konfigurasi. Tidak ada mutasi.\n");
    exit(4);
}

$creating = in_array('--create', $argv, true);
if ($creating) {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', $cfg['username'], $cfg['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE `'.$dbName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `'.$dbName.'`');
    $pdo->exec('CREATE TABLE r5_demo_owner (owner_hash CHAR(64) NOT NULL)');
    $stmt = $pdo->prepare('INSERT INTO r5_demo_owner (owner_hash) VALUES (?)');
    $stmt->execute([hash('sha256', $owner)]);
}
$connection = DB::connection();
if ($connection->getDatabaseName() !== $dbName || DB::selectOne('SELECT DATABASE() AS name')->name !== $dbName
    || (int) DB::selectOne('SELECT @@foreign_key_checks AS enabled')->enabled !== 1
    || ! $connection->getSchemaBuilder()->hasTable('r5_demo_owner')
    || ! hash_equals(hash('sha256', $owner), (string) DB::table('r5_demo_owner')->value('owner_hash'))) {
    fwrite(STDERR, "Kepemilikan database demo tidak terbukti.\n");
    exit(5);
}
if ($creating) {
    Artisan::call('migrate', ['--force' => true]);
}
if (! $connection->getSchemaBuilder()->hasTable('users') || ! $connection->getSchemaBuilder()->hasTable('ppdb_exam_requirements')) {
    throw new RuntimeException('Schema demo belum tersedia.');
}

function verifyDemo(): array
{
    $counts = [];
    foreach (['users', 'ppdb_registrations', 'ppdb_documents', 'ppdb_exam_packages', 'ppdb_exam_versions', 'ppdb_exam_assignments', 'ppdb_exam_attempts', 'ppdb_exam_requirements', 'students', 'spp_bills', 'spp_payments'] as $table) {
        $counts[$table] = DB::table($table)->count();
    }
    $expected = ['users' => 9, 'ppdb_registrations' => 6, 'ppdb_documents' => 25, 'ppdb_exam_packages' => 1, 'ppdb_exam_versions' => 1, 'ppdb_exam_assignments' => 2, 'ppdb_exam_attempts' => 1, 'ppdb_exam_requirements' => 2, 'students' => 1, 'spp_bills' => 12, 'spp_payments' => 1];
    $files = PpdbDocument::all()->every(fn ($doc) => Storage::disk('local')->exists($doc->file_path));
    $status = DB::table('ppdb_registrations')->where('registration_number', 'R5-DEMO-006')->value('status');
    $states = DB::table('ppdb_registrations')->orderBy('registration_number')->pluck('status')->all();
    $assignmentStates = DB::table('ppdb_exam_assignments')->join('ppdb_registrations', 'ppdb_registrations.id', '=', 'ppdb_exam_assignments.ppdb_registration_id')->orderBy('ppdb_registrations.registration_number')->pluck('ppdb_registrations.registration_number')->all();
    $attempt = DB::table('ppdb_exam_attempts')->first();
    $payment = DB::table('spp_payments')->first();
    $invariants = $states === ['pending_documents', 'waiting_verification', 'revision', 'waiting_verification', 'waiting_verification', 'accepted']
        && $assignmentStates === ['R5-DEMO-004', 'R5-DEMO-005']
        && $attempt && $attempt->status === 'submitted' && (float) $attempt->score === 100.0
        && DB::table('ppdb_exam_requirements')->where('is_enabled', true)->count() === 1
        && DB::table('ppdb_exam_requirements')->where('is_enabled', false)->count() === 1
        && DB::table('ppdb_exam_questions')->count() === 1 && DB::table('ppdb_exam_options')->count() === 4
        && DB::table('ppdb_exam_options')->where('is_correct', true)->count() === 1
        && (int) DB::table('spp_bills')->sum('amount') === 1500000
        && DB::table('spp_bills')->where('status', 'paid')->count() === 1
        && DB::table('spp_bills')->where('status', 'unpaid')->count() === 11
        && $payment && (int) $payment->total_amount === 125000 && $payment->voided_at === null
        && DB::table('spp_bills')->where('spp_payment_id', $payment->id)->count() === 1
        && DB::table('students')->join('ppdb_registrations', 'ppdb_registrations.id', '=', 'students.ppdb_registration_id')->where('ppdb_registrations.registration_number', 'R5-DEMO-006')->count() === 1;
    if ($counts !== $expected || ! $files || $status !== 'accepted' || ! $invariants) {
        throw new RuntimeException('Fixture sudah berubah atau tidak lengkap; buat database demo baru untuk pengulangan.');
    }

    return ['database' => DB::connection()->getDatabaseName(), 'counts' => $counts, 'private_files' => $files, 'accepted_status' => $status, 'invariants' => $invariants];
}

if (User::where('email', 'superadmin@r5-demo.invalid')->exists()) {
    echo json_encode(['result' => 'unchanged', ...verifyDemo()], JSON_PRETTY_PRINT).PHP_EOL;
    exit;
}
foreach (['users', 'academic_years', 'ppdb_registrations', 'ppdb_exam_packages'] as $table) {
    if (DB::table($table)->exists()) {
        throw new RuntimeException('Database demo tidak kosong; tidak melakukan perubahan.');
    }
}

DB::transaction(function () use ($password) {
    $users = [];
    foreach (['superadmin' => UserRole::SUPERADMIN, 'admin' => UserRole::ADMIN, 'guru' => UserRole::GURU] as $name => $role) {
        $users[$name] = User::create(['name' => 'Demo '.ucfirst($name), 'email' => $name.'@r5-demo.invalid', 'password' => $password, 'role' => $role, 'is_active' => true]);
    }
    Teacher::create(['user_id' => $users['guru']->id, 'subject' => 'Demo', 'position' => 'Guru', 'show_on_profile' => false]);
    $startYear = now()->month >= 7 ? now()->year : now()->year - 1;
    $year = AcademicYear::create(['name' => 'Demo '.$startYear.'/'.($startYear + 1), 'start_date' => $startYear.'-07-01', 'end_date' => ($startYear + 1).'-06-30', 'is_active' => true]);
    $wave = PpdbWave::create(['academic_year_id' => $year->id, 'name' => 'Gelombang Demo', 'start_date' => today()->subMonth(), 'end_date' => today()->addMonths(2), 'is_active' => true]);
    $optional = PpdbTrack::create(['name' => 'Demo Opsional', 'code' => 'R5OPT', 'requires_kip' => false]);
    $required = PpdbTrack::create(['name' => 'Demo Wajib', 'code' => 'R5REQ', 'requires_kip' => false]);
    $class = Classroom::create(['academic_year_id' => $year->id, 'name' => 'VII Demo', 'grade_level' => 7, 'capacity' => 40, 'homeroom_teacher_id' => $users['guru']->id]);
    foreach ([$optional, $required] as $track) {
        PpdbQuota::create(['ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id, 'quota' => 30]);
        SppTariff::create(['academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id, 'amount_per_month' => 125000]);
    }
    $package = PpdbExamPackage::create(['name' => 'Tes Seleksi Demo R5', 'description' => 'Data sintetis untuk demonstrasi']);
    $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
    $question = $version->questions()->create(['position' => 1, 'question_text' => 'Berapakah satu ditambah satu?']);
    foreach (['A' => 'Dua', 'B' => 'Tiga', 'C' => 'Empat', 'D' => 'Lima'] as $code => $text) {
        $question->options()->create(['option_code' => $code, 'option_text' => $text, 'is_correct' => $code === 'A']);
    }
    $version->update(['status' => 'published']);
    $requirements = app(PpdbExamRequirementService::class);
    $oldTime = Carbon::now()->subDays(3);
    Carbon::setTestNow($oldTime);
    $active = $requirements->create($users['superadmin'], ['academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $required->id, 'exam_version_id' => $version->id, 'effective_from' => today()->addDay()->toDateString()]);
    $requirements->setEnabled($users['superadmin'], $active, true);
    Carbon::setTestNow();
    $requirements->create($users['superadmin'], ['academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $optional->id, 'exam_version_id' => $version->id, 'effective_from' => today()->addDay()->toDateString()]);
    $registrations = [];
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/a1sAAAAASUVORK5CYII=', true);
    for ($i = 1; $i <= 6; $i++) {
        $user = User::create(['name' => 'Pendaftar Demo '.$i, 'email' => 'siswa'.$i.'@r5-demo.invalid', 'password' => $password, 'role' => UserRole::SISWA, 'is_active' => true]);
        $track = in_array($i, [4, 5], true) ? $required : $optional;
        $status = $i === 1 ? 'pending_documents' : ($i === 3 ? 'revision' : 'waiting_verification');
        $reg = PpdbRegistration::create(['user_id' => $user->id, 'registration_number' => 'R5-DEMO-'.sprintf('%03d', $i), 'academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id, 'full_name' => 'Pendaftar Demo '.$i, 'nisn' => sprintf('91%08d', $i), 'nik' => '9999000000000001', 'family_card_number' => '9999000000000002', 'gender' => 'P', 'birth_place' => 'Kota Demo', 'birth_date' => '2013-01-01', 'address' => 'Alamat Sintetis', 'phone' => '081234567890', 'previous_school' => 'MI Demo', 'graduation_year' => 2024, 'father_name' => 'Ayah Demo', 'father_job' => 'Wiraswasta', 'mother_name' => 'Ibu Demo', 'mother_job' => 'Wiraswasta', 'guardian_phone' => '081234567890', 'status' => $status, 'submitted_at' => $i === 1 ? null : now()]);
        if ($i !== 1) {
            foreach ($reg->getRequiredDocumentTypes() as $index => $type) {
                $path = 'ppdb_documents/'.$reg->id.'/'.$type->value.'.png';
                if (! Storage::disk('local')->put($path, $png)) {
                    throw new RuntimeException('Berkas sintetis gagal disimpan.');
                }
                PpdbDocument::create(['ppdb_registration_id' => $reg->id, 'type' => $type, 'file_path' => $path, 'original_name' => 'demo.png', 'status' => $i === 3 && $index === 0 ? 'rejected' : 'approved', 'note' => $i === 3 && $index === 0 ? 'Mohon unggah ulang dokumen demo.' : null]);
            }
        }
        $registrations[$i] = $reg;
    }
    $assign = app(PpdbExamAssignmentService::class);
    $assign->assign($users['admin'], $registrations[4], $package, $version);
    $final = $assign->assign($users['admin'], $registrations[5], $package, $version);
    $attempts = app(PpdbExamAttemptService::class);
    $attempts->start($final);
    $option = $question->options()->where('option_code', 'A')->firstOrFail();
    $attempts->save($final, $question->id, $option->id, 0);
    $attempts->submit($final);
    $reg = $registrations[6]->fresh(['track', 'documents']);
    $student = app(ConvertRegistrationToStudent::class)->convert($reg, $class->id, $users['admin'], ConvertRegistrationToStudent::version($reg));
    $bill = $student->sppBills()->orderBy('id')->firstOrFail();
    app(RecordSppPayment::class)->record(['student_id' => $student->id, 'bill_ids' => [$bill->id], 'method' => 'cash', 'paid_at' => today()->toDateString()], $users['admin']->id);
}, 3);

echo json_encode(['result' => 'created', ...verifyDemo()], JSON_PRETTY_PRINT).PHP_EOL;
