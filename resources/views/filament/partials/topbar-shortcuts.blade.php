{{--
    Barre d'actions commune aux panneaux métier :
    retour au portail, accès direct aux autres modules et actions rapides.
--}}
@php
    $actions = $actions ?? [];
    $utilisateur = auth()->user();
    $panneau = filament()->getCurrentPanel();
    $moduleCourant = str_replace('-', '_', (string) $panneau?->getId());

    $modules = $utilisateur
        ? collect(\App\Models\ModuleAccess::modulesPour($utilisateur))
            ->filter(fn (array $module, string $code): bool => ($module['available'] ?? true) && $code !== $moduleCourant)
            ->all()
        : [];

    $documentsRecents = $utilisateur ? \App\Support\DocumentsRecents::pour($utilisateur) : [];

    $variants = [
        'primary' => [
            'link' => 'text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300 hover:bg-primary-50 dark:hover:bg-primary-900/20',
            'badge' => 'bg-primary-600',
        ],
        'warning' => [
            'link' => 'text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 hover:bg-orange-50 dark:hover:bg-orange-900/20',
            'badge' => 'bg-orange-600',
        ],
    ];
@endphp

@if ($utilisateur)
    <div class="mr-4 flex items-center gap-1">
        @if ($panneau?->getId() !== 'portal')
            <a href="/portal"
                class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                title="Retour au portail principal">
                <x-heroicon-o-arrow-left-circle class="h-5 w-5" />
                <span class="hidden md:inline">Portail</span>
            </a>
        @endif

        @if (count($modules))
            <x-filament::dropdown placement="bottom-end">
                <x-slot name="trigger">
                    <button type="button"
                        class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                        title="Accéder à un autre module">
                        <x-filament::icon icon="heroicon-o-squares-2x2" class="h-5 w-5" />
                        <span class="hidden md:inline">Modules</span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="h-3.5 w-3.5 opacity-70" />
                    </button>
                </x-slot>

                <x-filament::dropdown.list>
                    @foreach ($modules as $code => $module)
                        <x-filament::dropdown.list.item
                            tag="a"
                            :href="$module['url']"
                            :icon="$module['icon']"
                            :color="$module['color']">
                            {{ $module['name'] }}
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            </x-filament::dropdown>
        @endif

        <x-filament::dropdown placement="bottom-end">
            <x-slot name="trigger">
                <button type="button"
                    class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                    title="Reprendre un document récent">
                    <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5" />
                    <span class="hidden md:inline">Reprendre</span>
                    <x-filament::icon icon="heroicon-m-chevron-down" class="h-3.5 w-3.5 opacity-70" />
                </button>
            </x-slot>

            <x-filament::dropdown.list>
                <x-filament::dropdown.header icon="heroicon-o-clock">
                    Documents récents
                </x-filament::dropdown.header>

                @forelse ($documentsRecents as $document)
                    <x-filament::dropdown.list.item
                        tag="a"
                        :href="$document['url']"
                        icon="heroicon-o-arrow-uturn-left">
                        {{ $document['libelle'] }} · {{ $document['action'] }} {{ $document['temps'] }}
                    </x-filament::dropdown.list.item>
                @empty
                    <x-filament::dropdown.list.item disabled icon="heroicon-o-inbox">
                        Aucun document récent
                    </x-filament::dropdown.list.item>
                @endforelse
            </x-filament::dropdown.list>
        </x-filament::dropdown>

        @foreach ($actions as $action)
            @continue(! ($action['visible'] ?? true))

            @php $variant = $variants[$action['variant'] ?? 'primary']; @endphp

            <span class="text-gray-300 dark:text-gray-600">|</span>

            <a href="{{ $action['url'] }}"
                class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium {{ $variant['link'] }} transition"
                title="{{ $action['title'] ?? $action['label'] }}">
                <x-dynamic-component :component="$action['icon']" class="h-5 w-5" />
                <span class="hidden md:inline">{{ $action['label'] }}</span>

                @if (($action['badge'] ?? 0) > 0)
                    <span class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-bold text-white {{ $variant['badge'] }}">
                        {{ $action['badge'] }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>
@endif
