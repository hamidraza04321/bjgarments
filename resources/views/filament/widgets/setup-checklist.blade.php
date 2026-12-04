<x-filament-widgets::widget>
    <div class="bj-card">
        <div class="bj-card-head">
            <div>
                <h3 class="bj-card-title">Store setup</h3>
                <p class="bj-card-sub">{{ $done }} of {{ $total }} steps done</p>
            </div>
            <span class="bj-progress-label">{{ $percent }}%</span>
        </div>

        <div class="bj-progress" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
            <div class="bj-progress-bar" style="width: {{ $percent }}%"></div>
        </div>

        <ul class="bj-steps">
            @foreach ($steps as $step)
                <li @class(['bj-step', 'is-done' => $step['done']])>
                    <span class="bj-step-dot">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.58l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                    </span>
                    <span class="bj-step-text">{{ $step['label'] }}</span>
                    @if (! $step['done'] && ($step['url'] ?? null) && \App\Filament\Pages\StoreSettings::canAccess())
                        <a href="{{ $step['url'] }}" class="bj-step-tag bj-step-link">Set up</a>
                    @elseif (! $step['done'] && $step['tag'])
                        <span class="bj-step-tag">{{ $step['tag'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</x-filament-widgets::widget>
