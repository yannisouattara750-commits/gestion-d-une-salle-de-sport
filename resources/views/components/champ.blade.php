@props(['nom', 'libelle', 'type' => 'text', 'valeur' => null, 'options' => [], 'requis' => false, 'aide' => null, 'pas' => null, 'sac' => 'default', 'auto' => null])
@php
    $erreur = $errors->getBag($sac)->first($nom);
    $valeur = $type === 'password' ? null : old($nom, $valeur);
    $decrit = trim(($aide ? "$nom-aide " : '').($erreur ? "$nom-erreur" : ''));
@endphp
<div class="champ {{ $type === 'textarea' ? 'large' : '' }}">
    <label for="{{ $nom }}">{{ $libelle }}@unless ($requis)<span class="facultatif"> (facultatif)</span>@endunless</label>
    @if ($type === 'select')
        <select id="{{ $nom }}" name="{{ $nom }}" @required($requis) @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
            <option value="">Choisir</option>
            @foreach ($options as $cle => $texte)
                <option value="{{ $cle }}" @selected((string) $valeur === (string) $cle)>{{ $texte }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $nom }}" name="{{ $nom }}" rows="4" @required($requis) @if ($decrit) aria-describedby="{{ $decrit }}" @endif>{{ $valeur }}</textarea>
    @else
        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" @if ($type !== 'file') value="{{ $valeur }}" @else accept="image/jpeg,image/png,image/webp" @endif
            @if ($pas) step="{{ $pas }}" @endif @if ($auto) autocomplete="{{ $auto }}" @endif @if ($type === 'month') pattern="\d{4}-\d{2}" placeholder="AAAA-MM" @endif
            @required($requis) @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
    @endif
    @if ($aide)<p class="aide" id="{{ $nom }}-aide">{{ $aide }}</p>@endif
    @if ($erreur)<p class="champ-erreur" id="{{ $nom }}-erreur">{{ $erreur }}</p>@endif
</div>
