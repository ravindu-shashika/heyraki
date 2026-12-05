<?php

namespace App\Http\Middleware;

use App\Models\Member;
use App\Models\MemberToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = self::resolveMember($request);

        if (! $member) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('member', $member);

        return $next($request);
    }

    public static function resolveMember(Request $request): ?Member
    {
        $token = MemberToken::findByPlainToken($request->bearerToken());
        if (! $token || ! $token->member) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('member_token', $token);

        return $token->member;
    }
}
