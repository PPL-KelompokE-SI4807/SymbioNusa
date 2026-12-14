<?php

use App\Http\Middleware\EnsureCompanyVerified;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'company.verified' => EnsureCompanyVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // SYM-25: token CSRF basi di form masuk/keluar/sandi (tab lama, tombol Back, sesi berganti di tab lain)
        // tidak berakhir di halaman 419, tetapi kembali ke formnya dengan token baru dan pesan yang jelas.
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $e->getPrevious() instanceof TokenMismatchException || $request->expectsJson()) {
                return null;
            }

            $target = match ($request->route()?->getName()) {
                'login.store', 'login.demo', 'logout' => route('login'),
                'password.email' => route('password.request'),
                'password.store' => url()->previous(route('password.request')),
                default => null,
            };

            if ($target === null) {
                return null;
            }

            return redirect()->to($target)
                ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                ->with('session_expired', true);
        });
    })->create();
