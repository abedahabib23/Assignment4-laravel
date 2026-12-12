<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\EnsureLocalEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F09: /test-mail and the three /api/test-pusher-* routes are development-only diagnostics.
 * Nothing here runs the diagnostics: outside "local" the middleware must stop the
 * request before the route action, and the "local" path is checked on the
 * middleware alone so no mail is sent and no configuration is read.
 */
class DevelopmentRoutesTest extends TestCase
{
    use RefreshDatabase;

    public static function nonLocalEnvironments(): array
    {
        return [['production'], ['staging'], ['testing']];
    }

    public static function guardedRoutes(): array
    {
        return [['/test-mail'], ['/api/test-pusher-config'], ['/api/test-pusher-direct'], ['/api/test-pusher-broadcast']];
    }

    private function routeFor(string $uri): \Illuminate\Routing\Route
    {
        $route = Route::getRoutes()->match(Request::create($uri, 'GET'));
        $this->assertNotNull($route);

        return $route;
    }

    #[DataProvider('guardedRoutes')]
    public function test_route_is_registered_with_the_local_environment_guard(string $uri): void
    {
        $this->assertContains(EnsureLocalEnvironment::class, $this->routeFor($uri)->gatherMiddleware());
    }

    #[DataProvider('nonLocalEnvironments')]
    public function test_test_mail_is_not_found_outside_local_and_sends_nothing(string $environment): void
    {
        $this->app['env'] = $environment;
        Mail::fake();

        $this->get('/test-mail')->assertNotFound();

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    #[DataProvider('nonLocalEnvironments')]
    public function test_pusher_config_is_not_found_outside_local_and_discloses_nothing(string $environment): void
    {
        $this->app['env'] = $environment;
        config(['app.debug' => false]); // production-like: no stack trace, so the body proves what the route would disclose

        $response = $this->getJson('/api/test-pusher-config')->assertNotFound();

        $this->assertStringNotContainsString('pusher_config', $response->getContent());
        $this->assertStringNotContainsString('PUSHER_APP', $response->getContent());
    }

    public function test_guard_lets_the_request_through_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $response = (new EnsureLocalEnvironment)->handle(Request::create('/test-mail'), fn () => response('next-called'));

        $this->assertSame('next-called', $response->getContent());
    }

    #[DataProvider('nonLocalEnvironments')]
    public function test_guard_aborts_with_404_outside_local(string $environment): void
    {
        $this->app['env'] = $environment;

        try {
            (new EnsureLocalEnvironment)->handle(Request::create('/test-mail'), fn () => response('next-called'));
            $this->fail('The guard must abort outside the local environment.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    #[DataProvider('nonLocalEnvironments')]
    public function test_every_pusher_diagnostic_route_is_not_found_outside_local(string $environment): void
    {
        $this->app['env'] = $environment;
        config(['app.debug' => false]);

        foreach (['/api/test-pusher-direct', '/api/test-pusher-broadcast', '/api/test-pusher-config'] as $uri) {
            $this->getJson($uri)->assertNotFound();
        }
    }
}
