# laravel-social-login

Social login for Laravel where every provider is one entry in a JSON file. Google, Facebook, GitHub, LinkedIn, Apple, Microsoft, X, GitLab, Discord, and anything else that speaks OAuth 2.0 or OpenID Connect.

- One JSON file decides which providers exist, their credentials, their scopes, and how their payload maps to a user.
- One profile object comes back, the same shape from every provider, so your app never branches on the provider name.
- A provider you turn off has no routes, no button, no API entry, and its URL is a plain 404.
- Adding a provider is a JSON object. No class, no config file, no code.

Requires PHP 8.2+ and Laravel 11 or 12.

## Install

```bash
composer require 0x15b3f/laravel-social-login
php artisan vendor:publish --tag=social-login-config
```

That publishes `config/social-login.json` with all nine providers already filled in and every one turned off. Fill in the credentials you have, set `enabled` to `true` for the ones you want, then:

```bash
php artisan social-login:check
```

It prints each provider, whether it is on, what is missing, and the callback URL to paste into that provider's console.

## Quick start with Google

```json
"google": {
    "enabled": true,
    "client_id": "${GOOGLE_CLIENT_ID}",
    "client_secret": "${GOOGLE_CLIENT_SECRET}"
}
```

`${GOOGLE_CLIENT_ID}` is read from the environment, so the JSON file never holds a secret and can be committed. Everything else for Google (endpoints, scopes, mapping) already sits in the file.

Two routes now exist:

```
GET /auth/google/redirect
GET /auth/google/callback
```

Put a button anywhere:

```blade
<x-social-login-buttons />
```

And handle the result in the callback. The package puts the profile in the session as `social_login` and redirects to `after_login`:

```php
Route::get('/dashboard', function () {
    $profile = session('social_login');

    // $profile['email'], $profile['name'], $profile['avatar_url'], ...
});
```

If you would rather do it yourself, skip the built-in routes and call the manager:

```php
use SocialLogin\Facades\SocialLogin;

$result = SocialLogin::callback('google', $request);

$result->profile->email;
$result->profile->isComplete();
$result->tokens->accessToken;
```

## The JSON file

Two blocks: `settings` and `providers`. The full key list is in [spec/API.md](spec/API.md), and `schema/social-login.schema.json` makes your editor check the file as you type.

```json
{
    "settings": {
        "routes": { "enabled": true, "prefix": "auth", "middleware": ["web"], "after_login": "/dashboard", "after_failure": "/login" },
        "api": { "enabled": true, "prefix": "api/social", "middleware": ["api"] },
        "security": { "state_ttl": 600 },
        "profile": { "require": ["email"] }
    },
    "providers": {
        "github": {
            "enabled": true,
            "client_id": "${GITHUB_CLIENT_ID}",
            "client_secret": "${GITHUB_CLIENT_SECRET}",
            "scopes": ["read:user", "user:email"]
        }
    }
}
```

Your file is merged on top of the package defaults for the same provider. Keys you set win; lists replace; anything you leave out keeps the default. That is how a package update can fix an endpoint you never touched without overwriting your credentials.

## Providers

Every provider below ships in the stub with its real endpoints and its quirks handled.

| Provider | Protocol | Callback | Phone | Notes |
| --- | --- | --- | --- | --- |
| google | OpenID Connect | GET | no | `hd` and `prompt` go in `authorize_params` |
| facebook | OAuth2 + Graph | GET | no | email can be missing; Graph version is a JSON key (`v25.0` by default, supported to July 2028) |
| github | OAuth2 | GET | no | private email needs the second call, already wired |
| linkedin | OpenID Connect | GET | no | the app needs the "Sign In with LinkedIn using OpenID Connect" product |
| apple | OpenID Connect | POST | no | `client_secret` is a JWT signed with your `.p8`; the name arrives only on the first login |
| microsoft | OpenID Connect | GET | sometimes | `mobilePhone` from Graph, often empty; tenant is `${MICROSOFT_TENANT:-common}` |
| x | OAuth2 | GET | no | PKCE is mandatory, token endpoint uses Basic auth |
| gitlab | OpenID Connect | GET | no | works on a self-hosted instance, change the URLs or set `discovery_url` |
| discord | OpenID Connect | GET | no | `identify` plus `email` is all you need |

### Google

