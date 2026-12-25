<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnTetesSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        // Les pages d'erreur détaillées de Laravel (mode débogage) ont besoin de scripts intégrés.
        if (! ($reponse->getStatusCode() >= 500 && config('app.debug'))) {
            $reponse->headers->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        }
        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('X-Frame-Options', 'DENY');
        $reponse->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $reponse->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');
        if ($request->user()) {
            $reponse->headers->set('Cache-Control', 'no-store, private');
        }
        if ($request->isSecure()) {
            $reponse->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $reponse;
    }
}
