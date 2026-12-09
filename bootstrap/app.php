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
    ->withMiddleware(function (Middleware $middleware) {
        // Percaya pada ngrok/hosting agar alamat https terbaca dengan benar
        $middleware->trustProxies(at: '*');

        // Nama pendek untuk middleware pembatas peran
        $middleware->alias([
            'peran' => \App\Http\Middleware\CekPeran::class,
        ]);

        // Pengguna yang sudah login dan membuka /login diarahkan ke berandanya
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->peran . '.beranda'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();