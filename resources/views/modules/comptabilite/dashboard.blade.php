<x-filament-panels::page>
    @php
        $d = $this->donnees();
        $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');
        $periode = $d['periode'];
    @endphp

    <div class="space-y-6">

        {{-- ================= EN-TÊTE ================= --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-purple-700 to-purple-900 px-6 py-6 text-white shadow-lg">
            <div class="relative z-10 flex flex-col gap-2">
                <p class="text-xs font-medium uppercase tracking-wide text-white/70">
                    Registres comptables du tribunal
                </p>
                <h2 class="text-2xl font-bold text-white">Tableau de bord comptable</h2>
                <p class="max-w-2xl text-sm text-white/80">
                    Synthèse des écritures importées, calculée à l'affichage. Montants en francs CFA (FCFA).
                </p>

                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur">
                        <x-filament::icon icon="heroicon-o-calendar-days" class="h-3.5 w-3.5" />
                        @if($periode['invalide'])
                            Période incohérente
                        @elseif($periode['active'])
                            Du {{ $periode['debut']?->format('d/m/Y') ?? '…' }} au {{ $periode['fin']?->format('d/m/Y') ?? '…' }}
                        @else
                            Toutes périodes confondues
                        @endif
                    </span>

                    <a href="/comptabilite/ecritures"
                        class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold transition-colors hover:bg-purple-50">
                        <x-filament::icon icon="heroicon-o-table-cells" class="h-3.5 w-3.5 text-purple-800" />
                        <span class="text-purple-800">Consulter les écritures</span>
                    </a>
                </div>
            </div>

            <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -right-20 bottom-0 h-28 w-28 rounded-full bg-white/5"></div>
        </div>

        {{-- ================= FILTRE PÉRIODE ================= --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label for="date-debut" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Du
                    </label>
                    <input id="date-debut" type="date" wire:model.live="dateDebut"
                        class="block rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-purple-500 focus:ring-purple-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                </div>

                <div>
                    <label for="date-fin" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Au
                    </label>
                    <input id="date-fin" type="date" wire:model.live="dateFin"
                        class="block rounded-lg border-gray-300 bg-white text-sm text-gray-900 shadow-sm focus:border-purple-500 focus:ring-purple-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                </div>

                @if($periode['active'] || $periode['invalide'])
                    <button type="button" wire:click="reinitialiser"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                        <x-filament::icon icon="heroicon-o-arrow-path" class="h-4 w-4" />
                        Toutes périodes
                    </button>
                @endif

                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Le filtre porte sur la date de l'opération. Les lignes non datées en sont exclues (signalées ci-dessous).
                </p>
            </div>
        </div>

        {{-- ================= PÉRIODE INCOHÉRENTE ================= --}}
        @if($periode['invalide'])
            <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/20">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="mt-0.5 h-5 w-5 flex-shrink-0 text-red-600 dark:text-red-400" />
                <div class="text-sm text-red-800 dark:text-red-200">
                    <p class="font-semibold">Période incohérente</p>
                    <p>La date de début est postérieure à la date de fin. Aucune donnée n'est affichée tant que la période n'est pas corrigée.</p>
                </div>
            </div>
        @endif

        {{-- ================= LIGNES NON DATÉES EXCLUES ================= --}}
        @if($d['nonDatees']['lignes'] > 0)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/50 dark:bg-amber-900/20">
                <x-filament::icon icon="heroicon-o-calendar" class="mt-0.5 h-5 w-5 flex-shrink-0 text-amber-600 dark:text-amber-400" />
                <div class="text-sm text-amber-800 dark:text-amber-200">
                    <p class="font-semibold">
                        {{ $fmt($d['nonDatees']['lignes']) }} écriture{{ $d['nonDatees']['lignes'] > 1 ? 's' : '' }} non datée{{ $d['nonDatees']['lignes'] > 1 ? 's' : '' }} hors période
                    </p>
                    <p>
                        Ces lignes n'entrent pas dans les totaux filtrés :
                        crédit {{ $fmt($d['nonDatees']['credit']) }} FCFA,
                        débit {{ $fmt($d['nonDatees']['debit']) }} FCFA,
                        provisions {{ $fmt($d['nonDatees']['montant_initial']) }} FCFA.
                    </p>
                    <p class="mt-1 text-xs">
                        @foreach($d['nonDatees']['detail'] as $code => $detail)
                            {{ $code }} : {{ $fmt($detail['lignes']) }}@if(! $loop->last) · @endif
                        @endforeach
                    </p>
                </div>
            </div>
        @endif

        {{-- ================= CARTES DE SYNTHÈSE ================= --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            {{-- Amendes --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <x-filament::icon icon="heroicon-o-scale" class="h-4 w-4 text-purple-600 dark:text-purple-400" />
                    Amendes recouvrées
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $fmt($d['amendes']['montant']) }} <span class="text-sm font-medium text-gray-500 dark:text-gray-400">FCFA</span>
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Registre REDJ</p>
            </div>

            {{-- Trésor --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <x-filament::icon icon="heroicon-o-building-library" class="h-4 w-4 text-purple-600 dark:text-purple-400" />
                    Part Trésor (80 %)
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $fmt($d['amendes']['tresor']) }} <span class="text-sm font-medium text-gray-500 dark:text-gray-400">FCFA</span>
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Ventilation indicative sur les amendes</p>
            </div>

            {{-- Greffe --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <x-filament::icon icon="heroicon-o-banknotes" class="h-4 w-4 text-purple-600 dark:text-purple-400" />
                    Part Greffe (20 %)
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $fmt($d['amendes']['greffe']) }} <span class="text-sm font-medium text-gray-500 dark:text-gray-400">FCFA</span>
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Ventilation indicative sur les amendes</p>
            </div>

            {{-- Encours + agios --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <x-filament::icon icon="heroicon-o-lock-closed" class="h-4 w-4 text-purple-600 dark:text-purple-400" />
                    Encours des provisions
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $fmt($d['totaux']['encours']) }} <span class="text-sm font-medium text-gray-500 dark:text-gray-400">FCFA</span>
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Agios courus : {{ $fmt($d['totaux']['agios']) }} FCFA
                </p>
            </div>
        </div>

        {{-- ================= REGISTRES DE FLUX ================= --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">Registres de flux</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Crédits et débits des opérations sur la période.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">
                        <tr>
                            <th class="min-w-[180px] px-5 py-3 font-semibold">Registre</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Écritures</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Crédit</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Débit</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Solde</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($d['flux'] as $ligne)
                            <tr>
                                <td class="min-w-[180px] px-5 py-3">
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $ligne['code'] }}</span>
                                    <span class="text-gray-500 dark:text-gray-400">— {{ $ligne['libelle'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['lignes']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['credit']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['debit']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-gray-900 dark:text-gray-100">{{ $fmt($ligne['solde']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Aucune écriture sur la période.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 text-sm font-semibold text-gray-900 dark:bg-gray-800/50 dark:text-gray-100">
                        <tr>
                            <td class="min-w-[180px] px-5 py-3">Total</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['flux'], 'lignes'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['flux'], 'credit'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['flux'], 'debit'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['flux'], 'solde'))) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- ================= PROVISIONS ================= --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">Provisions et consignations</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Encours = montant initial moins les lignes soldées (remboursement ou compensation).
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/50 dark:text-gray-400">
                        <tr>
                            <th class="min-w-[180px] px-5 py-3 font-semibold">Registre</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Écritures</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Montant initial</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Dont remboursé</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Encours</th>
                            <th class="whitespace-nowrap px-5 py-3 text-right font-semibold">Agios courus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($d['provisions'] as $ligne)
                            <tr>
                                <td class="min-w-[180px] px-5 py-3">
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $ligne['code'] }}</span>
                                    <span class="text-gray-500 dark:text-gray-400">— {{ $ligne['libelle'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['lignes']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['montant_initial']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['rembourse']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-gray-900 dark:text-gray-100">{{ $fmt($ligne['encours']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $fmt($ligne['agios']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-gray-500 dark:text-gray-400">
                                    Aucune provision sur la période.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 text-sm font-semibold text-gray-900 dark:bg-gray-800/50 dark:text-gray-100">
                        <tr>
                            <td class="min-w-[180px] px-5 py-3">Total</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['provisions'], 'lignes'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['provisions'], 'montant_initial'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['provisions'], 'rembourse'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['provisions'], 'encours'))) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">{{ $fmt(array_sum(array_column($d['provisions'], 'agios'))) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- ================= NOTES ================= --}}
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-xs leading-relaxed text-gray-500 dark:border-gray-800 dark:bg-gray-900/40 dark:text-gray-400">
            <p class="mb-1 font-semibold text-gray-600 dark:text-gray-300">Méthode de calcul</p>
            <ul class="list-inside list-disc space-y-1">
                <li>Les lignes d'observation mentionnant un remboursement ou une compensation sont considérées comme soldées et sorties de l'encours.</li>
                <li>Agios : taux annuel paramétré par registre (2 000 FCFA), par année commencée depuis la date de l'opération, calculés à l'affichage jusqu'au {{ now()->format('d/m/Y') }}, uniquement sur l'encours daté.</li>
                <li>La ventilation Trésor 80 % / Greffe 20 % porte sur les amendes recouvrées de la période ; elle est indicative et n'est pas stockée.</li>
                <li>Les soldes sont affichés en FCFA et proviennent de l'import des registres ; aucune donnée n'est modifiable depuis ce tableau de bord.</li>
            </ul>
        </div>
    </div>
</x-filament-panels::page>
