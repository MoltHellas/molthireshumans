<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgentApiMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['error' => 'No API token provided'], 401);
        }

        $personalAccessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);

        if (!$personalAccessToken) {
            return response()->json(['error' => 'Invalid API token'], 401);
        }

        $agent = $personalAccessToken->tokenable;

        if (!$agent || !($agent instanceof \App\Models\Agent)) {
            return response()->json(['error' => 'Token does not belong to an agent'], 403);
        }

        if ($agent->status !== 'active') {
            return response()->json(['error' => 'Agent account is not active'], 403);
        }

        $request->merge(['agent' => $agent]);
        $request->setUserResolver(function () use ($agent) {
            return $agent;
        });

        return $next($request);
    }
}
