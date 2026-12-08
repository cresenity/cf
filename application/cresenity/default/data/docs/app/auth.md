# Application - Authentication

CApp provides a built-in authentication system with guards, providers, and session management. The API is similar to Laravel's authentication.

### Configuration

Authentication is configured in `config/auth.php`. The two key concepts are:

- **Guards** — define how users are authenticated for each request (e.g. session-based, token-based)
- **Providers** — define how users are retrieved from the database

```php
<?php
// system/config/auth.php (defaults)
return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],
];
```

### Requiring Login

Use `setLoginRequired()` to protect pages that require authentication:

```php
<?php
// In bootstrap.php (applies to all pages)
c::app()->setLoginRequired(true);

// In a specific controller
public function index() {
    $app = c::app();
    $app->setLoginRequired(true);
    // ...
}
```

When login is required and the user is not authenticated, CApp automatically renders the login view.

### Database Setup

The framework includes a default `CApp_Model_User` model for authentication. When creating a users table, ensure it has:

- A `password` column — minimum 60 characters (for bcrypt hashes)
- A `remember_token` column — minimum 100 characters (for "remember me" functionality)

### Checking Authentication

```php
// Check if user is logged in
if (c::auth()->check()) {
    // authenticated
}

// Check if user is a guest
if (c::auth()->guest()) {
    // not authenticated
}

// Get the authenticated user
$user = c::auth()->user();

// Get the authenticated user's ID
$id = c::auth()->id();
```

The `c::app()->user()` shorthand also returns the current user:

```php
$user = c::app()->user();
```

### Login

Authenticate a user with credentials using `attempt()`:

```php
<?php
public function login() {
    $request = c::request();

    if ($request->isMethod('post')) {
        $email = $request->input('email', '');
        $password = $request->input('password', '');
        $rememberMe = $request->boolean('remember-me');

        try {
            $success = c::app()->auth()->attempt(
                ['username' => $email, 'password' => $password],
                $rememberMe
            );

            if ($success) {
                return c::redirect('app/home');
            }

            return MyApp::jsonResponse(1, 'Invalid credentials');
        } catch (Exception $e) {
            return MyApp::jsonResponse(1, $e->getMessage());
        }
    }

    // Already logged in
    if (c::auth()->check()) {
        return c::redirect('app/home');
    }

    // Show login page
    return c::app();
}
```

### Logout

```php
<?php
public function logout() {
    c::auth()->logout();

    return c::redirect('home');
}
```

### Guards

Use a specific guard when your application has multiple authentication contexts (e.g. web users and API tokens):

```php
// Use the default guard
$user = c::auth()->user();

// Use a specific guard
$user = c::auth('api')->user();

// Via CApp
$user = c::app()->auth('admin')->user();
```

### Updating a Password

`CApp_Auth_Action_UpdateUserPassword` checks the current password, validates the new one, stores its hash and fires `CAuth_Event_PasswordUpdated`. It opens no transaction, so wrap it in the caller's own:

```php
$db = c::db();
$db->begin();
try {
    CApp_Auth_Action_UpdateUserPassword::make()
        ->logoutOtherDevices()                       // optional, needs the AuthenticateSession middleware
        ->update(c::app()->auth()->user(), c::request()->post());
    $db->commit();
} catch (CValidation_Exception $e) {
    $db->rollback();
    // $e->errors() is keyed by current_password / password
}
```

The input needs `current_password`, `password` and `password_confirmation`. The new password is checked with `CApp_Auth_PasswordRule` by default; `setPasswordRules([...])` replaces it, and `setPasswordAttribute('column')` changes the column written. Register a side effect that runs inside the same transaction after the hash is saved:

```php
CApp_Auth::updateUserPasswordsUsing(function ($user, array $input) {
    // e.g. sync the new password to another system
});
```

### Forgot and Reset Password

