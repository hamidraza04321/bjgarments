<x-filament-widgets::widget>
    <div class="bj-welcome">
        <div>
            <p class="bj-welcome-date">{{ now()->format('l, j F Y') }}</p>
            <h2 class="bj-welcome-title">{{ $greeting }}, {{ $name }}</h2>
            <p class="bj-welcome-sub">Here is how {{ $store }} is doing today.</p>
        </div>

        @if (count($actions))
            <div class="bj-welcome-actions">
                @foreach ($actions as $action)
                    <a href="{{ $action['url'] }}" @class(['bj-welcome-btn', 'is-primary' => $action['primary']])>
                        <x-filament::icon :icon="$action['icon']" />
                        {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
