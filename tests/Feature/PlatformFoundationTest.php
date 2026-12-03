<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Shared\ModuleRegistry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Modules\Platform\PublicApi\CorrelationIdGenerator;
use RuntimeException;
use Tests\TestCase;

final class PlatformFoundationTest extends TestCase
{
    public function test_platform_contract_is_registered(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        self::assertSame('Platform', $registry->ordered()[0]->name);
        $generator = $this->app->make(CorrelationIdGenerator::class);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $generator->generate()->value);
        self::assertNotSame($generator->generate()->value, $generator->generate()->value);
    }

    public function test_correlation_is_server_generated_and_unique(): void
    {
        $one = $this->get('/', ['X-Correlation-ID' => 'attacker-controlled'])->assertOk()->headers->get('X-Correlation-ID');
        $two = $this->get('/up')->assertOk()->headers->get('X-Correlation-ID');
        self::assertIsString($one);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $one);
        self::assertIsString($two);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $two);
        self::assertNotSame($one, $two);
    }

    public function test_json_not_found_and_method_headers(): void
    {
        $response = $this->getJson('/api/absent')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $response->assertJsonPath('error.correlation_id', $response->headers->get('X-Correlation-ID'));
        $this->postJson('/')->assertStatus(405)->assertHeader('Allow')->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED');
    }

    public function test_validation_does_not_echo_raw_values(): void
    {
        Route::get('/test-validation', fn () => throw ValidationException::withMessages(['name' => 'private-marker']));
        $this->getJson('/test-validation')->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertDontSee('private-marker');
    }

    public function test_internal_error_is_safe_and_structured(): void
    {
        Log::shouldReceive('channel')->once()->with('foundation_errors')->andReturnSelf();
        Log::shouldReceive('error')->once()->with('application.exception', \Mockery::on(fn (array $context): bool => array_keys($context) === ['exception_class', 'correlation_id'] && $context['exception_class'] === RuntimeException::class && is_string($context['correlation_id'])));
        Route::get('/test-error', fn () => throw new RuntimeException('private-marker'));
        $response = $this->getJson('/test-error')->assertStatus(500)->assertJsonPath('error.code', 'INTERNAL_ERROR')->assertDontSee('private-marker');
        $response->assertJsonPath('error.correlation_id', $response->headers->get('X-Correlation-ID'));
    }
}
