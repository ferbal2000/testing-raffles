<?php

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RaffleController;
use App\Http\Controllers\Admin\RaffleDrawController;
use App\Http\Controllers\RafflePrizeImageController;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$adminHost = parse_url((string) config('app.admin_url'), PHP_URL_HOST);

$adminBoundaryProbePayload = function (Request $request): array {
    $user = Auth::guard('admin')->user();

    return [
        'boundary' => $request->attributes->get('identity_boundary'),
        'guard' => 'admin',
        'authenticated' => Auth::guard('admin')->check(),
        'via_remember' => Auth::guard('admin')->viaRemember(),
        'session_cookie' => config('session.cookie'),
        'user_id' => $user?->getAuthIdentifier(),
        'user_type' => $user ? class_basename($user) : null,
    ];
};

$registerAuthenticatedRaffleRoutes = function (): void {
    Route::get('/raffles', [RaffleController::class, 'index'])->name('admin.raffles.index');
    Route::get('/raffles/create', [RaffleController::class, 'create'])->name('admin.raffles.create');
    Route::get('/raffles/{raffle}/prize/image', [RafflePrizeImageController::class, 'admin'])->whereNumber('raffle')->name('admin.raffles.prize.image');
    Route::get('/raffles/{raffle}/edit', [RaffleController::class, 'edit'])->name('admin.raffles.edit');
    Route::get('/raffles/{raffle}/registrations', [RaffleController::class, 'registrations'])->whereNumber('raffle')->name('admin.raffles.registrations.index');
    Route::get('/raffles/{raffle}/draw', [RaffleDrawController::class, 'show'])->whereNumber('raffle')->name('admin.raffles.draw.show');
    Route::post('/raffles/{raffle}/draw', [RaffleDrawController::class, 'store'])->whereNumber('raffle')->name('admin.raffles.draw.store');
    Route::post('/raffles/{raffle}/registrations/{registration}/flag', [RaffleController::class, 'flagRegistration'])->whereNumber('raffle')->whereNumber('registration')->scopeBindings()->name('admin.raffles.registrations.flag');
    Route::post('/raffles/{raffle}/registrations/{registration}/cancel', [RaffleController::class, 'cancelRegistration'])->whereNumber('raffle')->whereNumber('registration')->scopeBindings()->name('admin.raffles.registrations.cancel');
    Route::post('/raffles/{raffle}/registrations/{registration}/restore', [RaffleController::class, 'restoreRegistration'])->whereNumber('raffle')->whereNumber('registration')->scopeBindings()->name('admin.raffles.registrations.restore');
    Route::post('/raffles', [RaffleController::class, 'store'])->name('admin.raffles.store');
    Route::patch('/raffles/{raffle}', [RaffleController::class, 'update'])->name('admin.raffles.update');
    Route::post('/raffles/{raffle}/publish', [RaffleController::class, 'publish'])->name('admin.raffles.publish');
    Route::post('/raffles/{raffle}/close', [RaffleController::class, 'close'])->whereNumber('raffle')->name('admin.raffles.close');
    Route::post('/raffles/{raffle}/participation/open', [RaffleController::class, 'openParticipation'])->name('admin.raffles.participation.open');
    Route::post('/raffles/{raffle}/participation/close', [RaffleController::class, 'closeParticipation'])->name('admin.raffles.participation.close');
};

$registerAuthenticatedProductRoutes = function (): void {
    Route::get('/products', [ProductController::class, 'index'])->name('admin.products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('admin.products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('admin.products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->whereNumber('product')->name('admin.products.edit');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->whereNumber('product')->name('admin.products.update');
    Route::get('/products/{product}/image', [ProductController::class, 'image'])->whereNumber('product')->name('admin.products.image.show');
};

if (is_string($adminHost) && $adminHost !== '') {
    Route::domain($adminHost)->group(function () use ($adminBoundaryProbePayload, $registerAuthenticatedRaffleRoutes, $registerAuthenticatedProductRoutes): void {
        Route::middleware('guest:admin')->group(function (): void {
            Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
            Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('admin.login.store');
        });

        Route::middleware('auth:admin')->group(function () use ($registerAuthenticatedRaffleRoutes, $registerAuthenticatedProductRoutes): void {
            Route::view('/', 'admin.home')->name('admin.home');
            $registerAuthenticatedRaffleRoutes();
            $registerAuthenticatedProductRoutes();
            Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');
        });

        Route::get('/_test/auth/admin/login/{admin}', function (Request $request, Admin $admin) use ($adminBoundaryProbePayload): JsonResponse {
            abort_unless(app()->runningInConsole(), 404);

            Auth::guard('admin')->login($admin, $request->boolean('remember'));

            return response()->json($adminBoundaryProbePayload($request));
        });

        Route::get('/_test/auth/probe', function (Request $request) use ($adminBoundaryProbePayload): JsonResponse {
            abort_unless(app()->runningInConsole(), 404);

            return response()->json($adminBoundaryProbePayload($request));
        });
    });
} else {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('admin.login.store');
    });

    Route::middleware('auth:admin')->group(function () use ($registerAuthenticatedRaffleRoutes, $registerAuthenticatedProductRoutes): void {
        Route::view('/', 'admin.home')->name('admin.home');
        $registerAuthenticatedRaffleRoutes();
        $registerAuthenticatedProductRoutes();
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');
    });
}
