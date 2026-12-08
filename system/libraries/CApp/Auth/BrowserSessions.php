<?php

/**
 * List and revoke a user's browser sessions; database session driver only. Opens no transaction.
 */
class CApp_Auth_BrowserSessions {
    /**
     * @var null|CSession_Handler_DatabaseSessionHandler
     */
    protected $handler;

    /**
     * @var int
     */
    protected $limit = 50;

    /**
     * @param null|SessionHandlerInterface $handler
     */
    public function __construct($handler = null) {
        $this->handler = $handler instanceof CSession_Handler_DatabaseSessionHandler ? $handler : null;
    }

    /**
     * Service for the current session handler.
     *
     * @return static
     */
    public static function make() {
        return new static(c::session()->getHandler());
    }

    /**
     * @return bool
     */
    public function isSupported() {
        return $this->handler !== null;
    }

    /**
     * Maximum number of sessions list() reads.
     *
     * @param int $limit
     *
     * @return $this
     */
    public function setLimit($limit) {
        $this->limit = max(1, (int) $limit);

        return $this;
    }

    /**
     * Active sessions of the user, newest first. `id` is an opaque handle for revoke(), never the session id.
     *
     * @param CAuth_AuthenticatableInterface $user
     * @param null|string                    $currentSessionId defaults to the current session
     *
     * @return array list of [id, ipAddress, browser, platform, lastActive (CCarbon), current]
     */
    public function list($user, $currentSessionId = null) {
        if (!$this->isSupported()) {
            return [];
        }
        $currentSessionId = $currentSessionId === null ? $this->currentSessionId() : $currentSessionId;

        return array_map(function ($row) use ($currentSessionId) {
            $userAgent = (string) $row->user_agent;

            return [
                'id' => $this->handle($row->key),
                'ipAddress' => $row->ip_address,
                'browser' => $userAgent !== '' ? CApp::browserName($userAgent) : null,
                'platform' => $userAgent !== '' ? CApp::platformName($userAgent) : null,
                'lastActive' => CCarbon::createFromTimestamp((int) $row->last_activity),
                'current' => $currentSessionId !== null && hash_equals((string) $row->key, (string) $currentSessionId),
            ];
        }, $this->activeQuery($user)->orderBy('last_activity', 'desc')->limit($this->limit)->get()->all());
    }

    /**
     * Delete one session of the user by its list() id. A device with a remember-me cookie signs in again; use revokeOthers() for that.
     *
     * @param CAuth_AuthenticatableInterface $user
     * @param string                         $id
     *
     * @return bool false when the session does not belong to the user
     */
    public function revoke($user, $id) {
        if (!$this->isSupported()) {
            return false;
        }
        foreach ($this->activeQuery($user)->pluck('key')->all() as $key) {
            if (hash_equals($this->handle($key), (string) $id)) {
                return $this->query()->where('key', $key)->where('user_id', $this->userId($user))->delete() > 0;
            }
        }

        return false;
    }

    /**
     * Check the password, log out other devices (remember-me cookies included) and delete the other session rows.
     *
     * @param CAuth_AuthenticatableInterface $user
     * @param string                         $password
     * @param null|CAuth_Guard_SessionGuard  $guard            guard whose user is $user; defaults to the default guard
     * @param null|string                    $currentSessionId defaults to the current session
     *
     * @return false|int deleted sessions, false when the password is wrong
     */
    public function revokeOthers($user, $password, $guard = null, $currentSessionId = null) {
        if (!c::hash()->check((string) $password, $user->getAuthPassword())) {
            return false;
        }
        $guard = $guard ?: c::auth()->guard();
        $guardUser = method_exists($guard, 'user') ? $guard->user() : null;
        if ($guardUser && $guardUser->getAuthIdentifier() == $user->getAuthIdentifier() && method_exists($guard, 'logoutOtherDevices')) {
            $guard->logoutOtherDevices($password);
        }
        if (!$this->isSupported()) {
            return 0;
        }
        $currentSessionId = $currentSessionId === null ? $this->currentSessionId() : $currentSessionId;
        $query = $this->query()->where('user_id', $this->userId($user));
        if ($currentSessionId !== null) {
            $query->where('key', '!=', $currentSessionId);
        }

        return (int) $query->delete();
    }

    /**
     * @param CAuth_AuthenticatableInterface $user
     *
     * @return CDatabase_Query_Builder
     */
    protected function activeQuery($user) {
        return $this->query()
            ->where('user_id', $this->userId($user))
            ->where('last_activity', '>=', CCarbon::now()->getTimestamp() - $this->handler->getLifetime());
    }

    /**
     * @return CDatabase_Query_Builder
     */
    protected function query() {
        return $this->handler->getConnection()->table($this->handler->getTable());
    }

    /**
     * @param string $sessionId
     *
     * @return string
     */
    protected function handle($sessionId) {
        return hash_hmac('sha256', 'browser-session|' . $sessionId, (string) CF::config('app.key'));
    }

    /**
     * @param CAuth_AuthenticatableInterface $user
     *
     * @return mixed
     */
    protected function userId($user) {
        return $user->getAuthIdentifier();
    }

    /**
     * @return null|string
     */
    protected function currentSessionId() {
        try {
            return c::session()->getId();
        } catch (Throwable $e) {
            return null;
        }
    }
}
