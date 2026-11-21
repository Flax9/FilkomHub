<?php

namespace App\Modules\Auth\Presentation\Http\Middleware;

use App\Modules\Auth\Contracts\IdentityContract;
use App\Shared\Audit\AuditTrail;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC berbasis peran (PLT-NF-04, FAC-AC-11.2).
 * Pemakaian di rute: ->middleware('role:admin_sarpras,admin_lab')
 * Akses di luar hak ditolak HTTP 403 dan dicatat di auth.audit_logs.
 */
final class EnsureRole
{
    public function __construct(private readonly IdentityContract $identity) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $me = $this->identity->current();

        if ($me === null || ! $me->hasRole(...$roles)) {
            AuditTrail::record('auth', $me?->id, 'akses_ditolak', $request->method().' '.$request->path(), null, ['butuh_peran' => $roles]);

            abort(403);
        }

        return $next($request);
    }
}
