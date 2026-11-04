<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\UserRequest;
use App\Models\User;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->get('role');
        $search = $request->get('search');

        $users = User::when(in_array($request->query('active'), ['0', '1'], true), fn ($q) => $q->where('is_active', $request->query('active')))
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'is_active' => $request->boolean('is_active'),
            ]);

            return redirect()->route('admin.users.index')
                ->with('success', 'Akun pengguna berhasil dibuat.');

        }, null, $request, 'store');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request, $user) {

            $validated = $request->validated();

            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_active' => $request->boolean('is_active'),
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            return redirect()->route('admin.users.index')
                ->with('success', 'Akun pengguna berhasil diperbarui.');

        }, $user, $request, 'update');
    }

    public function destroy(User $user): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($user) {

            if ($user->id === auth()->id()) {
                return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            }

            if ($user->student()->exists() || $user->ppdbRegistration()->exists()) {
                return back()->with('error', 'Akun siswa/pendaftar ini memiliki riwayat data akademik dan tidak dapat dihapus.');
            }

            $user->delete();

            return redirect()->route('admin.users.index')
                ->with('success', 'Akun pengguna berhasil dihapus.');

        }, $user, null, 'destroy');
    }
}
