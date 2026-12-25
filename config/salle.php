<?php

return [
    'nom' => env('SALLE_NOM', 'Salle de sport'),
    'adresse' => env('SALLE_ADRESSE', ''),
    'identifiant' => env('SALLE_IDENTIFIANT', ''),
    'devise' => env('SALLE_DEVISE', '€'),
    'decimales' => (int) env('SALLE_DECIMALES', 2),
];