1. Create an OAuth client in the Google Cloud console, type "Web application".
2. Add `https://your-app.test/auth/google/callback` as an authorized redirect URI.
3. Copy the client id and secret into `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.

### Facebook

1. Create an app at developers.facebook.com, add the Facebook Login product.
2. Set the valid OAuth redirect URI to `https://your-app.test/auth/facebook/callback`.
3. `FACEBOOK_CLIENT_ID` and `FACEBOOK_CLIENT_SECRET`. Facebook only returns an email if the account has one; a phone-only account comes back with `email: null`, which is not an error.

### GitHub

1. Settings, Developer settings, OAuth Apps, New OAuth App.
2. Callback URL `https://your-app.test/auth/github/callback`.
3. `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET`.

GitHub hides the email of anyone who keeps it private. The package calls `/user/emails` and takes the primary verified address. From 5 January 2027 new OAuth apps only get expiring tokens, so store the refresh token if you need the token later.

### LinkedIn

1. Create an app, then request the "Sign In with LinkedIn using OpenID Connect" product. Without it the scopes are rejected with `unauthorized_scope_error`, which does not explain itself.
2. Redirect URL `https://your-app.test/auth/linkedin/callback`.

### Apple

1. In the Apple developer account, create a Services ID for the web, and a key with Sign in with Apple enabled. Download the `.p8` once; Apple will not give it again.
2. Set the return URL to `https://your-app.test/auth/apple/callback`, on a real domain. Apple refuses `localhost` and plain `http`.
3. Point `APPLE_KEY_PATH` at the `.p8` file, and set `APPLE_KEY_ID`, `APPLE_TEAM_ID`, `APPLE_CLIENT_ID`.

Apple posts the callback instead of redirecting with a query string, which is why the route accepts `POST`. It also sends the user's name only on the first authorization and never again, so save the profile when you first get it.

### Microsoft

1. Register an app in Entra ID, add the web platform, redirect URI `https://your-app.test/auth/microsoft/callback`.
2. Create a client secret, set `MICROSOFT_CLIENT_ID`, `MICROSOFT_CLIENT_SECRET`, and `MICROSOFT_TENANT` if you are not multi-tenant.

### X

1. Create a project and an app in the X developer portal, set the callback `https://your-app.test/auth/x/callback`.
2. Set `X_CLIENT_ID` and `X_CLIENT_SECRET`. X returns no email, so the published stub has `"require": []` for it.

### GitLab

1. Preferences, Applications, add an application with the `openid profile email` scopes.
2. Redirect URI `https://your-app.test/auth/gitlab/callback`. For a self-hosted instance set `GITLAB_URL`.

### Discord

1. Developer portal, New Application, OAuth2, add the redirect `https://your-app.test/auth/discord/callback`.
2. Set `DISCORD_CLIENT_ID` and `DISCORD_CLIENT_SECRET`.

## The profile

Every provider ends up in one object:

```json
{
    "provider": "google",
    "provider_user_id": "109876543210987654321",
    "name": "Ismail Mohamed",
    "first_name": "Ismail",
    "last_name": "Mohamed",
    "nickname": null,
    "email": "ismail@example.com",
    "email_verified": true,
    "avatar_url": "https://lh3.googleusercontent.com/a/...",
    "phone": null,
    "phone_verified": false,
    "locale": "ar-EG",
    "gender": null,
    "birthdate": null,
    "missing": [],
    "raw": {},
    "claims": {}
}
```

`raw` is the provider payload untouched, in case you need a field that is not in the list. `claims` is the verified `id_token` when the provider sent one.

### About phone numbers

Most providers do not return one, and the package does not pretend they do:

| Provider | Phone |
| --- | --- |
| microsoft | maybe, from Graph `mobilePhone`, frequently empty |
| google, facebook, github, linkedin, apple, x, gitlab, discord | no |

So `phone` is `null` in the normal case, `phone_verified` is `false` unless the provider vouches for the number, and `missing` tells you what to ask for:

```php
if (in_array('phone', $result->profile->missing, true)) {
    return redirect()->route('profile.complete'); // your own screen
}
```

Requiring it is a config change: `"require": ["email", "phone"]`. Nothing throws; the profile simply reports what is missing. The package does not send SMS and does not verify numbers.

## The API

On by default, under `/api/social`. Turn it off with `"api": { "enabled": false }`.

