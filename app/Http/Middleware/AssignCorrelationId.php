<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Shared\CorrelationId;
use Closure;
use Illuminate\Http\Request;
use Modules\Platform\PublicApi\CorrelationIdGenerator;
use Symfony\Component\HttpFoundation\Response;

final class AssignCorrelationId
{
    public function __construct(private readonly CorrelationIdGenerator $generator) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $this->generator->generate();
        $request->attributes->set(CorrelationId::class, $id);
        $response = $next($request);
        $response->headers->set('X-Correlation-ID', $id->value);

        return $response;
    }
}
