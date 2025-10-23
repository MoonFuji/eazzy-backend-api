<?php

namespace App\Exceptions;

use App\Services\LoggingService;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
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
            // Log all exceptions
            LoggingService::logException($e);
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $e)
    {
        // Log the exception with request context
        LoggingService::logException($e, [
            'request_id' => $request->header('X-Request-ID', uniqid()),
            'user_id' => auth()->id(),
        ]);

        // Handle API requests differently
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * Handle API exceptions
     */
    private function handleApiException(Request $request, Throwable $e)
    {
        $statusCode = 500;
        $message = 'Internal Server Error';

        if ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            $message = $e->getMessage();
        }

        // Don't expose sensitive error details in production
        if (!config('app.debug')) {
            $message = match ($statusCode) {
                404 => 'Not Found',
                403 => 'Forbidden',
                401 => 'Unauthorized',
                422 => 'Validation Error',
                default => 'Internal Server Error',
            };
        }

        $response = [
            'message' => $message,
            'status' => $statusCode,
        ];

        // Include error details in debug mode
        if (config('app.debug')) {
            $response['error'] = [
                'type' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ];
        }

        return response()->json($response, $statusCode);
    }
}
