@props(['only' => null, 'except' => []])

@php
    $buttons = collect(app(\SocialLogin\SocialLoginManager::class)->buttons())
        ->when($only, fn ($items) => $items->whereIn('provider', (array) $only))
        ->reject(fn ($button) => in_array($button['provider'], (array) $except, true));
@endphp

@if ($buttons->isNotEmpty())
    <div {{ $attributes->merge(['class' => 'social-login-buttons']) }}>
        @foreach ($buttons as $button)
            <a href="{{ $button['url'] }}" class="social-login-button" data-provider="{{ $button['provider'] }}"
               @if (! empty($button['color'])) style="--social-login-color: {{ $button['color'] }}" @endif>
                {{ $button['label'] }}
            </a>
        @endforeach
    </div>
@endif
