<?php

/**
 * Block users whose email is not verified: JSON 403 for JSON requests, otherwise a redirect.
 */
class CAuth_Middleware_EnsureEmailIsVerified {
    /**
     * Middleware string with a redirect path, e.g. CAuth_Middleware_EnsureEmailIsVerified::redirectTo('app/verify').
     *
     * @param string $path
     *
     * @return string
     */
    public static function redirectTo($path) {
        return static::class . ':' . $path;
    }

    /**
     * @param CHTTP_Request $request
     * @param Closure       $next
     * @param null|string   $redirectToPath defaults to auth/email/verify
     *
     * @return mixed
     */
    public function handle($request, Closure $next, $redirectToPath = null) {
        $user = $request->user();
        if (!$user || ($user instanceof CAuth_Contract_HasVerifyEmailInterface && !$user->hasVerifiedEmail())) {
            if ($request->expectsJson()) {
                return CHTTP::responseFactory()->json(['message' => c::__('Your email address is not verified.')], 403);
            }

            return CHTTP::responseFactory()->redirectGuest(c::url($redirectToPath ?: 'auth/email/verify'));
        }

        return $next($request);
    }
}
