@extends('pdf.gabarit')
@section('titre', "Attestation d'inscription")
@section('corps')
<h1>Attestation d'inscription</h1>
<p>{{ config('salle.nom') }} atteste que <strong>{{ $athlete->nom_complet }}</strong> est inscrit(e) depuis le {{ $athlete->date_inscription->format('d/m/Y') }}.</p>
<table>
@foreach (['Numéro' => $athlete->id, 'Salle' => $athlete->salle?->nom, 'Abonnement' => App\Models\Athlete::ABONNEMENTS[$athlete->abonnement], 'Fin de l\'abonnement' => $athlete->date_fin?->format('d/m/Y'), 'Statut' => App\Models\Athlete::STATUTS[$athlete->statut]] as $l => $v)<tr><td class="cle">{{ $l }}</td><td>{{ $v ?? '–' }}</td></tr>@endforeach
</table>
<p class="signature">Signature et cachet de la salle :</p>
@endsection
