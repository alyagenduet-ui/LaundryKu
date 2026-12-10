<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class RoleMiddleware {
    public function handle(Request $r, Closure $next, ...$roles) {
        if (!$r->user() || !in_array($r->user()->role, $roles)) {
            return response()->json(['message' => 'Kamu tidak punya akses.'], 403);
        }
        return $next($r);
    }
}
