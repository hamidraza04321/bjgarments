<x-filament-panels::page>
    <form wire:submit="save" class="bj-settings">
        {{ $this->form }}

        <div class="bj-settings-bar">
            <p>Saved settings apply to the website, admin and packing slips.</p>
            <x-filament::button type="submit" size="lg" icon="heroicon-o-check">
                Save settings
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
