<?php

namespace App\Support;

class Format
{
    public static function argent(mixed $valeur): string
    {
        return $valeur === null ? '' : number_format((float) $valeur, config('salle.decimales'), ',', ' ').' '.config('salle.devise');
    }

    public static function nombre(mixed $valeur): string
    {
        return $valeur === null ? '' : rtrim(rtrim(number_format((float) $valeur, 2, ',', ' '), '0'), ',');
    }
}
