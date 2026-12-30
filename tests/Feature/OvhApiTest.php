<?php

namespace Tests\Feature;

use App\OvhApi;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OvhApiTest extends TestCase
{
    private const FORBIDDEN = '{"message":"This credential is not valid","errorCode":"INVALID_CREDENTIAL"}';

    private MockHandler $api;
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ovh-eu', 'ovh-ca', 'ovh-us'] as $endpoint) {
            config([
                'ovh.'.$endpoint.'.application_key' => 'app-key',
                'ovh.'.$endpoint.'.application_secret' => 'app-secret',
            ]);
        }

        // Any unexpected call fails as the queue is empty, nothing goes to the real API
        $this->api = new MockHandler();
        $stack = HandlerStack::create($this->api);
        $stack->push(Middleware::history($this->sent));
        $this->app->bind(Client::class, fn () => new Client(['handler' => $stack]));
    }

    private function loggedIn(int $verifiedSecondsAgo = 60): static
    {
        return $this->withSession([
            'login_web_'.sha1(\Illuminate\Auth\SessionGuard::class) => 'id',
            'endpoint' => 'ovh-eu',
            'token' => 'consumer-key',
            'token_verified' => ['hash' => hash('sha256', 'consumer-key'), 'at' => time() - $verifiedSecondsAgo],
        ]);
    }

    private function reply(string ...$bodies): void
    {
        foreach ($bodies as $body) {
            $this->api->append(new Response(200, [], $body));
        }
    }

    private function sentUrls(): array
    {
        return array_map(fn ($call) => $call['request']->getMethod().' '.$call['request']->getUri(), $this->sent);
    }

    public static function endpoints(): array
    {
        return [
            ['ovh-eu', 'https://api.eu.ovhcloud.com/1.0'],
            ['ovh-ca', 'https://api.ca.ovhcloud.com/1.0'],
            ['ovh-us', 'https://api.us.ovhcloud.com/1.0'],
        ];
    }

    #[DataProvider('endpoints')]
    public function test_login_requests_a_consumer_key(string $endpoint, string $url): void
    {
        $this->reply('{"consumerKey":"new-key","validationUrl":"https://ovh.test/auth/?credentialToken=abc"}');

        $this->get('/login/'.$endpoint)
            ->assertRedirect('https://ovh.test/auth/?credentialToken=abc')
            ->assertSessionHas('state', 'new-key');

        $this->assertSame(['POST '.$url.'/auth/credential'], $this->sentUrls());
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertSame(['GET', 'POST', 'PUT', 'DELETE'], array_column($body['accessRules'], 'method'));
        $this->assertSame(route('login.redirect', ['endpoint' => $endpoint]), $body['redirection']);
    }

    public function test_read_only_login_only_asks_for_get(): void
    {
        $this->reply('{"consumerKey":"new-key","validationUrl":"https://ovh.test/auth/?credentialToken=abc"}');

        $this->get('/login/ovh-eu/read-only')->assertRedirect();

        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertSame([['method' => 'GET', 'path' => '/*']], $body['accessRules']);
    }

    public function test_validated_consumer_key_logs_in(): void
    {
        $this->reply((string) time(), '{"nichandle":"xx1-ovh"}');

        $this->withSession(['state' => 'new-key'])->get('/login/ovh-eu/redirect')
            ->assertRedirect(route('pcc'))
            ->assertSessionHas('token', 'new-key')
            ->assertSessionHas('endpoint', 'ovh-eu');

        $this->assertAuthenticated();
        $this->assertSame('new-key', $this->sent[1]['request']->getHeaderLine('X-Ovh-Consumer'));
    }

    public function test_consumer_key_from_the_query_is_ignored(): void
    {
        $this->reply((string) time(), '{"nichandle":"xx1-ovh"}');

        $this->withSession(['state' => 'new-key'])->get('/login/ovh-eu/redirect?code=a&state=other-key')
            ->assertSessionHas('token', 'new-key');
    }

    public function test_refused_consumer_key_shows_the_api_error(): void
    {
        $this->reply((string) time());
        $this->api->append(new Response(403, [], self::FORBIDDEN));

        $this->withSession(['state' => 'new-key'])->get('/login/ovh-eu/redirect')->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertStringContainsString('This credential is not valid (INVALID_CREDENTIAL)', json_encode(session()->all()));
    }

    public function test_unknown_endpoint_is_not_found(): void
    {
        $this->get('/login/ovh-mars')->assertNotFound();
    }

    public static function calls(): array
    {
        return [
            ['GET', '/v1/dedicatedCloud/pcc-1/task?state=todo', null],
            ['GET', '/v1/vrack/pn-1?name=a%2Fb+c%C3%A9', null],
            ['POST', '/v1/me/note', ['text' => 'é/à', 'count' => 2]],
            ['PUT', '/v1/me/note/1', ['text' => 'b']],
            ['DELETE', '/v1/me/note/1', null],
        ];
    }

    #[DataProvider('calls')]
    public function test_proxied_call_is_signed(string $method, string $uri, ?array $content): void
    {
        $this->reply((string) (time() + 1000), '{"ok":true}');

        $this->loggedIn()
            ->call($method, '/ovhapi'.$uri, [], [], [], ['HTTP_X_PAGINATION_MODE' => 'CachedObjectList-Pages'], $content ? json_encode($content) : null)
            ->assertOk()->assertJson(['ok' => true]);

        $request = $this->sent[1]['request'];
        $body = (string) $request->getBody();
        $timestamp = $request->getHeaderLine('X-Ovh-Timestamp');
        $signature = '$1$'.sha1('app-secret+consumer-key+'.$method.'+'.$request->getUri().'+'.$body.'+'.$timestamp);
        $this->assertSame($method, $request->getMethod());
        $this->assertSame('https://api.eu.ovhcloud.com'.$uri, (string) $request->getUri());
        $this->assertSame($content, $body === '' ? null : json_decode($body, true));
        $this->assertEqualsWithDelta(time() + 1000, (int) $timestamp, 5);
        $this->assertSame('app-key', $request->getHeaderLine('X-Ovh-Application'));
        $this->assertSame('consumer-key', $request->getHeaderLine('X-Ovh-Consumer'));
        $this->assertSame($signature, $request->getHeaderLine('X-Ovh-Signature'));
        $this->assertSame('CachedObjectList-Pages', $request->getHeaderLine('X-Pagination-Mode'));
    }

    public function test_token_is_checked_again_after_five_minutes(): void
    {
        $this->reply((string) time(), '{"nichandle":"xx1-ovh"}', '[]');

        $this->loggedIn(301)->get('/ovhapi/v1/vrack')->assertOk();

        $this->assertStringEndsWith('/v1/me', $this->sentUrls()[1]);
    }

    public function test_values_containing_colons_are_kept(): void
    {
        $this->reply((string) time(), 'null');

        $this->loggedIn()->call('POST', '/ovhapi/v1/me/note', content: '{"text":"see http://ovh.test"}')->assertOk();

        $this->assertSame('{"text":"see http://ovh.test"}', (string) $this->sent[1]['request']->getBody());
    }

    public function test_invalid_json_is_refused(): void
    {
        $this->loggedIn()->call('POST', '/ovhapi/v1/me/note', content: '{"text"')->assertStatus(400);

        $this->assertSame([], $this->sent);
    }

    public function test_api_errors_are_forwarded(): void
    {
        $this->reply((string) time());
        $this->api->append(new Response(404, ['Content-Type' => 'application/json'], '{"message":"Unknown"}'));

        $this->loggedIn()->get('/ovhapi/v1/vrack/pn-1')->assertNotFound()->assertExactJson(['message' => 'Unknown']);
    }

    public function test_network_error_is_reported(): void
    {
        $this->reply((string) time());
        $this->api->append(new ConnectException('Connection refused', new Request('GET', '/')));

        $this->loggedIn()->get('/ovhapi/v1/vrack')->assertStatus(500)->assertJson(['message' => 'Connection refused']);
    }

    public function test_api_time_is_only_requested_once(): void
    {
        $this->reply((string) time(), '[]', '[]');

        $this->loggedIn()->get('/ovhapi/v1/vrack')->assertOk();
        $this->get('/ovhapi/v1/vrack')->assertOk();

        $this->assertCount(3, $this->sent);
    }

    public function test_refused_timestamp_is_computed_again(): void
    {
        $this->reply((string) time());
        $this->api->append(new Response(400, [], '{"errorCode":"QUERY_TIME_OUT","message":"Query out of time"}'));
        $this->reply((string) (time() + 3600), '["pn-1"]');

        $this->loggedIn()->get('/ovhapi/v1/vrack')->assertOk()->assertExactJson(['pn-1']);

        $this->assertEqualsWithDelta(time() + 3600, (int) $this->sent[3]['request']->getHeaderLine('X-Ovh-Timestamp'), 5);
    }

    /**
     * Signatures computed with the official SDK (ovh/ovh)
     */
    public static function signatures(): array
    {
        return [
            ['GET', '/v1/vrack', null, '$1$329b51942caf28fc14f0b0d0e196545737ed7bbd'],
            ['GET', '/me/bill?date.from=2026-12-01T00%3A00%3A00%2B00%3A00', null, '$1$1d440bd67bec6dba82f09b362a70db126c6a21bb'],
            ['POST', '/v1/me/note', ['text' => 'é/à "q"', 'count' => 2], '$1$a3e7f05e000b1dd6359aeffe7529e59889a5b44c'],
            ['PUT', '/v2/iam/policy/1', ['name' => 'http://ovh.test'], '$1$606a161edbbfe649d26cf76a30099941e08e7f9f'],
            ['DELETE', '/v1/me/note/1', null, '$1$74736a7d623e2496abc1b6b70a07e8d07f19352f'],
        ];
    }

    #[DataProvider('signatures')]
    public function test_signature_is_the_one_of_the_official_sdk(string $method, string $path, ?array $content, string $signature): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::createFromTimestamp(1700000000));
        $this->reply('1700000500', 'null');

        (new OvhApi('ovh-eu', 'consumer-key'))->request($method, $path, $content);

        $this->assertSame($signature, $this->sent[1]['request']->getHeaderLine('X-Ovh-Signature'));
    }

    #[DataProvider('rejections')]
    public function test_revoked_credential_goes_back_to_login(int $status, string $errorCode): void
    {
        $rejection = fn () => new Response($status, [], json_encode(['message' => 'No', 'errorCode' => $errorCode]));
        $this->reply((string) time());
        $this->api->append($rejection());

        $this->loggedIn()->get('/vrack')->assertRedirect(url('/vrack'))->assertSessionMissing('token_verified');

        $this->app['auth']->forgetGuards();
        $this->api->append($rejection());
        $this->get('/vrack')->assertRedirect(route('home'));
    }

    public static function rejections(): array
    {
        return [[401, ''], [403, 'INVALID_CREDENTIAL'], [403, 'NOT_CREDENTIAL']];
    }
}
