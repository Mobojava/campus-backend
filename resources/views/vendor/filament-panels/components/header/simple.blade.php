@props([
    'heading' => null,
    'logo' => true,
    'subheading' => null,
])

<header class="fi-simple-header">
    @if ($logo)
        <x-filament-panels::logo />

        <div class="fi-simple-header-brand-caption">
            <span>سامانه امور رفاهی، اداری و دانشجویی</span>
            <span>دانشکده مهارت نیشابور</span>
        </div>
    @endif

    @if (filled($heading))
        <h1 class="fi-simple-header-heading">
            {{ $heading }}
        </h1>
    @endif

    @if (filled($subheading))
        <p class="fi-simple-header-subheading">
            {{ $subheading }}
        </p>
    @endif
</header>
