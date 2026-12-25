@extends('pdf.gabarit')
@section('titre', $titre)
@section('corps')
<h1>{{ $titre }}</h1><p class="gris">{{ $elements->count() }} ligne(s)</p>
<table><thead><tr>@foreach ($colonnes as $c)<th>{{ $c['libelle'] }}</th>@endforeach</tr></thead>
<tbody>@foreach ($elements as $e)<tr>@foreach ($colonnes as $c)<td>{{ ($c['valeur'])($e) }}</td>@endforeach</tr>@endforeach</tbody></table>
@endsection
