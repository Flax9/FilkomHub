<?php

namespace App\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi route untuk peran tertentu. Pemakaian: ->middleware('role:mahasiswa,dosen').
 * Pengguna yang belum masuk ditangani middleware 'auth' sebelum middleware ini.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $user->hasRole(...$roles), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
