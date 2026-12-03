<?php

declare(strict_types=1);

namespace App\Http\Errors;

use App\Shared\CorrelationId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SafeExceptionReporter
{
    public static function report(Throwable $exception): void
    {
        $request = app()->bound('request') ? app('request') : null;
        $id = $request instanceof Request ? $request->attributes->get(CorrelationId::class) : null;
        // Never record raw exception messages, stack traces, SQL, URLs, headers or payloads here.
        Log::channel('foundation_errors')->error('application.exception', [
            'exception_class' => $exception::class,
            'correlation_id' => $id instanceof CorrelationId ? $id->value : null,
        ]);
    }
}
