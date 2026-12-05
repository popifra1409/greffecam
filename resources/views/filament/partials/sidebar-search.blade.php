{{--
    Recherche sur les liens du menu : liste alimentée par la navigation réelle
    du panneau courant (droits appliqués), filtrage insensible aux accents.
--}}
@php
    $liens = \App\Support\NavigationLinks::actuels();
@endphp

<style>
    .fi-nav-recherche{width:100%}
    .fi-nav-recherche-input{width:100%;border-radius:.5rem;border:1px solid rgb(209 213 219);background:#fff;padding:.5rem .75rem .5rem 2.15rem;font-size:.875rem;line-height:1.25rem;color:rgb(17 24 39);outline:none;transition:border-color .15s,box-shadow .15s}
    .fi-nav-recherche-input::placeholder{color:rgb(156 163 175)}
    .fi-nav-recherche-input:focus{border-color:rgb(var(--primary-600, 37, 99, 235));box-shadow:0 0 0 1px rgb(var(--primary-600, 37, 99, 235))}
    .dark .fi-nav-recherche-input{border-color:rgb(55 65 81);background:rgb(17 24 39);color:rgb(243 244 246)}
    .fi-nav-recherche-resultats{margin-top:.5rem;max-height:18rem;overflow-y:auto;border-radius:.5rem;border:1px solid rgb(229 231 235);background:#fff;padding:.25rem;box-shadow:0 12px 24px -12px rgb(0 0 0 / .25)}
    .dark .fi-nav-recherche-resultats{border-color:rgb(55 65 81);background:rgb(17 24 39)}
    .fi-nav-recherche-lien{display:flex;align-items:center;gap:.5rem;border-radius:.375rem;padding:.5rem .625rem;font-size:.875rem;line-height:1.25rem;color:rgb(55 65 81);text-decoration:none}
    .fi-nav-recherche-lien:hover,.fi-nav-recherche-lien[data-actif="true"]{background:rgb(243 244 246)}
    .dark .fi-nav-recherche-lien{color:rgb(209 213 219)}
    .dark .fi-nav-recherche-lien:hover,.dark .fi-nav-recherche-lien[data-actif="true"]{background:rgb(255 255 255 / .06)}
    .fi-nav-recherche-groupe{margin-left:auto;flex-shrink:0;font-size:.6875rem;letter-spacing:.02em;text-transform:uppercase;color:rgb(156 163 175)}
    .fi-nav-recherche-vide{margin:0;padding:.75rem .625rem;font-size:.8125rem;color:rgb(156 163 175)}
</style>

<div
    class="fi-nav-recherche"
    x-data="{
        liens: @js($liens),
        requete: '',
        selection: 0,
        normalise: function (texte) {
            return (texte || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        },
        get resultats() {
            const requete = this.normalise(this.requete.trim());

            if (requete === '') {
                return [];
            }

            return this.liens.filter((lien) => this.normalise(lien.label + ' ' + lien.groupe).includes(requete));
        },
        ouvrir: function () {
            const lien = this.resultats[this.selection];

            if (lien) {
                window.location.href = lien.url;
            }
        },
        descendre: function () {
            if (this.selection < this.resultats.length - 1) {
                this.selection++;
            }
        },
        monter: function () {
            if (this.selection > 0) {
                this.selection--;
            }
        },
        effacer: function () {
            this.requete = '';
            this.selection = 0;
        },
    }"
    x-show="$store.sidebar.isOpen"
    x-cloak
>
    <div style="position:relative">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"
            style="position:absolute;left:.7rem;top:50%;width:1rem;height:1rem;transform:translateY(-50%);color:#9ca3af;pointer-events:none">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>

        <input
            type="search"
            class="fi-nav-recherche-input"
            placeholder="Rechercher un menu…"
            aria-label="Rechercher dans le menu"
            autocomplete="off"
            spellcheck="false"
            x-model="requete"
            x-on:input="selection = 0"
            x-on:keydown.enter.prevent="ouvrir()"
            x-on:keydown.escape.prevent="effacer()"
            x-on:keydown.arrow-down.prevent="descendre()"
            x-on:keydown.arrow-up.prevent="monter()"
        >
    </div>

    <div class="fi-nav-recherche-resultats" x-show="requete.trim().length > 0">
        <template x-for="(lien, index) in resultats" :key="lien.url">
            <a :href="lien.url" class="fi-nav-recherche-lien" :data-actif="index === selection">
                <span x-text="lien.label"></span>
                <span class="fi-nav-recherche-groupe" x-show="lien.groupe" x-text="lien.groupe"></span>
            </a>
        </template>

        <template x-if="resultats.length === 0">
            <p class="fi-nav-recherche-vide">Aucun menu ne correspond.</p>
        </template>
    </div>
</div>
