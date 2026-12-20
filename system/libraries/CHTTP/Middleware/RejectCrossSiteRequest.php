<?php

/**
 * Rejects state-changing requests sent from another site (CSRF) to cookie-authenticated endpoints. Not registered by default.
 */
class CHTTP_Middleware_RejectCrossSiteRequest {
    const MODE_ENFORCE = 'enforce';

    const MODE_REPORT = 'report';

    const MODE_OFF = 'off';

    /**
     * @var string[]
     */
    protected $safeMethods = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * Path patterns (CHTTP_Request::is) that are never checked, merged with app.security.cross_site_except.
     *
     * @var string[]
     */
    protected $except = [];

    /**
     * Enforce, report or off; null reads app.security.cross_site_mode (default enforce).
     *
     * @var null|string
     */
    protected $mode = null;

    /**
     * Check only requests carrying the session cookie; null reads app.security.cross_site_session_cookie_only (default false).
     *
     * @var null|bool
     */
    protected $sessionCookieOnly = null;

    /**
     * @param CHTTP_Request $request
     * @param Closure       $next
     *
     * @return mixed
     */
    public function handle($request, $next) {
        $mode = $this->mode();
        if ($mode === static::MODE_OFF || !$this->shouldReject($request)) {
            return $next($request);
        }
        if ($mode === static::MODE_REPORT) {
            $this->report($request);

            return $next($request);
        }

        throw new CHTTP_Exception_HttpException(403, c::__('Cross-site request rejected.'));
    }

    /**
     * True when the request is a cross-site write this middleware would block.
     *
     * @param CHTTP_Request $request
     *
     * @return bool
     */
    public function shouldReject($request) {
        if (in_array(strtoupper($request->method()), $this->safeMethods, true)) {
            return false;
        }
        if ($this->sessionCookieOnly() && !$request->cookies->has((string) carr::get(CSession::manager()->getSessionConfig(), 'name', 'cfsession'))) {
            return false;
        }
        foreach ($this->except() as $pattern) {
            if ($request->is($pattern)) {
                return false;
            }
        }

        return static::isCrossSite($request);
    }

    /**
     * True when the browser marks the request as coming from another site; requests without browser headers pass.
     *
     * @param CHTTP_Request $request
     *
     * @return bool
     */
    public static function isCrossSite($request) {
        $fetchSite = cstr::lower((string) $request->header('Sec-Fetch-Site'));
        if ($fetchSite !== '') {
            return !in_array($fetchSite, ['same-origin', 'none'], true);
        }
        $origin = (string) $request->header('Origin');
        if ($origin === '') {
            return false;
        }
        if ($origin === 'null') {
            return true;
        }

        return cstr::lower((string) parse_url($origin, PHP_URL_HOST)) !== cstr::lower((string) $request->getHost());
    }

    /**
     * @return string
     */
    protected function mode() {
        $mode = $this->mode !== null ? $this->mode : CF::config('app.security.cross_site_mode', static::MODE_ENFORCE);
        $mode = cstr::lower((string) $mode);

        return in_array($mode, [static::MODE_REPORT, static::MODE_OFF], true) ? $mode : static::MODE_ENFORCE;
    }

    /**
     * @return string[]
     */
    protected function except() {
        return array_merge($this->except, (array) CF::config('app.security.cross_site_except', []));
    }

    /**
     * @return bool
     */
    protected function sessionCookieOnly() {
        return (bool) ($this->sessionCookieOnly !== null ? $this->sessionCookieOnly : CF::config('app.security.cross_site_session_cookie_only', false));
    }

    /**
     * Logs a would-be rejection at most once per path and origin per hour.
     *
     * @param CHTTP_Request $request
     *
     * @return void
     */
    protected function report($request) {
        $path = $request->path();
        $origin = (string) $request->header('Origin');
        try {
            if (!c::cache()->add('cf:cross-site:' . sha1($path . '|' . $origin), 1, 3600)) {
                return;
            }
        } catch (Throwable $e) {
            // log anyway when the cache is unavailable
        }
        CLogger::channel()->warning('cross-site request (report) ' . json_encode([
            'method' => $request->method(),
            'path' => $path,
            'sec_fetch_site' => $request->header('Sec-Fetch-Site'),
            'origin' => $origin,
            'referer_host' => parse_url((string) $request->header('Referer'), PHP_URL_HOST),
            'ua' => substr((string) $request->userAgent(), 0, 120),
        ]));
    }
}
