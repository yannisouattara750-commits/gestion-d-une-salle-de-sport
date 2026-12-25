@extends('pdf.gabarit')
@section('titre', $module->nommer($element))
@section('corps')
<p class="gris">{{ $singulier }}</p><h1>{{ $module->nommer($element) }}</h1>
<table>@foreach ($details as $l => $v)<tr><td class="cle">{{ $l }}</td><td>{{ $v ?? '–' }}</td></tr>@endforeach</table>
@endsection
