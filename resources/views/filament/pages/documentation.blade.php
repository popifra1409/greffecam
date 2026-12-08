<x-filament-panels::page>
    <div x-data="{ famille: 'grosse' }" class="space-y-6">
        <x-filament::tabs label="Familles de documents">
            <x-filament::tabs.item
                icon="heroicon-o-document-text"
                alpine-active="famille === 'grosse'"
                x-on:click="famille = 'grosse'"
            >
                Documents de la grosse
            </x-filament::tabs.item>

            <x-filament::tabs.item
                icon="heroicon-o-arrow-path-rounded-square"
                alpine-active="famille === 'recours'"
                x-on:click="famille = 'recours'"
            >
                Documents de recours
            </x-filament::tabs.item>
        </x-filament::tabs>

        <div x-show="famille === 'grosse'">
            @livewire(\App\Modules\DecisionRecours\Filament\Widgets\DocumentsGrosseWidget::class)
        </div>

        <div x-show="famille === 'recours'" x-cloak>
            @livewire(\App\Modules\DecisionRecours\Filament\Widgets\DocumentsRecoursWidget::class)
        </div>
    </div>
</x-filament-panels::page>
