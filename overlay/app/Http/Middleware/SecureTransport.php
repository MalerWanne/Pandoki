<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class SecureTransport
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && !$request->isSecure()) {
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                return redirect()->away('https://pandoki.de'.$request->getRequestUri(), 302);
            }
            abort(403, 'HTTPS erforderlich.');
        }
        if ($request->user() && $request->routeIs('world','world.*','worlds')
            && \Illuminate\Support\Facades\DB::table('pandoki_next_sanctions')->where('user_id',$request->user()->id)->where('until','>',now())->exists()) {
            abort(403,'Dein Zugang zur Spielwelt ist vorübergehend gesperrt.');
        }
        return $next($request);
    }
}
