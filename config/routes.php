<?php

declare(strict_types=1);

use App\Controller\Admin\CronRunController;
use App\Controller\Admin\ForkliftAdminController;
use App\Controller\Admin\ReportController;
use App\Controller\Admin\UserAdminController;
use App\Controller\Api\AvailabilityController;
use App\Controller\Api\FaultApiController;
use App\Controller\Api\MeController;
use App\Controller\Api\ReservationApiController;
use App\Controller\AuthController;
use App\Controller\DashboardController;
use App\Controller\FaultController;
use App\Controller\FaultPhotoController;
use App\Controller\ForkliftController;
use App\Controller\HealthController;
use App\Controller\HomeController;
use App\Controller\InspectionController;
use App\Controller\LocaleController;
use App\Controller\PasswordResetController;
use App\Controller\ReservationController;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\GuestMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Router\Router;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/health', [HealthController::class, 'show']);
    $router->get('/lang/{locale:pl|en}', [LocaleController::class, 'switch']);

    // Tylko dla niezalogowanych.
    $router->group('', [GuestMiddleware::class], static function (Router $guest): void {
        $guest->get('/login', [AuthController::class, 'showLogin']);
        $guest->post('/login', [AuthController::class, 'login']);
        $guest->get('/forgot-password', [PasswordResetController::class, 'showRequestForm']);
        $guest->post('/forgot-password', [PasswordResetController::class, 'sendLink']);
        $guest->get('/reset-password', [PasswordResetController::class, 'showResetForm']);
        $guest->post('/reset-password', [PasswordResetController::class, 'reset']);
    });

    // Tylko dla zalogowanych (każda rola).
    $router->group('', [AuthMiddleware::class], static function (Router $auth): void {
        $auth->post('/logout', [AuthController::class, 'logout']);
        $auth->get('/dashboard', [DashboardController::class, 'index']);
        $auth->get('/forklifts', [ForkliftController::class, 'index']);
        $auth->get('/forklifts/{id}', [ForkliftController::class, 'show']);
        $auth->get('/reservations', [ReservationController::class, 'index']);
        $auth->post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
        $auth->get('/reservations/{id}/inspection', [InspectionController::class, 'show']);
        $auth->post('/reservations/{id}/inspection', [InspectionController::class, 'store'], [RoleMiddleware::class . ':OPERATOR']);

        $auth->get('/faults', [FaultController::class, 'index']);
        $auth->get('/faults/new', [FaultController::class, 'create'], [RoleMiddleware::class . ':OPERATOR']);
        $auth->post('/faults', [FaultController::class, 'store'], [RoleMiddleware::class . ':OPERATOR']);
        $auth->get('/faults/{id}', [FaultController::class, 'show']);
        $auth->get('/fault-photos/{id}', [FaultPhotoController::class, 'show']);

        $auth->get('/api/me', [MeController::class, 'show']);
        $auth->get('/api/forklifts/{id}/availability', [AvailabilityController::class, 'show']);
        // Rezerwuje tylko operator; kierownik dostaje 403 także przy ręcznym wywołaniu API.
        $auth->post('/api/reservations', [ReservationApiController::class, 'store'], [RoleMiddleware::class . ':OPERATOR']);
        $auth->post('/api/faults/{id}/status', [FaultApiController::class, 'changeStatus'], [RoleMiddleware::class . ':ADMIN']);

        // Panel kierownika. Rola jest sprawdzana w backendzie, nie tylko przez ukrycie linków.
        $auth->group('/admin', [RoleMiddleware::class . ':ADMIN'], static function (Router $admin): void {
            $admin->get('/forklifts/new', [ForkliftAdminController::class, 'create']);
            $admin->post('/forklifts', [ForkliftAdminController::class, 'store']);
            $admin->get('/forklifts/{id}/edit', [ForkliftAdminController::class, 'edit']);
            $admin->post('/forklifts/{id}', [ForkliftAdminController::class, 'update']);
            $admin->get('/forklifts/{id}/udt', [ForkliftAdminController::class, 'inspections']);
            $admin->post('/forklifts/{id}/udt', [ForkliftAdminController::class, 'storeInspection']);

            $admin->get('/users', [UserAdminController::class, 'index']);
            $admin->get('/users/new', [UserAdminController::class, 'create']);
            $admin->post('/users', [UserAdminController::class, 'store']);
            $admin->post('/users/{id}/toggle-active', [UserAdminController::class, 'toggleActive']);

            $admin->get('/cron-runs', [CronRunController::class, 'index']);
            $admin->post('/cron-runs/{job:[a-z-]+}/run', [CronRunController::class, 'run']);

            $admin->get('/reports', [ReportController::class, 'index']);
            // Wyrażenie regularne w trasie: rok z 4 cyfr, miesiąc 01–12. Inne wartości dają 404.
            $admin->get('/reports/{year:\d{4}}/{month:0[1-9]|1[0-2]}', [ReportController::class, 'monthly']);
        });
    });
};
