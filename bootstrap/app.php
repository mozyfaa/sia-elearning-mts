<?php

use App\Enums\UserRole;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\StudentActiveMiddleware;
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
            UserRole::SUPERADMIN, UserRole::ADMIN => 'admin.dashboard',
            UserRole::GURU => 'guru.dashboard',
            UserRole::SISWA => 'siswa.dashboard',
        }));
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'student.active' => StudentActiveMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
