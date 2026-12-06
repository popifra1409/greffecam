<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport Consolidé des Séquestres</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 3px solid #000;
        }

        .header h1 { font-size: 15pt; font-weight: bold; text-transform: uppercase; }
        .header h2 { font-size: 11pt; font-weight: normal; color: #333; }

        .titre-document {
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            background-color: #f0f0f0;
            border: 2px solid #2563eb;
        }

        .titre-document h1 { font-size: 13pt; }
        .titre-document .type { font-size: 10pt; font-weight: bold; margin-top: 4px; }
        .periode { font-size: 9pt; color: #666; margin-top: 5px; }

        .etat-vide {
            margin: 40px auto;
            padding: 25px;
            width: 70%;
            text-align: center;
            border: 2px dashed #999;
            color: #444;
        }

        .etat-vide strong { display: block; font-size: 12pt; margin-bottom: 8px; }

        table.rapport {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            table-layout: fixed;
        }

        table.rapport th {
            background-color: #f0f0f0;
            padding: 4px;
            text-align: left;
            vertical-align: bottom;
            font-weight: bold;
            border: 1px solid #ddd;
            font-size: 7.5pt;
        }

        table.rapport td {
            padding: 4px;
            border: 1px solid #ddd;
            font-size: 7.5pt;
            word-wrap: break-word;
        }

        table.rapport tfoot td {
            font-weight: bold;
            background-color: #f0f0f0;
        }

        .text-right { text-align: right; white-space: nowrap; }
        .montant-positif { color: #166534; }
        .montant-negatif { color: #991b1b; }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 7pt;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    @php
        $nbColonnesMonnaie = ($afficheEntrees ? 1 : 0)
            + ($afficheSorties ? 2 : 0)
            + ($afficheSoldes ? 2 : 0);
    @endphp

    <div class="header">
        <h1>République du Cameroun</h1>
        <h2>Paix - Travail - Patrie</h2>
    </div>

    <div class="titre-document">
        <h1>RAPPORT CONSOLIDÉ DES SÉQUESTRES</h1>
        <div class="type">{{ $libelleType }}</div>
        <div class="periode">
            @if($dateDebut || $dateFin)
                Période : {{ $dateDebut ? \Carbon\Carbon::parse($dateDebut)->format('d/m/Y') : '...' }}
                au {{ $dateFin ? \Carbon\Carbon::parse($dateFin)->format('d/m/Y') : '...' }}
            @else
                Toutes périodes confondues
            @endif
            @if($afficheSoldes) — {{ $libelleSolde }} @endif
        </div>
    </div>

    @if($sequestres->isEmpty())
        <div class="etat-vide">
            <strong>
                {{ $typeRapport === 'soldes' ? 'Aucun séquestre trouvé' : 'Aucun mouvement sur la période sélectionnée' }}
            </strong>
            <p>
                {{ match ($typeRapport) {
                    'entrees' => 'Aucune entrée n’a été enregistrée sur cette période. Élargissez la période ou choisissez « Entrées, sorties et soldes ».',
                    'sorties' => 'Aucune sortie n’a été enregistrée sur cette période. Élargissez la période ou choisissez « Entrées, sorties et soldes ».',
                    'soldes' => 'Aucun séquestre ne correspond aux filtres de statut ou de nature.',
                    default => 'Aucune entrée, sortie ou précompte n’a été enregistré sur cette période. Élargissez la période pour afficher les soldes.',
                } }}
            </p>
        </div>
    @else
        <table class="rapport">
            <colgroup>
                <col style="width: 12%">
                <col style="width: 24%">
                <col style="width: 10%">
                <col style="width: 8%">
                @for($i = 0; $i < $nbColonnesMonnaie; $i++)
                    <col>
                @endfor
            </colgroup>
            <thead>
                <tr>
                    <th>N° Dossier Séquestre</th>
                    <th>Intitulé</th>
                    <th>Nature</th>
                    <th>Statut</th>
                    @if($afficheEntrees)
                        <th class="text-right">Entrées (période)</th>
                    @endif
                    @if($afficheSorties)
                        <th class="text-right">Sorties (période)</th>
                        <th class="text-right">Montant Séquestre (période)</th>
                    @endif
                    @if($afficheSoldes)
                        <th class="text-right">{{ $libelleOuverture }}</th>
                        <th class="text-right">{{ $libelleSolde }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($sequestres as $sequestre)
                <tr>
                    <td>{{ $sequestre->numero_dossier_sequestre }}</td>
                    <td>{{ $sequestre->intitule }}</td>
                    <td>{{ $sequestre->natureSequestre?->libelle ?? '-' }}</td>
                    <td>{{ $sequestre->statutSequestre?->libelle ?? '-' }}</td>
                    @if($afficheEntrees)
                        <td class="text-right montant-positif">{{ number_format($sequestre->total_entrees_periode, 0, ',', ' ') }}</td>
                    @endif
                    @if($afficheSorties)
                        <td class="text-right montant-negatif">{{ number_format($sequestre->total_sorties_periode, 0, ',', ' ') }}</td>
                        <td class="text-right">{{ number_format($sequestre->total_precompte_periode, 0, ',', ' ') }}</td>
                    @endif
                    @if($afficheSoldes)
                        <td class="text-right">{{ number_format($sequestre->solde_ouverture, 0, ',', ' ') }}</td>
                        <td class="text-right"><strong>{{ number_format($sequestre->solde_arrete, 0, ',', ' ') }}</strong></td>
                    @endif
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right">TOTAUX GÉNÉRAUX :</td>
                    @if($afficheEntrees)
                        <td class="text-right">{{ number_format($totalEntrees, 0, ',', ' ') }}</td>
                    @endif
                    @if($afficheSorties)
                        <td class="text-right">{{ number_format($totalSorties, 0, ',', ' ') }}</td>
                        <td class="text-right">{{ number_format($totalPrecompte, 0, ',', ' ') }}</td>
                    @endif
                    @if($afficheSoldes)
                        <td class="text-right">{{ number_format($totalOuverture, 0, ',', ' ') }}</td>
                        <td class="text-right">{{ number_format($totalSolde, 0, ',', ' ') }}</td>
                    @endif
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="footer">
        Rapport généré le {{ $dateImpression->format('d/m/Y à H:i') }} —
        {{ $sequestres->count() }} séquestre(s) inclus dans ce rapport
    </div>
</body>
</html>
