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
        $api = $request->is('api', 'api/*');

        if ($api && $status >= 500 && $status < 600) {
            return response()->json([
                'status' => false,
                'message' => __('api.server_error'),
            ], $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []);
        }

        $response = parent::prepareJsonResponse($request, $e);
        if ($api && app()->getLocale() === 'fa') {
            $key = match ($status) {
                401 => 'api.unauthenticated',
                403 => 'api.forbidden',
                404 => 'api.notFound',
                405 => 'api.methodNotAllowed',
                429 => 'api.tooManyRequests',
                default => null,
            };
            if ($key !== null) {
                $data = $response->getData(true);
                $data['message'] = __($key);
                $response->setData($data);
            }
        }

        return $response;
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