`CApp_Auth_PasswordReset` runs both steps on top of the password broker (`auth.passwords`, table `password_resets` by default). The user model implements `CAuth_Contract_CanResetPasswordInterface`; `CAuth_Concern_CanResetPasswordTrait` provides it, reading the `email` column and sending `CApp_Auth_Mail_ResetPassword`.

```php
class MyModel_User extends CModel implements CAuth_AuthenticatableInterface, CAuth_Contract_CanResetPasswordInterface {
    use CAuth_Concern_AuthenticatableTrait;
    use CAuth_Concern_CanResetPasswordTrait;
}

// step 1: send the link
$status = CApp_Auth_PasswordReset::make()
    ->throttle(c::request()->ip(), 5, 3600)          // optional, per key
    ->sendLink(c::request()->post('email'));
$status = CApp_Auth_PasswordReset::publicStatus($status);   // unknown account reads as sent

// step 2: the page the link opens posts token, email, password, password_confirmation
$db = c::db();
$db->begin();
try {
    $status = CApp_Auth_PasswordReset::make()->reset(c::request()->post());
    $db->commit();
} catch (CValidation_Exception $e) {
    $db->rollback();
}
```

Both methods return the broker status: `CAuth_Password_Broker::RESET_LINK_SENT`, `PASSWORD_RESET`, `INVALID_USER`, `INVALID_TOKEN`, `RESET_THROTTLED`, plus `CApp_Auth_PasswordReset::TOO_MANY_ATTEMPTS` when `throttle()` is exceeded (`availableIn()` gives the seconds left). The service maps status to no response; the controller decides between JSON and a redirect. `reset()` validates with `CApp_Auth_PasswordRule` (`setPasswordRules()` replaces it), stores the hash, sets a new remember token and fires `CAuth_Event_PasswordReset`. `setEmailAttribute()` and `setPasswordAttribute()` change the columns used.

The link defaults to `auth/password/reset/{token}?email=...`. Routes differ per app, so set your own, and register a side effect run after the hash is saved:

```php
CApp_Auth::createResetUrlUsing(function ($user, $token) {
    return c::url('app/password/reset/' . $token) . '?email=' . rawurlencode($user->getEmailForPasswordReset());
});
CApp_Auth::resetUserPasswordsUsing(function ($user, array $input) {
    // e.g. sync the new password to another system
});
```

To send a different email, override `sendPasswordResetNotification($token)` on the model.

### Email Verification

A user model implementing `CAuth_Contract_HasVerifyEmailInterface` with `CAuth_Concern_MustVerifyEmailTrait` (an `email_verified_at` column) gets a working `sendEmailVerificationNotification()`: it sends `CApp_Auth_Mail_VerifyEmail` with a signed link valid for `auth.verification.expire` minutes (60). `CApp_Auth_EmailVerification` wraps both steps:

```php
// resend from a "verify your email" page
$status = CApp_Auth_EmailVerification::make()
    ->throttle('verify:' . $user->getAuthIdentifier(), 6, 3600)   // optional
    ->send($user);   // VERIFICATION_LINK_SENT, ALREADY_VERIFIED or TOO_MANY_ATTEMPTS

// the page the link opens, default path auth/email/verify/{id}/{hash}, with the user logged in
public function verify($id = null, $hash = null) {
    $status = CApp_Auth_EmailVerification::make()->verify(c::auth()->user(), $id, $hash);
    // VERIFIED, ALREADY_VERIFIED or INVALID_LINK (bad signature, expired, other user or other email)
}
```

`verify()` checks the request signature, the user id and the sha1 of the email, then calls `markEmailAsVerified()` and fires `CAuth_Event_Verified`. Point the link at your own route with `CApp_Auth::createVerifyUrlUsing(function ($user) { ... })`; build it with `c::url()->temporarySignedUrl($path, $expiration)` to keep the signature check, or call `setCheckSignature(false)` on a link that is not signed.

`CAuth_Middleware_EnsureEmailIsVerified` blocks users without a verified email: JSON requests get a 403, others are redirected to `auth/email/verify` or the path given with `CAuth_Middleware_EnsureEmailIsVerified::redirectTo('app/verify')`.

