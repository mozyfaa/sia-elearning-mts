<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpFoundation\Response;

class IndonesianAuthMessages
{
    public function handle(Request $request, Closure $next): Response
    {
        // The existing FormRequests live outside this stage's scope.
        Lang::addLines([
            'auth.failed' => 'Email atau kata sandi tidak sesuai.',
            'auth.password' => 'Kata sandi tidak sesuai.',
            'auth.throttle' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam :seconds detik.',
            'passwords.reset' => 'Kata sandi Anda telah diatur ulang.',
            'passwords.sent' => 'Tautan pengaturan ulang kata sandi telah dikirim ke email Anda.',
            'passwords.throttled' => 'Silakan tunggu sebelum mencoba lagi.',
            'passwords.token' => 'Token pengaturan ulang kata sandi tidak valid.',
            'passwords.user' => 'Kami tidak menemukan pengguna dengan email tersebut.',
            'validation.required' => ':attribute wajib diisi.',
            'validation.string' => ':attribute harus berupa teks.',
            'validation.email' => ':attribute harus berupa alamat email yang valid.',
            'validation.confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'validation.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'validation.lowercase' => ':attribute harus menggunakan huruf kecil.',
            'validation.unique' => ':attribute sudah digunakan.',
            'validation.min.string' => ':attribute minimal :min karakter.',
            'validation.max.string' => ':attribute maksimal :max karakter.',
            'validation.password.letters' => ':attribute harus mengandung huruf.',
            'validation.password.mixed' => ':attribute harus mengandung huruf besar dan kecil.',
            'validation.password.numbers' => ':attribute harus mengandung angka.',
            'validation.password.symbols' => ':attribute harus mengandung simbol.',
            'validation.password.uncompromised' => ':attribute telah muncul dalam kebocoran data. Pilih kata sandi lain.',
            'validation.attributes.name' => 'nama',
            'validation.attributes.email' => 'email',
            'validation.attributes.password' => 'kata sandi',
            'validation.attributes.current_password' => 'kata sandi saat ini',
            '*.Profile' => 'Profil',
            '*.Log Out' => 'Keluar',
            '*.Dashboard' => 'Dasbor',
        ], app()->getLocale());

        return $next($request);
    }
}
