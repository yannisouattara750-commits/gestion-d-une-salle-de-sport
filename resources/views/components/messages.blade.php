@if (session('succes'))
    <p class="message succes" role="status">{{ session('succes') }}</p>
@endif
@if (session('erreur'))
    <div class="message erreur" role="alert">
        <p>{{ session('erreur') }}</p>
        @if (session('details'))
            <ul>@foreach (session('details') as $ligne)<li>{{ $ligne }}</li>@endforeach</ul>
        @endif
    </div>
@endif
@if ($errors->has('fichier') || $errors->has('athlete_id') && ! request()->routeIs('paiements.*'))
    <p class="message erreur" role="alert">{{ $errors->first() }}</p>
@endif
