<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Error - Eazzy Backend</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }
        
        .error-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            margin: 1rem;
        }
        
        .error-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .error-code {
            font-size: 4rem;
            font-weight: bold;
            color: #e74c3c;
            margin-bottom: 0.5rem;
        }
        
        .error-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        
        .error-message {
            background: #f8f9fa;
            border-left: 4px solid #e74c3c;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 0.9rem;
            white-space: pre-wrap;
            overflow-x: auto;
        }
        
        .error-stack {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 0.8rem;
            white-space: pre-wrap;
            overflow-x: auto;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .error-actions {
            text-align: center;
            margin-top: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 0 0.5rem;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #2980b9;
        }
        
        .btn-secondary {
            background: #95a5a6;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 1rem;
            margin: 1rem 0;
            font-size: 0.9rem;
        }
        
        .debug-info h4 {
            color: #495057;
            margin-bottom: 0.5rem;
        }
        
        .debug-info p {
            margin: 0.25rem 0;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-header">
            <div class="error-code">500</div>
            <div class="error-title">Server Error</div>
        </div>
        
        @if($exception)
            <div class="error-message">
                <strong>Error:</strong> {{ $exception->getMessage() }}
            </div>
            
            @if(config('app.debug'))
                <div class="debug-info">
                    <h4>Debug Information</h4>
                    <p><strong>File:</strong> {{ $exception->getFile() }}</p>
                    <p><strong>Line:</strong> {{ $exception->getLine() }}</p>
                    <p><strong>Time:</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
                    <p><strong>Environment:</strong> {{ app()->environment() }}</p>
                </div>
                
                <div class="error-stack">
                    {{ $exception->getTraceAsString() }}
                </div>
            @endif
        @else
            <div class="error-message">
                An unexpected error occurred. Please try again later.
            </div>
        @endif
        
        <div class="error-actions">
            <a href="{{ url()->previous() }}" class="btn btn-secondary">Go Back</a>
            <a href="{{ url('/') }}" class="btn">Home</a>
        </div>
    </div>
</body>
</html>