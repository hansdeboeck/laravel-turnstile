<?php

declare(strict_types=1);

use HansDeBoeck\Turnstile\Facades\Turnstile;
use HansDeBoeck\Turnstile\TurnstileVerifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Psr\Log\LoggerInterface;

beforeEach(function (): void {
    // Een spion op de logger zelf: Log::spy() alleen laat driver() null teruggeven.
    $this->logger = Mockery::spy(LoggerInterface::class);
    Log::shouldReceive('driver')->andReturn($this->logger);
});

/** Een verse verifier, zodat de log-vlag van een vorige test niet meetelt. */
function freshVerifier(): void
{
    app()->forgetInstance(TurnstileVerifier::class);
    Turnstile::clearResolvedInstances();
}

it('staat aan wanneer beide sleutels er staan', function (): void {
    expect(Turnstile::active())->toBeTrue();

    $this->logger->shouldNotHaveReceived('warning');
});

it('staat uit zonder sleutels, zonder iets te loggen', function (): void {
    config()->set('turnstile.key', null);
    config()->set('turnstile.secret', null);
    freshVerifier();

    expect(Turnstile::active())->toBeFalse();

    $this->logger->shouldNotHaveReceived('warning');
});

it('staat uit met enkel een sitekey en logt dat een keer', function (): void {
    config()->set('turnstile.secret', null);
    freshVerifier();

    expect(Turnstile::active())->toBeFalse()
        ->and(Turnstile::active())->toBeFalse();

    $this->logger->shouldHaveReceived('warning')
        ->once()
        ->with('Turnstile is half geconfigureerd; de controle op de formulieren staat uit.', [
            'site_key' => 'set',
            'secret' => 'missing',
        ]);
});

it('staat uit met enkel een geheim', function (): void {
    config()->set('turnstile.key', null);
    freshVerifier();

    expect(Turnstile::active())->toBeFalse();

    $this->logger->shouldHaveReceived('warning')
        ->once()
        ->with(Mockery::any(), ['site_key' => 'missing', 'secret' => 'set']);
});

it('behandelt NOTENV als een ontbrekende sleutel', function (): void {
    config()->set('turnstile.key', 'NOTENV');
    config()->set('turnstile.secret', 'NOTENV');
    freshVerifier();

    expect(Turnstile::active())->toBeFalse();

    $this->logger->shouldNotHaveReceived('warning');
});

it('geeft zonder argument enkel het tokenfragment', function (): void {
    expect(Turnstile::rules())->toBe([
        'turnstile_token' => ['required', 'string', 'turnstile'],
    ]);
});

it('voegt het tokenveld toe aan de meegegeven regels', function (): void {
    expect(Turnstile::rules(['email' => ['required']]))->toBe([
        'email' => ['required'],
        'turnstile_token' => ['required', 'string', 'turnstile'],
    ]);
});

it('laat de regels ongemoeid wanneer de controle uit staat', function (): void {
    config()->set('turnstile.key', null);
    config()->set('turnstile.secret', null);
    freshVerifier();

    expect(Turnstile::rules())->toBe([])
        ->and(Turnstile::rules(['email' => ['required']]))->toBe(['email' => ['required']]);
});

it('gebruikt een eigen veldnaam', function (): void {
    expect(Turnstile::rules([], 'cf_token'))->toHaveKey('cf_token')
        ->and(Turnstile::messages('cf_token'))->toHaveKeys(['cf_token.required', 'cf_token.turnstile']);
});

it('geeft de boodschappen in de actieve taal', function (): void {
    app()->setLocale('nl');

    expect(Turnstile::messages())->toBe([
        'turnstile_token.required' => 'De controle is niet afgerond. Probeer het opnieuw.',
        'turnstile_token.turnstile' => 'De controle is niet gelukt. Probeer het opnieuw.',
    ]);

    app()->setLocale('en');

    expect(Turnstile::messages()['turnstile_token.required'])->toBe('The check did not finish. Please try again.');
});

it('weigert een formulier zonder token wanneer de controle actief is', function (): void {
    app()->setLocale('nl');

    $validator = Validator::make([], Turnstile::rules(), Turnstile::messages());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('turnstile_token'))->toBe('De controle is niet afgerond. Probeer het opnieuw.');
});

it('volgt de fake', function (): void {
    Turnstile::fake();

    expect(Turnstile::active())->toBeTrue();

    Turnstile::fakeUnconfigured();

    expect(Turnstile::active())->toBeFalse()
        ->and(Turnstile::rules())->toBe([]);
});
