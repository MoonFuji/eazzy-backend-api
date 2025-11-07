<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LoggingService
{
    /**
     * Log API requests with detailed information
     */
    public static function logApiRequest(Request $request, $response = null, $startTime = null)
    {
        $endTime = microtime(true);
        $duration = $startTime ? round(($endTime - $startTime) * 1000, 2) : null;

        $logData = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => Auth::id(),
            'duration_ms' => $duration,
            'status_code' => $response ? $response->getStatusCode() : null,
            'request_size' => strlen($request->getContent()),
            'response_size' => $response ? strlen($response->getContent()) : null,
        ];

        // Mask sensitive data
        $logData['headers'] = self::maskSensitiveHeaders($request->headers->all());
        $logData['body'] = self::maskSensitiveData($request->all());

        Log::channel('api')->info('API Request', $logData);
    }

    /**
     * Log authentication events
     */
    public static function logAuthEvent(string $event, array $data = [])
    {
        $logData = array_merge([
            'event' => $event,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->toISOString(),
        ], $data);

        Log::channel('auth')->info("Auth Event: {$event}", $logData);

        try {
            ActivityLog::create([
                'user_id'    => $data['user_id'] ?? Auth::id(),
                'action'     => $event,
                'metadata'   => $logData,
                'ip'         => $logData['ip'] ?? null,
                'user_agent' => $logData['user_agent'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // Intentionally swallow logging failures
        }
    }

    /**
     * Log security events
     */
    public static function logSecurityEvent(string $event, array $data = [])
    {
        $logData = array_merge([
            'event' => $event,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()->toISOString(),
        ], $data);

        Log::channel('security')->warning("Security Event: {$event}", $logData);

        try {
            ActivityLog::create([
                'user_id'    => $data['user_id'] ?? Auth::id(),
                'action'     => $event,
                'metadata'   => $logData,
                'ip'         => $logData['ip'] ?? null,
                'user_agent' => $logData['user_agent'] ?? null,
            ]);
        } catch (\Throwable $e) {
            // Intentionally swallow logging failures
        }
    }

    /**
     * Log performance metrics
     */
    public static function logPerformance(string $operation, float $duration, array $data = [])
    {
        $logData = array_merge([
            'operation' => $operation,
            'duration_ms' => round($duration * 1000, 2),
            'timestamp' => now()->toISOString(),
        ], $data);

        Log::channel('performance')->info("Performance: {$operation}", $logData);
    }

    /**
     * Log database queries (if needed)
     */
    public static function logDatabaseQuery(string $query, float $duration, array $bindings = [])
    {
        $logData = [
            'query' => $query,
            'duration_ms' => round($duration * 1000, 2),
            'bindings' => $bindings,
            'timestamp' => now()->toISOString(),
        ];

        Log::channel('performance')->debug('Database Query', $logData);
    }

    /**
     * Mask sensitive headers
     */
    private static function maskSensitiveHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'cookie', 'x-api-key'];

        foreach ($sensitiveHeaders as $header) {
            if (isset($headers[$header])) {
                $headers[$header] = ['***MASKED***'];
            }
        }

        return $headers;
    }

    /**
     * Mask sensitive data in request body
     */
    private static function maskSensitiveData(array $data): array
    {
        $sensitiveFields = ['password', 'password_confirmation', 'token', 'code'];

        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '***MASKED***';
            }
        }

        return $data;
    }

    /**
     * Log exceptions with context
     */
    public static function logException(\Throwable $exception, array $context = [])
    {
        $logData = array_merge([
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'user_id' => Auth::id(),
            'ip' => request()->ip(),
            'url' => request()->fullUrl(),
            'method' => request()->method(),
        ], $context);

        Log::error('Exception occurred', $logData);
    }
}
