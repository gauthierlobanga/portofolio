<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex justify-end">
            <x-filament::button type="submit">
                {{ __('Sauvegarder les paramètres') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