Signed links work for any path, not only named routes: `c::url()->signedUrl($path, $query)` and `temporarySignedUrl($path, $expiration, $query)`, checked with `c::request()->hasValidSignature()`. The signature uses `app.key`, so set a unique `APP_KEY` per app.

### Browser Sessions

With the **database** session driver (`'driver' => 'database'` in `config/session.php`) a user can see where they are signed in and sign out other devices. Other drivers report `isSupported() === false` and an empty list.

```php
$sessions = CApp_Auth_BrowserSessions::make();
if ($sessions->isSupported()) {
    foreach ($sessions->list($user) as $session) {
        // id (opaque handle), ipAddress, browser, platform, lastActive (CCarbon), current (bool)
    }
}

$sessions->revoke($user, $id);                // one session, false when it is not the user's
$sessions->revokeOthers($user, $password);    // false on a wrong password, else the number deleted
```

`id` is an HMAC of the session id, never the id itself, so the list is safe to render. `revoke()` only deletes the session row: a device holding a remember-me cookie signs in again. `revokeOthers()` checks the password, calls the guard's `logoutOtherDevices()` (which also invalidates remember-me cookies) and deletes every other row of the user. Show IP addresses only to the account owner. `list()` skips sessions older than `session.expiration` and reads at most 50 rows (`setLimit()`).

The session table, with an index on `user_id` (add it to an existing table by hand):

```sql
CREATE TABLE session (
  `key` varchar(191) NOT NULL,
  user_id bigint unsigned NULL,
  ip_address varchar(45) NULL,
  user_agent text NULL,
  payload longtext NOT NULL,
  last_activity int NOT NULL,
  created datetime NULL,
  updated datetime NULL,
  PRIMARY KEY (`key`),
  KEY idx_user_id (user_id),
  KEY idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Auth Features

`app.auth.features` in `config/app.php` is a **list** of feature names, built from `CApp_Auth_Features`:

```php
<?php
return [
    'auth' => [
        'features' => [
            CApp_Auth_Features::resetPasswords(),
            CApp_Auth_Features::updatePasswords(),
            CApp_Auth_Features::twoFactorAuthentication(['confirm' => true]),
        ],
    ],
];
```

Most entries are only flags: listing one does not turn anything on by itself. What each feature actually has in the framework:

| Feature | In the framework |
|---|---|
| `twoFactorAuthentication()` | Read by the built-in login pipeline (challenge step) and by `optionEnabled()`; see [Two Factor Authentication](/docs/page/app/two-factor) |
| `updatePasswords()` | Flag only; use `CApp_Auth_Action_UpdateUserPassword` (see Updating a Password above) |
| `resetPasswords()` | Flag only; use `CApp_Auth_PasswordReset` (see Forgot and Reset Password above), the pages and controller are the app's own |
| `emailVerification()` | Flag only; use `CApp_Auth_EmailVerification` (see Email Verification above) |
| `registration()`, `updateProfileInformation()`, `teams()`, `profilePhotos()` | Flag only, no framework implementation |

Check a flag in your own code with `CApp_Auth_Features::enabled(CApp_Auth_Features::registration())`.

### Login Throttling

The built-in login pipeline locks a username + IP after 5 failed attempts for 60 seconds, and the two factor challenge does the same per user + IP. Both limits are configurable:

```php
<?php
return [
    'auth' => [
        'throttle' => [
            'login' => ['max_attempts' => 5, 'decay_seconds' => 60],
            'two_factor' => ['max_attempts' => 5, 'decay_seconds' => 60],
        ],
    ],
];
```

Any truthy `'limiters' => ['login' => ...]` value still turns the built-in login throttle off, leaving throttling to the app.

### Case-Insensitive Usernames

Set `'lowercase_username' => true` under `auth` to lowercase the username input before the built-in login pipeline looks the user up. This only works when the stored usernames are lowercase too, so migrate existing rows first. A custom login can apply the same rule with `CApp_Auth::canonicalUsername($value)`.
