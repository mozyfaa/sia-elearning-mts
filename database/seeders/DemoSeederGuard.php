<?php

namespace Database\Seeders;

use RuntimeException;

final class DemoSeederGuard
{
    public static function password(): string
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Seeder demo hanya diizinkan pada lingkungan local atau testing.');
        }

        $password = config('demo.seeder_password');
        if (! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException('Atur DEMO_SEEDER_PASSWORD minimal 12 karakter di lingkungan lokal.');
        }

        return $password;
    }
}
