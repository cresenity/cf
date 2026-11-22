<?php

class CApp_Auth_Action_CanonicalizeUsername {
    /**
     * Lowercase the username input before the credentials are checked.
     *
     * @param CHTTP_Request $request
     * @param callable      $next
     *
     * @return mixed
     */
    public function handle($request, $next) {
        $username = CApp_Auth::username();
        if ($request->has($username)) {
            $request->merge([$username => CApp_Auth::canonicalUsername($request->input($username))]);
        }

        return $next($request);
    }
}
