<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    protected function shouldReturnJson($request, Throwable $e)
    {
        return $request->is('api', 'api/*') || parent::shouldReturnJson($request, $e);
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->is('api', 'api/*') && $exception->getMessage() === 'Unauthenticated.') {
            return response()->json(['message' => __('api.unauthenticated')], 401);
        }

        return parent::unauthenticated($request, $exception);
    }

    protected function prepareJsonResponse($request, Throwable $e): JsonResponse
    {
        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

        if ($request->is('api', 'api/*') && $status >= 500 && $status < 600) {
            return response()->json([
                'status' => false,
                'message' => __('api.server_error'),
            ], $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []);
        }

        return parent::prepareJsonResponse($request, $e);
    }

    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
