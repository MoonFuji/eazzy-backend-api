<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\LoggingService;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequests
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        
        // Log the request
        LoggingService::logApiRequest($request, null, $startTime);
        
        // Process the request
        $response = $next($request);
        
        // Log the response
        LoggingService::logApiRequest($request, $response, $startTime);
        
        return $response;
    }
}
