# Session

Every web request starts a session by default. Configure it in `default/config/session.php` of your app; anything you leave out falls back to `system/config/session.php`.

---

### Configuration Keys

| Key | Default | Meaning |
|---|---|---|
| `driver` | `file` | `file`, `cookie`, `database`, `redis`, `apc`, `memcached`, `dynamodb`, `array`, or a custom driver. PHP `null` (not the string) disables the session. |
| `lifetime` | `120` | Minutes a session stays valid. |
| `expire_on_close` | `false` | End the session when the browser closes. |
| `encrypt` | `false` | Encrypt the payload. The `cookie` driver always encrypts. |
| `files` | `temp/session` | Folder for the `file` driver. |
| `connection` | | Database or Redis connection for those drivers. |
| `store` | | Cache store for `apc`, `memcached` and `dynamodb` (defaults to the store named like the driver). |
| `table` | `session` | Table for the `database` driver. |
| `cookie` | `cfsession` | Session cookie name. |
| `path`, `domain` | `/`, `null` | Cookie path and domain. |
| `secure` | `null` | Send the cookie over HTTPS only. |
| `http_only` | `true` | Hide the cookie from JavaScript. |
| `same_site` | `null` | `lax`, `strict`, `none` or `null`. |
| `partitioned` | `false` | Mark the cookie as partitioned (CHIPS), for a session used inside a cross-site iframe. |
| `lottery` | `2` | Chance out of 100 (or `[hits, out_of]`) that a request runs garbage collection. |
| `stateless_paths` | `[]` | Paths served without a session, see below. |

Older key names still work: `expiration` (seconds, instead of `lifetime` in minutes), `encryption`, `name`, `httponly`, `gc_probability` and `storage`. When both are set, the newer name wins.

For the `database` driver, `phpcf session:table` prints the table SQL; add `--run` to create it.

---

### Session Cache

`$session->cache()` (or `c::cache()->store('session')`) is a cache repository stored inside the user's session, for values that belong to one visitor and should disappear with the session:

```php
$rates = c::session()->cache()->remember('rates', 300, function () {
    return fetchRates();
});
```

---

### Custom Drivers

```php
CSession::manager()->extend('mystore', function (array $config, $driver) {
    return new MySessionHandler($config['lifetime'] * 60);   // any SessionHandlerInterface
});
```

Register it in your app's `bootstrap.php`, then set `'driver' => 'mystore'`.

---

### Paths Without a Session

`stateless_paths` lists request paths (patterns as in `c::request()->is()`) that skip the session middleware completely. Matching requests do not read or write the session store and their responses carry no session cookie.

```php
return [
    'stateless_paths' => ['mcp', '.well-known/*', 'callback/xendit/*', 'health/check'],
];
```

Use it for endpoints that authenticate themselves or need no user state:

- MCP servers and APIs that use bearer tokens
- Webhooks from third parties
- OAuth metadata (`.well-known/*`)
- Health checks, short-link redirects, `robots.txt`, `sitemap.xml`

The default `[]` changes nothing. `cresenity/auth/ping` is always served without a session.

#### What Stops Working on a Stateless Path

These fail silently, so check the controller before adding its path:

- **Login state**: the default `web` guard reads the session, so `c::auth()` always sees a guest.
- **Forms**: no CSRF token is created, so a POST form rendered on the page cannot be submitted.
- **Flash messages**: `cmsg` messages and validation errors from a redirect never arrive.
- **Back links**: `redirect()->back()` and the previous URL are unknown.
- **Session locks**: route-level session blocking does not apply; use a cache lock.
- **JavaScript**: no session or `XSRF-TOKEN` cookie is set for scripts that read them.

An endpoint that needs any of these is not a candidate.
