<?php

namespace App\Http\Middleware;

use App\Support\Referrals;
use Closure;
use Illuminate\Http\Request;

/** Remembers ?ref=CODE from a shared link so the discount is applied at checkout. */
class CaptureReferral
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && is_string($code = $request->query('ref')) && Referrals::enabled()) {
            if ($referrer = Referrals::find($code)) {
                $request->session()->put('ref', $referrer->code);
            }
        }

        return $next($request);
    }
}
