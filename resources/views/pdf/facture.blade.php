@extends('pdf.gabarit')
@php use App\Support\Format; use App\Models\Paiement; $ht = $paiement->hors_taxe; @endphp
@section('titre', $paiement->numero)
@section('corps')
<h1>Facture {{ $paiement->numero }}</h1>
<p>Date : {{ $paiement->date_paiement->format('d/m/Y') }}<br>Statut : <strong>{{ Paiement::STATUTS[$paiement->statut] }}</strong></p>
<h2>Client</h2><p>{{ $paiement->athlete->nom_complet }}<br>{{ $paiement->athlete->email }}</p>
<table><thead><tr><th>Objet</th><th class="nombre">Montant HT</th></tr></thead><tbody>
<tr><td>{{ $paiement->objet }}</td><td class="nombre">{{ Format::argent($ht) }}</td></tr>
<tr><td>TVA {{ Format::nombre($paiement->taux_tva) }} %</td><td class="nombre">{{ Format::argent($paiement->montant - $ht) }}</td></tr>
<tr class="total"><td>Total TTC</td><td class="nombre">{{ Format::argent($paiement->montant) }}</td></tr></tbody></table>
@if ($paiement->statut === 'paye')<p>Cette facture vaut reçu : montant réglé par {{ mb_strtolower(Paiement::MODES[$paiement->mode]) }} le {{ $paiement->date_paiement->format('d/m/Y') }}.</p>
@elseif ($paiement->statut === 'en_attente')<p>Montant restant à régler : {{ Format::argent($paiement->montant) }}.</p>
@else<p>Facture annulée. Aucun montant n'est dû.</p>@endif
@endsection
