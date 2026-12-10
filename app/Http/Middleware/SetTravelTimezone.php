<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTravelTimezone
{
    /**
     * Enforce Saudi Arabia (Asia/Riyadh) timezone for Umrah & Travel routes
     * and dedicated Umrah Travel agency shops.
     */
    public function handle(Request $request, Closure $next, string $scope = 'travel'): Response
    {
        $isTravelRoute = $scope === 'travel' || $request->is('travel', 'travel/*');
        $isTravelOnlyShop = auth()->check()
            && shop_has_module('travel_tourism')
            && !shop_has_module('job_orders');

        if ($isTravelRoute || $isTravelOnlyShop) {
            $tz = travel_timezone();
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
        }

        return $next($request);
    }
}
