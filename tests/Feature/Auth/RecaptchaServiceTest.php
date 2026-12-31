<?php

use App\Services\RecaptchaService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    app()['env'] = 'production';

    config([
        'recaptcha.enabled' => true,
        'recaptcha.api_secret_key' => 'test-secret',
        'recaptcha.version' => 'v3',
        'recaptcha.score_threshold' => '0.5',
    ]);

    Http::preventStrayRequests();
});

it('posts the secret, token and ip to siteverify', function () {
    Http::fake(['*' => Http::response(['success' => true, 'score' => 0.9])]);

    expect(app(RecaptchaService::class)->verify('token', 'register'))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
        && $request->method() === 'POST'
        && $request->isForm()
        && $request['secret'] === 'test-secret'
        && $request['response'] === 'token'
        && $request['remoteip'] === '127.0.0.1');
});

it('rejects a response that does not pass verification', function (array|string $body, int $status) {
    Http::fake(['*' => Http::response($body, $status)]);

    expect(app(RecaptchaService::class)->verify('token'))->toBeFalse();
})->with([
    'unsuccessful' => [['success' => false, 'error-codes' => ['invalid-input-response']], 200],
    'truthy but not true' => [['success' => 'true', 'score' => 0.9], 200],
    'low score' => [['success' => true, 'score' => 0.1], 200],
    'missing score' => [['success' => true], 200],
    'invalid json' => ['not json', 200],
    'server error' => [['success' => true, 'score' => 0.9], 500],
    'redirect' => [['success' => true, 'score' => 0.9], 302],
]);

it('rejects the token when google cannot be reached', function () {
    Http::fake(['*' => Http::failedConnection()]);

    expect(app(RecaptchaService::class)->verify('token'))->toBeFalse();
});

it('rejects an empty token without calling google', function () {
    Http::fake();

    expect(app(RecaptchaService::class)->verify(''))->toBeFalse();

    Http::assertNothingSent();
});

it('ignores the score for v2', function () {
    config(['recaptcha.version' => 'v2']);
    Http::fake(['*' => Http::response(['success' => true])]);

    expect(app(RecaptchaService::class)->verify('token'))->toBeTrue();
});
