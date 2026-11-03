<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn (Request $request) => route(match ($request->user()->role) {
            \App\Enums\UserRole::SUPERADMIN, \App\Enums\UserRole::ADMIN => 'admin.dashboard',
            \App\Enums\UserRole::GURU => 'guru.dashboard',
            \App\Enums\UserRole::SISWA => 'siswa.dashboard',
        }));
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'student.active' => \App\Http\Middleware\StudentActiveMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
