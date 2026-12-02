<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    /** Recibe petición autenticada y exige rol vigente antes de cualquier acción de categorías. */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Solo el administrador puede gestionar categorías.');
        return $next($request);
    }
}
