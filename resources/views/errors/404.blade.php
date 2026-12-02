<!DOCTYPE html>
<html>
<head>
    <title>404 Not Found</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .error-code { font-size: 48px; color: #d32f2f; }
        .error-message { font-size: 24px; color: #333; margin: 20px 0; }
        .trace { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .trace pre { margin: 0; white-space: pre-wrap; word-wrap: break-word; }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-code">404</div>
        <div class="error-message">Page Not Found</div>
        
        @if(config('app.debug'))
            <div class="trace">
                <h3>Stack Trace:</h3>
                <pre>{{ $trace ?? 'No stack trace available' }}</pre>
            </div>
            
            @if(isset($message) && $message)
                <div style="margin-top: 20px; color: #666;">
                    <strong>Error Message:</strong>
                    <p>{{ $message }}</p>
                </div>
            @endif
        @endif
    </div>
</body>
</html>