```
GET  /api/social/providers            what to draw on a login screen
GET  /api/social/{provider}/redirect  authorize URL plus state
POST /api/social/{provider}/callback  code plus state, for a SPA
POST /api/social/{provider}/token     code plus PKCE verifier, for a mobile app
POST /api/social/{provider}/refresh   new tokens from a refresh token
```

`/providers` returns only the enabled ones, so a client that builds its buttons from it loses a disabled provider with no code change. Errors come back in one shape:

```json
{ "error": { "code": "invalid_state", "message": "The login session expired or was already used. Start again.", "provider": "google" } }
```

## Turning a provider off

Set `"enabled": false`, or delete the entry. Then clear the config cache.

That removes its routes (it disappears from `route:list`), its button, its entry in `/api/social/providers`, and its line in `SocialLogin::providers()`. The URL answers a plain 404. Credentials are not checked while it is off, so an empty entry is fine.

## Adding a provider

Any OAuth 2.0 or OpenID Connect service works as a JSON object. Spotify, for example:

```json
"spotify": {
    "enabled": true,
    "label": "Spotify",
    "client_id": "${SPOTIFY_CLIENT_ID}",
    "client_secret": "${SPOTIFY_CLIENT_SECRET}",
    "scopes": ["user-read-email", "user-read-private"],
    "authorize_url": "https://accounts.spotify.com/authorize",
    "token_url": "https://accounts.spotify.com/api/token",
    "userinfo_url": "https://api.spotify.com/v1/me",
    "token_auth": "client_secret_basic",
    "pkce": true,
    "map": { "id": "id", "email": "email", "name": "display_name", "avatar": "images.0.url" }
}
```

The routes exist on the next request.

Some providers need more than a JSON entry: OAuth 1.0, a signature instead of a code, a two step token exchange. Those need a class implementing `SocialLogin\Contracts\Provider`, pointed at from the entry with `"driver": "App\\Social\\SomeProvider"`. The engine does not know any provider by name.

## Security notes

- `state` is random, stored in the session, single use, and expires after `state_ttl`.
- PKCE is S256 only. The verifier never leaves the session in the browser flow.
- `id_token` signatures are checked against the provider's JWKS, and `iss`, `aud`, `exp` and `nonce` are checked too. A provider without a `jwks_uri` is never trusted for claims.
- The browser redirect proves nothing on its own; the code exchange is what proves the login.
- Redirect URIs must be `https` unless you turn on `allow_http_redirect_uri` for local development.
- Secrets live in the environment, not in the JSON file, and nothing secret is logged.

## Optional: identities

If you want the package to keep the link between a provider identity and your user, turn it on:

```json
"identities": { "enabled": true, "users": { "model": "App\\Models\\User" } }
```

```bash
php artisan vendor:publish --tag=social-login-migrations
php artisan migrate
```

```php
$result = SocialLogin::loginOrRegister('google', $request);

$result->user;
$result->isNewIdentity;
```

It creates a user only if you leave `create` on, fills only the columns you list in `fill`, never sets a password, and links to an existing account by email only when you turn on `link_by_email` and the provider says the email is verified. Off by default.

## Commands

```
php artisan social-login:check
php artisan social-login:providers --json
```

## Tests

```bash
composer test
```

The suite runs against mocked provider endpoints, so it needs no real credentials and no network. It covers the JSON repository and its merge rules, the profile mapper, PKCE, Apple's client secret, the router (which routes exist for which provider), the API responses, and the token exchange with a faked provider.

## Known gaps

- No provider has been tested against a live developer account yet. Apple needs a paid Apple developer account and a `.p8` key, so it is covered by tests with generated keys rather than a real login.
- X and LinkedIn gate their scopes behind app review or a product, so their live paths are documented but not verified end to end.
- Microsoft is the only provider that can return a phone number, and it is often empty.
- No token storage or refresh persistence unless the identities layer is on.
- No OAuth 1.0, no Telegram, no WhatsApp, no provider that needs a custom signature without a driver class.
- No account linking screen and no "unlink provider" endpoint.
- The tests exercise the router, the controllers and the engine directly. They have not been run inside a booted Laravel application yet, so the first `composer install` in a real app is that first run.
- Facebook's Graph version is pinned in the JSON. Bump it when Facebook retires v25.0 in July 2028.

## License

MIT. See [LICENSE](LICENSE).
