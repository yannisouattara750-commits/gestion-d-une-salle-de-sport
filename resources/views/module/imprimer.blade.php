<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><title>{{ $titre }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}"><script src="{{ asset('js/app.js') }}" defer></script></head>
<body class="impression" data-impression>
<h1>{{ $titre }}</h1><p>{{ config('salle.nom') }}, le {{ now()->format('d/m/Y') }}. {{ $elements->count() }} ligne(s).</p>
<table><thead><tr>@foreach ($colonnes as $c)<th>{{ $c['libelle'] }}</th>@endforeach</tr></thead>
<tbody>@foreach ($elements as $e)<tr>@foreach ($colonnes as $c)<td>{{ ($c['valeur'])($e) }}</td>@endforeach</tr>@endforeach</tbody></table>
</body></html>
