<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_if($user instanceof User && $user->suspended_at, 403);
        if ($user instanceof User && ! $user->is_approved) {
            return redirect()->route('registration.pending');
        }

        return $next($request);
    }
}
