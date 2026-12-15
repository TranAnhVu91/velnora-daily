<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['active.user' => EnsureActiveUser::class, 'admin.access' => EnsureAdminAccess::class, 'admin.permission' => EnsureAdminPermission::class]);
        $middleware->append(SecurityHeaders::class);
        // API không redirect về trang login web (tránh 500 khi thiếu Accept: application/json).
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
        // Rate limit toàn API (limiter 'api' định nghĩa ở AppServiceProvider).
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Chuẩn lỗi API thống nhất: {success:false, message, errors}.
        // Không lộ stack trace/SQL/secret ra response (chi tiết chỉ vào log).
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null; // web giữ nguyên hành vi mặc định
            }

            return match (true) {
                $e instanceof ValidationException => ApiResponse::error(
                    'Dữ liệu không hợp lệ.', 422, $e->errors()
                ),
                $e instanceof AuthenticationException => ApiResponse::error(
                    'Bạn cần đăng nhập để thực hiện thao tác này.', 401
                ),
                $e instanceof AuthorizationException => ApiResponse::error(
                    'Bạn không có quyền thực hiện thao tác này.', 403
                ),
                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => ApiResponse::error(
                    'Không tìm thấy tài nguyên yêu cầu.', 404
                ),
                $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                    'Phương thức không được hỗ trợ cho endpoint này.', 405
                ),
                $e instanceof TooManyRequestsHttpException => ApiResponse::error(
                    'Bạn thao tác quá nhanh, vui lòng thử lại sau.', 429
                ),
                // Laravel chuyển Authorization/ModelNotFound thành HttpException trước khi render:
                // chuẩn hóa message tiếng Việt theo status, không lộ message nội bộ.
                $e instanceof HttpExceptionInterface => ApiResponse::error(
                    match ($e->getStatusCode()) {
                        401 => 'Bạn cần đăng nhập để thực hiện thao tác này.',
                        403 => 'Bạn không có quyền thực hiện thao tác này.',
                        404 => 'Không tìm thấy tài nguyên yêu cầu.',
                        405 => 'Phương thức không được hỗ trợ cho endpoint này.',
                        429 => 'Bạn thao tác quá nhanh, vui lòng thử lại sau.',
                        default => $e->getStatusCode() < 500 ? 'Yêu cầu không hợp lệ.' : 'Đã xảy ra lỗi hệ thống, vui lòng thử lại sau.',
                    },
                    $e->getStatusCode()
                ),
                default => ApiResponse::error('Đã xảy ra lỗi hệ thống, vui lòng thử lại sau.', 500),
            };
        });
    })->create();
