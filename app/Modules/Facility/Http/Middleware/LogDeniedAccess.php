<?php

namespace App\Modules\Facility\Http\Middleware;

use App\Modules\Facility\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat percobaan membuka halaman Facility di luar peran (HTTP 403) ke facility.audit_logs
 * (FAC-AC-11.3, FAC-NF-08). Untuk aksi Livewire, lihat FacilityAccess::deny().
 */
class LogDeniedAccess
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() === Response::HTTP_FORBIDDEN) {
            $this->audit->log($request->user()?->id, 'access.denied', 'route', $request->route()?->getName(), null, [
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'role' => $request->user()?->role,
            ]);
        }

        return $response;
    }
}
