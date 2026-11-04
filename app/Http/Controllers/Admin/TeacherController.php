<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\TeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use App\Services\MasterDataGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TeacherController extends Controller
{
    public function index()
    {
        return view('admin.teachers.index', ['teachers' => Teacher::with(['user', 'classroom'])->paginate(15)]);
    }

    public function create()
    {
        return view('admin.teachers.create', ['teacher' => new Teacher(['show_on_profile' => true]), 'users' => User::where('role', UserRole::GURU)->get()]);
    }

    public function edit(Teacher $teacher)
    {
        return view('admin.teachers.edit', ['teacher' => $teacher, 'users' => User::where('role', UserRole::GURU)->get()]);
    }

    public function store(TeacherRequest $request)
    {
        return MasterDataGuard::run(function () use ($request) {
            return $this->save($request, new Teacher);
        }, null, $request, 'store');
    }

    public function update(TeacherRequest $request, Teacher $teacher)
    {
        return MasterDataGuard::run(function () use ($request, $teacher) {
            return $this->save($request, $teacher);
        }, $teacher, $request, 'update');
    }

    private function save($request, $teacher)
    {
        $data = $request->safe()->except('photo');
        $data['show_on_profile'] = $request->boolean('show_on_profile');
        $path = null;
        try {
            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('teachers', 'public');
                $data['photo'] = $path;
            } $old = $teacher->photo;
            $teacher->fill($data)->save();
            if ($path && $old && preg_match('~^teachers/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~', $old)) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($old));
            }
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }throw $e;
        }

        return to_route('admin.teachers.index')->with('success', 'Profil guru berhasil disimpan.');
    }

    public function destroy(Teacher $teacher)
    {
        return MasterDataGuard::run(function () use ($teacher) {
            $photo = $teacher->photo;
            $teacher->delete();
            if ($photo && preg_match('~^teachers/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~', $photo)) {
                DB::afterCommit(function () use ($photo) {
                    if (! Teacher::where('photo', $photo)->exists()) {
                        Storage::disk('public')->delete($photo);
                    }
                });
            }

            return to_route('admin.teachers.index')->with('success', 'Profil guru dihapus. Akun guru dipertahankan.');
        }, $teacher, null, 'destroy');
    }
}
