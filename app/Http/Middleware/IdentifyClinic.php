<?php

namespace App\Http\Middleware;

use App\Models\Clinic;
use App\Support\CurrentClinic;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides the tenant for this request: the clinic in the URL on public pages
 * (/c/{clinic}), otherwise the logged-in staff member's clinic.
 *
 * Runs BEFORE route-model binding (see the priority list in bootstrap/app.php). If it ran
 * after, {patient} in a URL would be resolved before the clinic scope applies, and a staff
 * member could load another clinic's patient just by changing the id.
 */
class IdentifyClinic
{
    public function __construct(private readonly CurrentClinic $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route()?->parameter('clinic');

        if (is_string($slug)) {
            $clinic = Clinic::where('slug', $slug)->first();
            if ($clinic === null) {
                abort(404);
            }
            $this->current->set($clinic);
        } elseif ($request->user()?->clinic !== null) {
            $this->current->set($request->user()->clinic);
        }

        return $next($request);
    }
}
