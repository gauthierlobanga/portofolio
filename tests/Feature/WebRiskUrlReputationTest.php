<?php

use App\Services\WebRiskUrlReputation;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

it('allows content without external links without calling Web Risk', function (): void {
    config(['services.web_risk.enabled' => true]);
    Http::preventStrayRequests();

    app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
        'body' => 'Aucun lien externe dans cette réponse.',
    ]);

    Http::assertNothingSent();
});

it('allows external links without checking them when Web Risk is disabled', function (): void {
    config([
        'services.web_risk.enabled' => false,
        'services.web_risk.api_key' => null,
        'services.web_risk.runtime_api_key' => null,
    ]);
    Http::preventStrayRequests();

    app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
        'body' => 'Consultez https://example.test/docs.',
    ]);

    Http::assertNothingSent();
});

it('allows links classified as safe and reuses the cached verdict', function (): void {
    config([
        'services.web_risk.enabled' => true,
        'cache.default' => 'array',
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([]),
    ]);

    $checker = app(WebRiskUrlReputation::class);
    $checker->assertContentLinksAreSafe(['body' => 'Guide : https://example.test/docs.']);
    $checker->assertContentLinksAreSafe(['body' => 'Même guide https://example.test/docs.']);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'threatTypes=MALWARE'));
});

it('omits private query strings and fragments from links sent to Web Risk', function (): void {
    config([
        'services.web_risk.enabled' => true,
        'cache.default' => 'array',
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([]),
    ]);

    app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(
        ['messageBody' => 'Lien privé : https://example.test/dossier?token=secret#invite'],
        omitQueryAndFragment: true,
    );

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return ($query['uri'] ?? null) === 'https://example.test/dossier';
    });
});

it('blocks links that Web Risk marks as dangerous', function (): void {
    config([
        'services.web_risk.enabled' => true,
        'cache.default' => 'array',
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([
            'threat' => ['threatTypes' => ['SOCIAL_ENGINEERING']],
        ]),
    ]);

    try {
        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'postBody' => 'Cliquez ici : https://malicious.example/login',
        ]);
    } catch (ValidationException $exception) {
        expect($exception->errors()['postBody'][0])->toContain('signalé comme dangereux');

        return;
    }

    $this->fail('Un lien signalé aurait dû être refusé.');
});

it('fails closed when Web Risk has no API key configured', function (): void {
    config([
        'services.web_risk.enabled' => true,
        'services.web_risk.api_key' => null,
        'services.web_risk.runtime_api_key' => null,
    ]);
    Http::preventStrayRequests();

    try {
        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'messageBody' => 'Consultez https://example.test.',
        ]);
    } catch (ValidationException $exception) {
        expect($exception->errors()['messageBody'][0])->toContain('n’est pas configurée');

        return;
    }

    $this->fail('La publication d’un lien sans service configuré aurait dû être refusée.');
});

it('fails closed when the reputation provider is unavailable', function (): void {
    config([
        'services.web_risk.enabled' => true,
        'cache.default' => 'array',
        'services.web_risk.runtime_api_key' => 'test-web-risk-key',
    ]);
    Cache::flush();
    Http::preventStrayRequests();
    Http::fake([
        'webrisk.googleapis.com/*' => Http::response([], 503),
    ]);

    try {
        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe([
            'reply' => 'Consultez https://example.test.',
        ]);
    } catch (ValidationException $exception) {
        expect($exception->errors()['reply'][0])->toContain('momentanément indisponible');

        return;
    }

    $this->fail('La publication aurait dû être refusée lorsque Web Risk répond en erreur.');
});

it('limits the number of URLs that can be checked in one submission', function (): void {
    config(['services.web_risk.enabled' => true]);
    Http::preventStrayRequests();

    $content = implode(' ', array_map(
        fn (int $index): string => 'https://example'.$index.'.test',
        range(1, 6),
    ));

    try {
        app(WebRiskUrlReputation::class)->assertContentLinksAreSafe(['body' => $content]);
    } catch (ValidationException $exception) {
        expect($exception->errors()['body'][0])->toContain('5 liens externes');

        return;
    }

    $this->fail('Une publication dépassant la limite de liens aurait dû être refusée.');
});
