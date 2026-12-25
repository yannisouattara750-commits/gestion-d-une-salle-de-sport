@extends('pdf.gabarit')
@php use App\Support\Format; @endphp
@section('titre', 'Fiche de paie')
@section('corps')
<h1>Fiche de paie, {{ \Carbon\Carbon::createFromFormat('!Y-m', $fiche->periode)->translatedFormat('F Y') }}</h1>
<h2>Coach</h2><p>{{ $fiche->user->name }}<br>{{ $fiche->user->email }}</p>
<table><thead><tr><th>Élément</th><th class="nombre">Base</th><th class="nombre">Montant</th></tr></thead><tbody>
<tr><td>Heures</td><td class="nombre">{{ Format::nombre($fiche->heures) }} h à {{ Format::argent($fiche->taux_horaire) }}</td><td class="nombre">{{ Format::argent($fiche->heures * $fiche->taux_horaire) }}</td></tr>
<tr><td>Primes</td><td></td><td class="nombre">{{ Format::argent($fiche->primes) }}</td></tr>
<tr><td><strong>Brut</strong></td><td></td><td class="nombre"><strong>{{ Format::argent($fiche->brut) }}</strong></td></tr>
<tr><td>Retenues</td><td></td><td class="nombre">- {{ Format::argent($fiche->retenues) }}</td></tr>
<tr class="total"><td>Net à payer</td><td></td><td class="nombre">{{ Format::argent($fiche->net) }}</td></tr></tbody></table>
<p>{{ $fiche->statut === 'payee' ? 'Payée'.($fiche->date_versement ? ' le '.$fiche->date_versement->format('d/m/Y') : '') : 'À payer' }}.</p>
@endsection
