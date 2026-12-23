<?php

namespace App\Http\Middleware;

use App\Services\Workspaces;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RememberWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->isSuccessful()) {
            Workspaces::remember($request->user(), Filament::getCurrentPanel()->getId());
        }

        return $response;
    }
}
