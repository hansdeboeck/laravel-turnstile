{{--
    Het vlak met alles erin: een titel, de container voor de uitdaging, een
    knop om af te breken, en de scripts.

    In vijf applicaties stond dit blok zelf uitgeschreven rond <x-turnstile::stage>,
    telkens net anders. Wie het zo wil, schrijft nu een regel:

        <x-turnstile::panel for="contact" />

    Zet het binnen de layout, op het einde van de body (of in een @push daarheen),
    en het formulier draagt data-turnstile-form="contact" en <x-turnstile::field />.

    De klassen hebben een standaard die met HansUI uit de doos werkt (`card`,
    `btn btn-secondary`); een andere opmaak zet je met `panel-class`,
    `title-class` en `button-class`. Wat in de slot staat, komt onder de titel.
    :scripts="false" wanneer de pagina <x-turnstile::scripts /> al elders laadt.

    Zonder sitekey rendert dit niets, zoals stage en scripts.
--}}
@props([
    'for',
    'title' => null,
    'cancel' => null,
    'panelClass' => 'card w-full max-w-sm p-6 text-center',
    'titleClass' => 'text-base font-semibold',
    'buttonClass' => 'btn btn-secondary mt-4 w-full',
    'scripts' => true,
])

@php
    $titelId = 'turnstile-title-'.$for;
@endphp

<x-turnstile::stage :for="$for" fixed :labelledby="$titelId" {{ $attributes }}>
    <div class="{{ $panelClass }}">
        <h2 id="{{ $titelId }}" class="{{ $titleClass }}">{{ $title ?? __('turnstile::panel.title') }}</h2>

        {{ $slot }}

        <x-turnstile::container class="mt-4 flex justify-center" />

        <x-turnstile::cancel class="{{ $buttonClass }}">{{ $cancel ?? __('turnstile::panel.cancel') }}</x-turnstile::cancel>
    </div>
</x-turnstile::stage>

@if ($scripts)
    <x-turnstile::scripts />
@endif
