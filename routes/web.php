<?php

use App\Http\Controllers\Public\AccountController;
use App\Http\Controllers\Public\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Public\Auth\RegisteredUserController;
use App\Http\Controllers\Public\RaffleController;
use App\Http\Controllers\RafflePrizeImageController;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$publicHost = parse_url((string) config('app.public_url'), PHP_URL_HOST);

$publicBoundaryProbePayload = function (Request $request): array {
    $user = Auth::guard('web')->user();

    return [
        'boundary' => $request->attributes->get('identity_boundary'),
        'guard' => 'web',
        'authenticated' => Auth::guard('web')->check(),
        'via_remember' => Auth::guard('web')->viaRemember(),
        'session_cookie' => config('session.cookie'),
        'user_id' => $user?->getAuthIdentifier(),
        'user_type' => $user ? class_basename($user) : null,
    ];
};

$registerPublicCatalogRoutes = function (): void {
    Route::get('/', [RaffleController::class, 'index'])->name('public.home');
    Route::get('/raffles/{raffle}', [RaffleController::class, 'show'])
        ->whereNumber('raffle')
        ->name('public.raffles.show');
    Route::get('/raffles/{raffle}/prize/image', [RafflePrizeImageController::class, 'show'])
        ->whereNumber('raffle')->name('public.raffles.prize.image');
    Route::post('/raffles/{raffle}/participation', [RaffleController::class, 'storeParticipation'])
        ->whereNumber('raffle')
        ->name('public.raffles.participation.store');
};

$registerPublicAccountRoutes = function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/register', [RegisteredUserController::class, 'create'])->name('public.register');
        Route::post('/register', [RegisteredUserController::class, 'store'])->name('public.register.store');
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('public.login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('public.login.store');
    });

    Route::middleware('auth:web')->group(function (): void {
        Route::get('/account', [AccountController::class, 'show'])->name('public.account');
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('public.logout');
    });
};

if (is_string($publicHost) && $publicHost !== '') {
    Route::domain($publicHost)->group(function () use ($publicBoundaryProbePayload, $registerPublicAccountRoutes, $registerPublicCatalogRoutes): void {
        $registerPublicCatalogRoutes();
        $registerPublicAccountRoutes();

        Route::get('/_test/auth/public/login/{user}', function (Request $request, User $user) use ($publicBoundaryProbePayload): JsonResponse {
            abort_unless(app()->runningInConsole(), 404);

            Auth::guard('web')->login($user, $request->boolean('remember'));

            return response()->json($publicBoundaryProbePayload($request));
        });

        Route::get('/_test/auth/probe', function (Request $request) use ($publicBoundaryProbePayload): JsonResponse {
            abort_unless(app()->runningInConsole(), 404);

            return response()->json($publicBoundaryProbePayload($request));
        });
    });
} else {
    $registerPublicCatalogRoutes();
    $registerPublicAccountRoutes();
}
