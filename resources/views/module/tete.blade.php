<p class="retour"><a href="{{ route($route.'.index') }}">Retour à la liste</a></p>
<div class="entete">
    <h1>{{ $module->nommer($element) }}</h1>
    <div class="boutons">
        @if ($document)<a class="bouton" href="{{ route($route.'.document', $element->id) }}">{{ $document }}</a>@endif
        <button type="button" class="bouton" data-imprime>Imprimer</button>
        @if ($module->autorise($element))
            <a class="bouton principal" href="{{ route($route.'.edit', $element->id) }}">Modifier</a>
            @unless ($route === 'comptes' && $element->id === auth()->id())
            <form method="post" action="{{ route($route.'.destroy', $element->id) }}" data-confirme="Supprimer {{ $module->nommer($element) }} ? Cette action est définitive.">@csrf @method('delete')<button class="bouton danger">Supprimer</button></form>
            @endunless
        @endif
    </div>
</div>
