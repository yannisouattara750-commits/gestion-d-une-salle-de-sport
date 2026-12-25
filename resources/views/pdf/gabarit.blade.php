<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><title>@yield('titre')</title>
<style>
@page { margin: 16mm 15mm; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #17212b; line-height: 1.45; }
h1 { font-size: 20px; margin: 0 0 4px; color: #123a78; }
h2 { font-size: 12px; margin: 18px 0 6px; }
table { width: 100%; border-collapse: collapse; }
th, td { text-align: left; padding: 6px 7px; border-bottom: 1px solid #cfd6dd; vertical-align: top; }
thead th { background: #123a78; color: #fff; }
.nombre { text-align: right; }
.tete { margin-bottom: 22px; } .tete td { border: 0; padding: 0; }
.total td { font-weight: bold; font-size: 13px; border-bottom: 0; border-top: 2px solid #123a78; }
.gris { color: #55616c; } .cle { width: 38%; color: #55616c; }
.signature { margin-top: 40px; }
</style></head><body>
<table class="tete"><tr><td><strong>{{ config('salle.nom') }}</strong><br>{{ config('salle.adresse') }}@if (config('salle.identifiant'))<br>{{ config('salle.identifiant') }}@endif</td><td class="nombre gris">Édité le {{ now()->format('d/m/Y') }}</td></tr></table>
@yield('corps')
</body></html>
