@extends('pdf.gabarit')
@section('titre', 'Feuille de présence')
@section('corps')
<h1>Feuille de présence</h1>
<p><strong>{{ $seance->titre }}</strong>, le {{ $seance->debut->format('d/m/Y à H:i') }} ({{ $seance->duree }} min)<br>{{ $seance->salle->nom }}@if ($seance->coach), avec {{ $seance->coach->name }}@endif</p>
<table><thead><tr><th>Nom</th><th>Prénom</th><th>Présent</th><th>Signature</th></tr></thead><tbody>
@forelse ($athletes as $a)<tr><td>{{ $a->nom }}</td><td>{{ $a->prenom }}</td><td>{{ $a->pivot->present ? 'Oui' : '' }}</td><td></td></tr>@empty<tr><td colspan="4">Aucun inscrit</td></tr>@endforelse
</tbody></table>
@endsection
