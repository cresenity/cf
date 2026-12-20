<?php

/**
 * Rejects state-changing requests sent from another site (CSRF) to cookie-authenticated endpoints. Not registered by default.
 */
class CHTTP_Middleware_RejectCrossSiteRequest {
    /**
     * @var string[]
     */
    protected $safeMethods = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * @param CHTTP_Request $request
     * @param Closure       $next
     *
     * @return mixed
     */
    public function handle($request, $next) {
        if (!in_array(strtoupper($request->method()), $this->safeMethods, true) && static::isCrossSite($request)) {
            throw new CHTTP_Exception_HttpException(403, c::__('Cross-site request rejected.'));
        }

        return $next($request);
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
}
