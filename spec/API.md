# laravel-social-login: API specification

Status: draft for review. Nothing is built, pushed or published until this is approved.

Package: `0x15b3f/laravel-social-login` · namespace `SocialLogin\` · Laravel 11 / 12 · PHP 8.2+

---

## الخلاصة بالعربي

<div dir="rtl" class="ar">

باكدج لارافيل للدخول الاجتماعي، زي `laravel-egypt-payments` بالظبط في الشكل: محرّك واحد، ومزوّدين وراه، واختبارات، وREADME صادق بيقول الناقص.

- **كل حاجة بتتظبط من ملف JSON واحد**: كل مزوّد له `enabled: true/false` وبياناته. تشغيل مزوّد أو إيقافه، أو إضافة مزوّد جديد، مش محتاج تلمس كود.
- **مزوّدين جاهزين**: google, facebook, github, linkedin, apple, microsoft, x, gitlab, discord، كل واحد فيهم بعنواناته الحقيقية ومشاكله الخاصة متعالجة.
- **مزوّد جديد** = كائن جديد في الـJSON بعنواناته. لو المزوّد OAuth2 أو OpenID عادي، خلاص، مش محتاج كود.
- **بروفايل واحد موحّد**: الاسم، الإيميل (وهل المزوّد متأكد منه)، الصورة، اللغة، الموبايل، كل حاجة بصيغة واحدة مهما كان المزوّد، والبيانات الخام محفوظة جانبًا.
- **الموبايل**: لازم أكون صريح: جوجل وفيسبوك وأبل وإكس وجيتهب ولينكدإن ودي سكورد وجيتلاب مش بيرجّعوا رقم موبايل. مايكروسوفت بس بيرجّع أحيانًا وفاضي كتير. فالحقل موجود، و`null` حالة عادية، والخطوة اللي بعدها مكتوبة (تطلبه من المستخدم).
- **API جاهز**: routes بترجّع JSON فيها البروفايل كامل، وكمان مسار للتطبيقات (Flutter) بياخد الكود ويرجّع نفس الشكل.
- **مزوّد مقفول = مش موجود خالص**: مفيش route، مفيش زرار، مش ظاهر في لستة المزوّدين، والرابط بيرجّع 404 عادي.

</div>

---

## 1. What this package is

One Laravel package that turns any set of OAuth 2.0 / OpenID Connect providers into a single login API, where every provider is a JSON entry, not a class.

Three promises:

1. **The JSON is the control panel.** `enabled`, credentials, scopes, endpoints, and how each provider's payload maps into a user are all in one file. Turning a provider on or off, or adding one, is a file edit.
2. **One profile shape.** Every provider is normalised into one `SocialProfile` object before your app sees it. Your controllers never branch on the provider name.
3. **Honest about what each provider gives.** No invented fields. A field the provider does not return is `null` and is listed in `missing`, and the README says which provider returns what.

What it does not do (stated now, repeated in the README):

- It does not store or refresh tokens for you unless you turn on the optional identities table.
- It does not send SMS or verify phone numbers. It tells you the provider did not give one.
- It does not merge accounts silently. Linking a social identity to an existing user is an explicit decision in config, off by default.
- It does not replace provider SDKs for calling their APIs (posting to X, uploading to Drive). It gets a user logged in and hands you the provider access token.
- It does not handle OAuth 1.0 providers (old Twitter) or non-standard flows (Telegram's hash, WhatsApp). Those need a driver class; the README says so.

---

## 2. Install and the files it adds

```bash
composer require 0x15b3f/laravel-social-login
php artisan vendor:publish --tag=social-login-config
```

`config/social-login.php` is four lines. It only says where the JSON is:

```php
return [
    'path'  => env('SOCIAL_LOGIN_FILE', config_path('social-login.json')),
    'cache' => env('SOCIAL_LOGIN_CACHE', true),   // cache the parsed file in production
];
```

Everything else lives in `config/social-login.json`, published next to it:

```
config/
  social-login.php            # points at the JSON, nothing else
  social-login.json           # the control panel: settings + every provider
```

Package layout:

```
config/social-login.php
stubs/social-login.json              # what vendor:publish copies
resources/providers/*.json           # built-in defaults for the 9 providers
routes/web.php                       # one redirect + one callback route per enabled provider
routes/api.php                       # the JSON API, only when api.enabled
src/Contracts/                       # Provider, ProfileMapper, TokenValidator
src/Data/                            # SocialProfile, SocialTokens, SocialResult, ProviderInfo
src/Engine/                          # AuthorizationCodeFlow, Pkce, StateStore, JwksCache
src/Providers/                       # JsonProvider (the one generic driver) + AppleJwtSecret
src/Http/Controllers/                # RedirectController, CallbackController, ApiController
src/Events/                          # LoginSucceeded, LoginFailed
src/Exceptions/
src/Console/CheckCommand.php
tests/
README.md
README.ar.md
```

The 9 providers ship as package defaults in `resources/providers/*.json`. Your `config/social-login.json` is deep-merged **on top** of them, and your file wins on every key you set. That means:

- The published JSON already contains all 9 entries with their real endpoints and `${ENV}` credentials, so you can read and edit them.
- If a provider's endpoint changes, a package update fixes the default, and any key you did not override picks up the fix.
- A provider you add yourself exists only in your file. Nothing in the package knows about it, and it still works.

---

## 3. The JSON file: settings block

```json
{
  "$schema": "https://raw.githubusercontent.com/0x15b3f/laravel-social-login/main/schema/social-login.schema.json",

  "settings": {
    "routes": {
      "enabled": true,
      "prefix": "auth",
      "middleware": ["web"],
      "after_login": "/dashboard",
      "after_failure": "/login"
    },
    "api": {
      "enabled": false,
      "prefix": "api/social",
      "middleware": ["api"],
      "profile_by_token": false
    },
    "http": {
      "timeout": 15,
      "connect_timeout": 5,
      "retries": 1,
      "user_agent": "laravel-social-login/1.0"
    },
    "security": {
      "state_ttl": 600,
      "session_key": "social-login",
      "allow_http_redirect_uri": false,
      "allowed_redirect_hosts": []
    },
    "profile": {
      "require": ["email"]
    }
  },

  "providers": {
    "google": { "...": "see section 5" }
  }
}
```

| Key | Default | Meaning |
| --- | --- | --- |
| `settings.routes.enabled` | `true` | Register the web routes at all. `false` = package registers no routes. |
| `settings.routes.prefix` | `auth` | Routes become `GET /auth/{provider}/redirect` and `GET`/`POST /auth/{provider}/callback`. |
| `settings.routes.middleware` | `["web"]` | Session middleware must be present: state and PKCE live in the session. |
| `settings.routes.after_login` | `/` | Where the browser lands after a successful web callback. |
| `settings.routes.after_failure` | `/login` | Where it lands on a failed callback, with the error flashed to `social_login_error`. |
| `settings.api.enabled` | `false` | Register the JSON API in section 9. |
| `settings.api.profile_by_token` | `false` | Adds `GET {prefix}/{provider}/profile`, which accepts a provider access token. Off by default: it makes your server a proxy for that provider's user endpoint. |
| `settings.security.state_ttl` | `600` | Seconds a state value stays valid, and the lifetime of the PKCE verifier. |
| `settings.security.allow_http_redirect_uri` | `false` | Allow `http://` redirect URIs. Only for local development. |
| `settings.security.allowed_redirect_hosts` | `[]` | When non-empty, `redirect_uri` in any provider must have one of these hosts. |
| `settings.profile.require` | `["email"]` | Fields your app cannot work without. Anything missing lands in `profile.missing` instead of throwing. |

A provider's `enabled` is the only switch that decides whether it exists. A provider entry with `"enabled": false` produces no route, no button, no API entry, and no config validation error even if its credentials are empty.

---

## 4. A provider entry: every key

One object per provider under `providers`. Only `enabled` and the endpoint fields matter for the engine to run; the rest have defaults.

```json
{
  "enabled": true,
  "label": "Google",
  "client_id": "${GOOGLE_CLIENT_ID}",
  "client_secret": "${GOOGLE_CLIENT_SECRET}",
  "redirect_uri": null,
  "scopes": ["openid", "email", "profile"],
  "authorize_url": "https://accounts.google.com/o/oauth2/v2/auth",
  "token_url": "https://oauth2.googleapis.com/token",
  "userinfo_url": "https://openidconnect.googleapis.com/v1/userinfo",
  "issuer": "https://accounts.google.com",
  "jwks_uri": "https://www.googleapis.com/oauth2/v3/certs",
  "response_mode": "query",
  "token_auth": "client_secret_post",
  "pkce": true,
  "authorize_params": {},
  "token_params": {},
  "userinfo": { "method": "GET", "headers": {} },
  "map": {
    "id": "sub",
    "email": "email",
    "email_verified": "email_verified",
    "name": "name",
    "nickname": "preferred_username",
    "avatar": "picture",
    "locale": "locale"
  },
  "phone": "unsupported",
  "require": ["email"],
  "button": { "label": "Continue with Google", "icon": "google", "color": "#4285F4" }
}
```

| Key | Required | Default | Meaning |
| --- | --- | --- | --- |
| `enabled` | yes | `false` | The switch. `false` = the provider does not exist anywhere. |
| `label` | no | provider key, title-cased | Human name in buttons and API output. |
| `client_id` | when enabled | none | Supports `${ENV}` and `${ENV:-fallback}` placeholders. |
| `client_secret` | when enabled | none | Same. Not needed when `token_auth` is `none` (public PKCE client). |
| `redirect_uri` | no | `route('social-login.{provider}.callback')` | Absolute URL registered with the provider. Must be `https://` unless `allow_http_redirect_uri`. |
| `scopes` | no | `[]` | Sent space-separated in `scope`. |
| `authorize_url`, `token_url` | when enabled | none | Real endpoints, taken from the provider's own discovery document or docs. |
| `userinfo_url` | no | `null` | Omit for providers that only give an `id_token` (Apple). |
| `issuer`, `jwks_uri` | for OIDC | `null` | Used to validate the `id_token`. Without `jwks_uri`, an `id_token` is decoded but not trusted, and `trust_id_token` must be `false`. |
| `discovery_url` | no | `null` | When set, endpoints are read from the provider's discovery document at runtime and cached for 24h. Any endpoint you set explicitly wins over discovery. |
| `response_mode` | no | `query` | `query` or `form_post`. `form_post` makes the callback a `POST` (Apple). |
| `token_auth` | no | `client_secret_post` | How the token request authenticates: `client_secret_post`, `client_secret_basic`, `none`. |
| `client_secret_jwt` | for Apple | `null` | Object: `key_path`, `key_id`, `team_id`, `audience`, `ttl`, `algorithm`. The engine signs a short-lived JWT and sends it as `client_secret`. |
| `pkce` | no | `false` | Generate `code_verifier` / `code_challenge` (S256) and send it. Required by X, recommended everywhere. |
| `authorize_params` | no | `{}` | Extra query params, e.g. `{"prompt": "select_account"}`. |
| `token_params` | no | `{}` | Extra body params for the token request. |
| `token_headers` | no | `{}` | Extra headers for the token request (GitHub needs `Accept: application/json`). |
| `trust_id_token` | no | `true` when `jwks_uri` is set | Whether a decoded `id_token` may be used as a trusted source of claims. Must be `false` for a provider with no `jwks_uri`. |
| `userinfo` | no | `{"method":"GET"}` | `method`, `headers`, `body` for the profile request. |
| `map` | yes | none | Dot paths from the provider payload into the profile fields. See section 7. |
| `map_from_id_token` | no | `false` | Take mapped fields from the validated `id_token` claims instead of the userinfo response. |
| `email_fallback` | no | `null` | A second request when the first payload has no email (GitHub). See section 5. |
| `phone` | no | `unsupported` | `unsupported`, `optional` or `required`, and how to read it: `{"field": "mobilePhone", "verified": false}`. Section 7 covers which providers can. |
| `require` | no | inherits `settings.profile.require` | Per-provider override of required fields. |
| `extra_user_params` | no | `{}` | Where the provider puts data outside the token response, e.g. Apple's `user` form field on first consent. |
| `button` | no | `{label, icon, color}` | What `SocialLogin::buttons()` returns. A provider with `"button": false` is enabled in the API but hidden from the Blade buttons. |

**Secret placeholders.** Any string value may contain `${NAME}` or `${NAME:-fallback}`. They resolve from `$_ENV` / `getenv()` when the file is parsed. The JSON never holds a real secret, so it is safe to commit. A placeholder that resolves to empty leaves the value `null`; the provider is then "enabled but misconfigured", which `social-login:check` reports and which fails loudly at login time with `MissingCredentialsException` instead of sending an empty `client_id` to the provider.

**Merge rule.** Your file is deep-merged over the package default for the same key: objects merge key by key, lists and scalars replace. `"scopes": ["email"]` in your file replaces the default list completely; it is not appended.

---

## 5. The nine providers

Endpoints below were checked against each provider's live discovery document or docs on 29 December 2026. Where a provider versions its API, the version is a JSON key you can bump without touching code.

| Provider | Protocol | `token_auth` | PKCE | Callback | Phone |
| --- | --- | --- | --- | --- | --- |
| google | OIDC | `client_secret_post` | optional | GET | no |
| facebook | OAuth2 + Graph | `client_secret_post` | no | GET | no |
| github | OAuth2 | `client_secret_post` | optional | GET | no |
| linkedin | OIDC | `client_secret_post` | optional | GET | no |
| apple | OIDC | `client_secret_jwt` | no | **POST** (`form_post`) | no |
| microsoft | OIDC | `client_secret_post` | optional | GET | sometimes, often empty |
| x | OAuth2 | `client_secret_basic` | **required** | GET | no |
| gitlab | OIDC | `client_secret_post` | optional | GET | no |
| discord | OIDC | `client_secret_post` | optional | GET | no |

### 5.1 google

Endpoints from `https://accounts.google.com/.well-known/openid-configuration`. Quirks: `email_verified` is a real boolean and worth checking; `hd` restricts to a Workspace domain; `prompt=select_account` stops silent re-login when a user has several accounts.

```json
"google": {
  "enabled": true,
  "label": "Google",
  "client_id": "${GOOGLE_CLIENT_ID}",
  "client_secret": "${GOOGLE_CLIENT_SECRET}",
  "scopes": ["openid", "email", "profile"],
  "authorize_url": "https://accounts.google.com/o/oauth2/v2/auth",
  "token_url": "https://oauth2.googleapis.com/token",
  "userinfo_url": "https://openidconnect.googleapis.com/v1/userinfo",
  "issuer": "https://accounts.google.com",
  "jwks_uri": "https://www.googleapis.com/oauth2/v3/certs",
  "pkce": true,
  "authorize_params": { "prompt": "select_account" },
  "map": {
    "id": "sub",
    "email": "email",
    "email_verified": "email_verified",
    "name": "name",
    "first_name": "given_name",
    "last_name": "family_name",
    "avatar": "picture",
    "locale": "locale"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with Google", "icon": "google", "color": "#4285F4" }
}
```

### 5.2 facebook

No OpenID Connect. Graph API version is a JSON key (`base_url` holds it) so bumping it is a file edit; current versions are v25.0 (supported until July 2028) through v27.0, and v25.0 is the default here for a long support window. Quirks: **email can be absent** (account registered with a phone number only, or the user declined the email permission) and that is not an error; the `picture` field is a nested object, so the map uses a dot path; `fields` must be requested explicitly.

```json
"facebook": {
  "enabled": false,
  "label": "Facebook",
  "client_id": "${FACEBOOK_CLIENT_ID}",
  "client_secret": "${FACEBOOK_CLIENT_SECRET}",
  "scopes": ["email", "public_profile"],
  "graph_version": "v25.0",
  "authorize_url": "https://www.facebook.com/v25.0/dialog/oauth",
  "token_url": "https://graph.facebook.com/v25.0/oauth/access_token",
  "userinfo_url": "https://graph.facebook.com/v25.0/me?fields=id,name,email,first_name,last_name,picture.type(large),locale",
  "response_mode": "query",
  "token_auth": "client_secret_post",
  "map": {
    "id": "id",
    "email": "email",
    "name": "name",
    "first_name": "first_name",
    "last_name": "last_name",
    "avatar": "picture.data.url",
    "locale": "locale"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with Facebook", "icon": "facebook", "color": "#1877F2" }
}
```

Facebook never returns a phone number to a normal app: the old `user_mobile_phone` permission is gone, and no permission in the current Login permission set returns one.

### 5.3 github

No OpenID Connect. Two quirks that break naive implementations: the token endpoint answers **form-encoded** unless you send `Accept: application/json`, and `/user` returns `"email": null` when the user keeps their email private, which is common. The fix is a second call to `/user/emails` with the `user:email` scope, and `email_fallback` below is exactly that.

```json
"github": {
  "enabled": false,
  "label": "GitHub",
  "client_id": "${GITHUB_CLIENT_ID}",
  "client_secret": "${GITHUB_CLIENT_SECRET}",
  "scopes": ["read:user", "user:email"],
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "token_auth": "client_secret_post",
  "token_headers": { "Accept": "application/json" },
  "pkce": true,
  "userinfo": {
    "method": "GET",
    "headers": { "Accept": "application/vnd.github+json", "X-GitHub-Api-Version": "2022-11-28" }
  },
  "email_fallback": {
    "url": "https://api.github.com/user/emails",
    "method": "GET",
    "headers": { "Accept": "application/vnd.github+json" },
    "pick": { "primary": true, "verified": true }
  },
  "map": {
    "id": "id",
    "email": "email",
    "name": "name",
    "nickname": "login",
    "avatar": "avatar_url",
    "locale": "locale"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with GitHub", "icon": "github", "color": "#24292F" }
}
```

`email_fallback` runs only when the mapped email is `null`. `pick` selects from the returned list: the engine takes the entry matching every flag, then falls back to any verified entry, then `null`. It never picks an unverified address.

GitHub note for the README: from 5 January 2027, newly registered OAuth apps only issue **expiring** user tokens (8 hours) with a refresh token. The engine supports `refresh_token`, and the README says to store it.

### 5.4 linkedin

LinkedIn now has real OpenID Connect: `https://www.linkedin.com/oauth/v2/authorization`, `https://www.linkedin.com/oauth/v2/accessToken`, userinfo at `https://api.linkedin.com/v2/userinfo`, issuer `https://www.linkedin.com/oauth`. Quirk: the app must have the **Sign In with LinkedIn using OpenID Connect** product added in the developer portal, or the `openid profile email` scopes are rejected with `unauthorized_scope_error`. The README says so in the setup steps, because the error message does not.

```json
"linkedin": {
  "enabled": false,
  "label": "LinkedIn",
  "client_id": "${LINKEDIN_CLIENT_ID}",
  "client_secret": "${LINKEDIN_CLIENT_SECRET}",
  "scopes": ["openid", "profile", "email"],
  "authorize_url": "https://www.linkedin.com/oauth/v2/authorization",
  "token_url": "https://www.linkedin.com/oauth/v2/accessToken",
  "userinfo_url": "https://api.linkedin.com/v2/userinfo",
  "issuer": "https://www.linkedin.com/oauth",
  "jwks_uri": "https://www.linkedin.com/oauth/openid/jwks",
  "token_auth": "client_secret_post",
  "pkce": true,
  "map": {
    "id": "sub",
    "email": "email",
    "email_verified": "email_verified",
    "name": "name",
    "first_name": "given_name",
    "last_name": "family_name",
    "avatar": "picture",
    "locale": "locale"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with LinkedIn", "icon": "linkedin", "color": "#0A66C2" }
}
```

### 5.5 apple

Sign in with Apple is the one provider that is not a normal OAuth2 client, and the package handles all four differences so your app does not:

1. **Callback is a form POST.** `response_mode=form_post`; Apple posts `code`, `state`, `id_token` and, on the very first authorization only, a `user` JSON string with the name and email. The route accepts `POST`, and `extra_user_params` tells the engine to read that field on first login.
2. **`client_secret` is a JWT, not a string.** It is ES256-signed with your `.p8` key. `client_secret_jwt` builds it, caches it, and refreshes it before `ttl` expires (Apple caps the lifetime at six months; the default here is one hour).
3. **No userinfo endpoint.** Everything comes from the `id_token`, so `map_from_id_token` is `true` and the `id_token` is always validated against Apple's keys.
4. **The name is only sent once, ever.** If your app does not save it on the first login, it is gone. The spec's answer: `extra_user_params` merges it into the profile, and the README says to persist the profile on first login.

Apple also hides real emails behind `@privaterelay.appleid.com` unless the user chooses to share. `email_verified` is `"true"` as a string, so the mapper casts it.

```json
"apple": {
  "enabled": false,
  "label": "Apple",
  "client_id": "${APPLE_CLIENT_ID}",
  "client_secret": null,
  "client_secret_jwt": {
    "key_path": "${APPLE_KEY_PATH}",
    "key_id": "${APPLE_KEY_ID}",
    "team_id": "${APPLE_TEAM_ID}",
    "audience": "https://appleid.apple.com",
    "algorithm": "ES256",
    "ttl": 3600
  },
  "redirect_uri": "${APPLE_REDIRECT_URI}",
  "scopes": ["name", "email"],
  "authorize_url": "https://appleid.apple.com/auth/authorize",
  "token_url": "https://appleid.apple.com/auth/token",
  "issuer": "https://appleid.apple.com",
  "jwks_uri": "https://appleid.apple.com/auth/keys",
  "response_mode": "form_post",
  "token_auth": "client_secret_post",
  "map_from_id_token": true,
  "map": {
    "id": "sub",
    "email": "email",
    "email_verified": "email_verified",
    "locale": "locale"
  },
  "extra_user_params": { "source": "user", "map": { "name": "name", "first_name": "firstName", "last_name": "lastName" } },
  "phone": "unsupported",
  "button": { "label": "Continue with Apple", "icon": "apple", "color": "#000000" }
}
```

`${APPLE_KEY_PATH}` is a filesystem path to the `.p8` file, not the key contents, so the key never sits in the JSON. `client_id` is the Services ID for web.

### 5.6 microsoft

Multi-tenant by default: the tenant appears in every URL as `${MICROSOFT_TENANT:-common}`, so switching to `organizations`, `consumers` or a tenant GUID is one environment variable and no code. Endpoints come from the tenant's discovery document when `discovery_url` is set; the defaults below are the `common` ones.

Two quirks: the `email` claim is **often missing** for personal accounts and for tenants that do not expose it, so the map falls back to `preferred_username`; and a phone number is available only through Microsoft Graph with the `User.Read` scope, where `mobilePhone` is frequently `null` even when the account has a phone on file.

```json
"microsoft": {
  "enabled": false,
  "label": "Microsoft",
  "client_id": "${MICROSOFT_CLIENT_ID}",
  "client_secret": "${MICROSOFT_CLIENT_SECRET}",
  "scopes": ["openid", "profile", "email", "User.Read"],
  "discovery_url": "https://login.microsoftonline.com/${MICROSOFT_TENANT:-common}/v2.0/.well-known/openid-configuration",
  "authorize_url": "https://login.microsoftonline.com/${MICROSOFT_TENANT:-common}/oauth2/v2.0/authorize",
  "token_url": "https://login.microsoftonline.com/${MICROSOFT_TENANT:-common}/oauth2/v2.0/token",
  "userinfo_url": "https://graph.microsoft.com/oidc/userinfo",
  "issuer": "https://login.microsoftonline.com/${MICROSOFT_TENANT:-common}/v2.0",
  "jwks_uri": "https://login.microsoftonline.com/${MICROSOFT_TENANT:-common}/discovery/v2.0/keys",
  "token_auth": "client_secret_post",
  "pkce": true,
  "map": {
    "id": "sub",
    "email": "email",
    "email_fallback_field": "preferred_username",
    "name": "name",
    "locale": "locale"
  },
  "phone": { "field": "mobilePhone", "verified": false, "source": "graph", "url": "https://graph.microsoft.com/v1.0/me" },
  "button": { "label": "Continue with Microsoft", "icon": "microsoft", "color": "#2F2F2F" }
}
```

`map.email_fallback_field` is a second path tried when the first is `null`, before `email_fallback` runs. Here it turns `preferred_username` into the email, which is what Microsoft accounts use as their sign-in name.

### 5.7 x

X requires PKCE with S256, and a confidential client authenticates at the token endpoint with HTTP Basic, not body parameters. Its OAuth 2.0 authorization server metadata is served at `https://api.x.com/.well-known/oauth-authorization-server`, which advertises `https://x.com/i/oauth2/authorize` and `https://api.x.com/2/oauth2/token`.

```json
"x": {
  "enabled": false,
  "label": "X",
  "client_id": "${X_CLIENT_ID}",
  "client_secret": "${X_CLIENT_SECRET}",
  "scopes": ["users.read", "tweet.read", "offline.access"],
  "authorize_url": "https://x.com/i/oauth2/authorize",
  "token_url": "https://api.x.com/2/oauth2/token",
  "userinfo_url": "https://api.x.com/2/users/me?user.fields=profile_image_url,name,username,verified",
  "token_auth": "client_secret_basic",
  "pkce": true,
  "userinfo": { "method": "GET", "headers": { "Accept": "application/json" } },
  "map": {
    "id": "data.id",
    "name": "data.name",
    "nickname": "data.username",
    "avatar": "data.profile_image_url"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with X", "icon": "x", "color": "#000000" }
}
```

X returns no email at all, so `require` for this provider must not include `email`; the published stub sets `"require": []` for X and the README explains why. `offline.access` is what makes a refresh token appear.

### 5.8 gitlab

Works for gitlab.com and for self-hosted instances: change the three URLs (or set `discovery_url` to your instance's `/.well-known/openid-configuration`) and nothing else. Quirk: the old `read_user` scope still works but `openid profile email` is the supported path and returns a validated `id_token`.

```json
"gitlab": {
  "enabled": false,
  "label": "GitLab",
  "client_id": "${GITLAB_CLIENT_ID}",
  "client_secret": "${GITLAB_CLIENT_SECRET}",
  "scopes": ["openid", "profile", "email"],
  "discovery_url": "${GITLAB_URL:-https://gitlab.com}/.well-known/openid-configuration",
  "authorize_url": "https://gitlab.com/oauth/authorize",
  "token_url": "https://gitlab.com/oauth/token",
  "userinfo_url": "https://gitlab.com/oauth/userinfo",
  "issuer": "https://gitlab.com",
  "jwks_uri": "https://gitlab.com/oauth/discovery/keys",
  "token_auth": "client_secret_post",
  "pkce": true,
  "map": {
    "id": "sub",
    "email": "email",
    "email_verified": "email_verified",
    "name": "name",
    "nickname": "nickname",
    "avatar": "picture",
    "locale": "locale"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with GitLab", "icon": "gitlab", "color": "#FC6D26" }
}
```

### 5.9 discord

Discord serves an OpenID Connect discovery document and a `/api/oauth2/userinfo` endpoint, so it fits the generic engine with no special handling. Scope `identify` is the minimum; `email` adds the address; `guilds` adds a guild list you would have to read yourself.

```json
"discord": {
  "enabled": false,
  "label": "Discord",
  "client_id": "${DISCORD_CLIENT_ID}",
  "client_secret": "${DISCORD_CLIENT_SECRET}",
  "scopes": ["identify", "email"],
  "authorize_url": "https://discord.com/api/oauth2/authorize",
  "token_url": "https://discord.com/api/oauth2/token",
  "userinfo_url": "https://discord.com/api/oauth2/userinfo",
  "issuer": "https://discord.com",
  "jwks_uri": "https://discord.com/api/oauth2/keys",
  "token_auth": "client_secret_post",
  "pkce": true,
  "map": {
    "id": "sub",
    "email": "email",
    "email_verified": "email_verified",
    "name": "name",
    "nickname": "preferred_username",
    "avatar": "picture",
    "locale": "locale"
  },
  "phone": "unsupported",
  "button": { "label": "Continue with Discord", "icon": "discord", "color": "#5865F2" }
}
```

---

## 6. Adding a provider from JSON alone

This is the part he asked for: a provider nobody wrote code for. Example, Spotify, added entirely in `config/social-login.json`:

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
  "map": {
    "id": "id",
    "email": "email",
    "name": "display_name",
    "avatar": "images.0.url"
  },
  "phone": "unsupported"
}
```

Saving the file is the whole change: `/auth/spotify/redirect`, `/auth/spotify/callback` and the API routes exist on the next request, the provider appears in `SocialLogin::providers()`, and `social-login:check` lists it. Nothing else.

The generic engine covers: authorization code flow, PKCE (S256), state, nonce, `client_secret_post` / `client_secret_basic` / no secret, `query` and `form_post` callbacks, token refresh, `id_token` validation against a JWKS, dot-path mapping into the profile, an email fallback request, and reading a phone field if the provider has one.

A provider that needs more than that (a signed request, a hash instead of a code, OAuth 1.0, a two-step token exchange) does need a PHP driver. The engine has a `driver` key for exactly that: `"driver": "SocialLogin\\Providers\\SomeDriver"`, which must implement the `Provider` contract. The README states this limit plainly rather than pretending JSON covers everything.

---

## 7. The unified profile: one shape for every provider

Every provider, no matter what its API returns, becomes this object. This is what makes "the app never writes a provider-specific mapping" true.

```php
namespace SocialLogin\Data;

final class SocialProfile implements \JsonSerializable
{
    public function __construct(
        public readonly string  $provider,          // "google"
        public readonly string  $providerUserId,    // stable id at that provider ("sub", "id")
        public readonly ?string $name,              // "Ismail Mohamed"
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $nickname,          // @handle, login, username
        public readonly ?string $email,
        public readonly bool    $emailVerified,     // true only when the provider says so
        public readonly ?string $avatarUrl,
        public readonly ?string $phone,             // null unless the provider actually returns one
        public readonly bool    $phoneVerified,     // false whenever the provider cannot vouch for it
        public readonly ?string $locale,            // "ar-EG", "en"
        public readonly ?string $gender,            // null for every provider shipped today
        public readonly ?string $birthdate,         // null for every provider shipped today
        public readonly array   $raw,               // the provider payload, untouched
        public readonly array   $claims,            // validated id_token claims, or []
        public readonly array   $missing,           // required fields the provider did not return
    ) {}

    public function isComplete(): bool;             // $missing === []
    public function toArray(): array;               // the JSON shape below
}
```

The JSON it serialises to, and what the API returns:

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
  "missing": ["phone"],
  "raw": { "sub": "...", "email": "...", "email_verified": true },
  "claims": { "iss": "https://accounts.google.com", "aud": "...", "exp": 1790000000 }
}
```

`raw` is the provider's own payload, kept so your app can read a field the package does not normalise. It is not a substitute for the mapping, and the package never requires you to look at it.

### 7.1 The map keys

`map` takes dot paths into the payload. Arrays use numeric indexes (`images.0.url`). These keys are recognised:

| Map key | Profile field | Notes |
| --- | --- | --- |
| `id` | `providerUserId` | Required. `sub` for OIDC, `id` for Graph/GitHub, `data.id` for X. |
| `email` | `email` | |
| `email_fallback_field` | `email` | A second path tried when `email` is null (Microsoft's `preferred_username`). |
| `email_verified` | `emailVerified` | `"true"` / `"false"` strings are cast. A missing value means `false`, never `true`. |
| `name` | `name` | |
| `first_name`, `last_name` | `firstName`, `lastName` | |
| `nickname` | `nickname` | |
| `avatar` | `avatarUrl` | Dot path into nested objects (Facebook's `picture.data.url`). |
| `locale` | `locale` | |
| `gender`, `birthdate` | `gender`, `birthdate` | Supported by the mapper, returned by none of the nine providers. |
| `phone` | `phone` | Only read when the provider entry sets `phone` to an object. |

`providerUserId` is required and must not be empty. A payload that produces no id raises `ProfileMappingException` with the provider name and the payload keys it did receive, instead of creating a user with an empty identifier.

### 7.2 Phone numbers: what each provider actually returns

He asked for the phone to be pulled automatically. Here is the truth, provider by provider, and it is also in the README:

| Provider | Phone returned? | Why |
| --- | --- | --- |
| google | **No** | Not in `openid email profile`. A phone exists in Google's People API behind a separate scope (`user.phonenumbers.read`) and only for the user's own profile; the package does not request it. |
| facebook | **No** | The old `user_mobile_phone` permission was removed. No permission in the current Login set returns a number. |
| github | **No** | Not in the API. |
| linkedin | **No** | OIDC claims are name, picture, locale, email, and a few profile fields. No phone. |
| apple | **No** | Claims are `sub`, `email`, `email_verified`, `is_private_email`, `real_user_status`. No phone. |
| microsoft | **Sometimes** | Graph `/me` has `mobilePhone`, with the `User.Read` scope. It is frequently `null`, including on accounts that do have a phone on file, and personal accounts rarely have it. So: `optional`, never trusted as verified. |
| x | **No** | No phone in the v2 API. |
| gitlab | **No** | No phone claim. |
| discord | **No** | The account has a verified phone, but the API does not expose it. |

So the design is: `phone` exists on the profile, `null` is the normal case, and `missing` tells your app to ask for it. The package never puts a placeholder in that field and never treats a missing phone as an error.

Three documented next steps for a null phone, in the README:

1. Ask for it in a "complete your profile" screen after login. The profile object already carries everything else you need for that form.
2. Require it: `"require": ["email", "phone"]` in the provider entry or in `settings.profile.require`. Then `missing` contains `"phone"` and `isComplete()` is false. Nothing throws; your app decides the screen.
3. Send an OTP yourself. The package does not send SMS and does not verify numbers, and the README says so instead of implying otherwise.

`phoneVerified` is `true` only when a provider explicitly marks the number verified. No shipped provider does, so it is `false` everywhere today, including Microsoft.

---

## 8. The PHP API

One facade, a manager behind it, and one object per provider. Same shape as `EgyptPayments::gateway('paymob')`.

```php
use SocialLogin\Facades\SocialLogin;

SocialLogin::providers();                  // ["google", "github"] - enabled only, in file order
SocialLogin::has('google');                // bool
SocialLogin::provider('google');           // Provider object; throws UnknownProviderException or ProviderDisabledException
SocialLogin::buttons();                    // array of button arrays for enabled providers
SocialLogin::redirect('google');           // RedirectResponse to the provider
SocialLogin::callback('google', $request); // SocialResult - handles the return trip
SocialLogin::profile('google', $request);  // SocialProfile - shortcut to callback()->profile
SocialLogin::refresh('google', $token);    // SocialTokens
SocialLogin::validateIdToken('google', $jwt); // array of validated claims
```

`SocialLogin::provider('google')` returns a `Provider` with:

```php
$p->key();                  // "google"
$p->label();                // "Google"
$p->isEnabled();            // true
$p->authorizeUrl($state, $pkce);   // the full URL, with scope, state, redirect_uri
$p->exchange($code, $verifier);    // SocialTokens
$p->profile(SocialTokens $t, array $extra = []); // SocialProfile
$p->refresh(string $refreshToken); // SocialTokens
$p->capabilities();         // ProviderCapabilities: idToken, refresh, pkce, email, phone, formPost
$p->callbackUrl();          // the redirect_uri actually used
```

`SocialResult`, returned by `callback()`:

```php
final class SocialResult
{
    public SocialProfile $profile;
    public SocialTokens $tokens;      // access_token, refresh_token, expires_at, scopes, token_type, id_token
    public array $state;              // what you passed to redirect() and got back
    public bool $isNewIdentity;       // true only when the identities table is on (section 11)
    public ?Model $user;              // the linked user, only when identities are on
}
```

`capabilities()` exists so a UI can decide what to show without trying and failing. Example: `SocialLogin::provider('x')->capabilities()->email` is `false`, so an app that needs an email hides the X button instead of showing a login that cannot complete. This mirrors `capabilities()` in the payments package.

Exceptions, all under `SocialLogin\Exceptions`:

| Exception | When |
| --- | --- |
| `UnknownProviderException` | No entry with that key in the JSON. |
| `ProviderDisabledException` | Entry exists, `enabled` is false. Only reachable from code; HTTP routes for it do not exist. |
| `MissingCredentialsException` | Enabled but `client_id` / `client_secret` resolved to empty. |
| `InvalidStateException` | State missing, unknown, expired or already used. |
| `ProviderErrorException` | The provider returned `error=...` on the callback, or a non-2xx from the token or profile endpoint. Carries `error`, `description`, `status`, `body`. |
| `TokenExchangeException` | The token endpoint answered 200 without a usable `access_token`. |
| `InvalidIdTokenException` | Signature, `iss`, `aud`, `exp` or `nonce` failed. |
| `ProfileMappingException` | The payload had no value for a required map key (`id`). |

Events:

- `SocialLogin\Events\LoginSucceeded`: `provider`, `profile`, `tokens`. Dispatched after a successful callback.
- `SocialLogin\Events\LoginFailed`: `provider`, `Throwable`. Dispatched before the failure is rethrown or redirected.

Both are dispatched for the web flow and the API flow, so one listener covers both.

---

## 9. The HTTP surface

### 9.1 Web routes (browser login)

Registered once per **enabled** provider, so a disabled provider has no route at all:

```
GET  /auth/google/redirect    social-login.google.redirect
GET  /auth/google/callback    social-login.google.callback
POST /auth/google/callback    social-login.google.callback      (only when response_mode = form_post)
```

Behaviour:

- `redirect` stores `state` (random 40 chars) and, when `pkce` is on, the `code_verifier` in the session under `social-login`, then redirects to the provider.
- `callback` checks `state` against the session (single use, TTL), exchanges the code, builds the profile, dispatches `LoginSucceeded`, and redirects to `settings.routes.after_login` with `session()->put('social_login', $profile->toArray())` so your controller or a listener can do the rest.
- On failure it redirects to `after_failure` with `session()->flash('social_login_error', ['provider' => ..., 'message' => ...])` and dispatches `LoginFailed`. It never renders an error page of its own.
- `?intended=/checkout` on the redirect URL is remembered and returned in the result, so you can send the user back where they started.

Blade, if you do not want to write your own buttons:

```blade
<x-social-login-buttons />          {{-- every enabled provider --}}
<x-social-login-buttons :only="['google', 'apple']" />
<x-social-login-buttons :except="['facebook']" />
```

The component renders one anchor per enabled provider, using `button.label`, `button.icon` and `button.color`. It ships a default icon set (inline SVG, no external requests) and can be published with `--tag=social-login-views`. A provider with `"button": false` is skipped.

### 9.2 JSON API

Off by default (`settings.api.enabled`). Turn it on for a SPA or a Flutter app. Every route below exists only for enabled providers, under `settings.api.prefix` (`api/social` by default) with `settings.api.middleware`.

**List providers.** What a client uses to draw its login screen:

```
GET /api/social/providers
```

```json
{
  "data": [
    {
      "key": "google",
      "label": "Google",
      "redirect_url": "https://app.test/api/social/google/redirect",
      "callback_method": "GET",
      "capabilities": { "email": true, "phone": false, "refresh": true, "pkce": true, "id_token": true }
    },
    {
      "key": "apple",
      "label": "Apple",
      "redirect_url": "https://app.test/api/social/apple/redirect",
      "callback_method": "POST",
      "capabilities": { "email": true, "phone": false, "refresh": true, "pkce": false, "id_token": true }
    }
  ]
}
```

A disabled provider is absent from this array. A client that draws its buttons from this endpoint therefore loses the disabled provider with no code change, which is the point.

**Start a login (SPA, same-site)**:

```
GET /api/social/google/redirect
```

```json
{
  "data": {
    "authorize_url": "https://accounts.google.com/o/oauth2/v2/auth?client_id=...&state=...",
    "state": "8f3c...",
    "callback_method": "GET"
  }
}
```

The client sends the browser to `authorize_url`. `state` is also in the session, so the callback below must come back to the same origin with cookies.

**Finish a login (SPA)**:

```
POST /api/social/google/callback
Content-Type: application/json

{ "code": "4/0Ab...", "state": "8f3c...", "intended": "/checkout" }
```

**Finish a login (native app, no session)**:

```
POST /api/social/google/token
Content-Type: application/json

{ "code": "4/0Ab...", "code_verifier": "dBjftJeZ...", "redirect_uri": "com.example.app:/oauth2redirect" }
```

The app runs the authorization itself with PKCE, then posts the code here. No session, no state check; the PKCE verifier is the proof, and `redirect_uri` must be the one the provider saw.

Both return the same body:

```json
{
  "data": {
    "profile": {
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
      "raw": { "...": "provider payload" },
      "claims": { "iss": "https://accounts.google.com", "aud": "...", "exp": 1790000000 }
    },
    "tokens": {
      "access_token": "ya29...",
      "refresh_token": null,
      "token_type": "Bearer",
      "expires_at": "2026-12-29T18:20:11+02:00",
      "scopes": ["openid", "email", "profile"],
      "id_token": "eyJhbGciOi..."
    },
    "is_complete": true,
    "missing": [],
    "user": null
  }
}
```

`user` is `null` unless the identities layer in section 11 is on.

**Refresh a token** (only when the provider issued a refresh token):

```
POST /api/social/google/refresh
{ "refresh_token": "1//0g..." }
```

**Profile from an access token** (only when `settings.api.profile_by_token` is true):

```
GET /api/social/google/profile
Authorization: Bearer ya29...
```

This is off by default because it makes your server call the provider on behalf of whoever holds a token. Turn it on for mobile clients that already have the token and only need the normalised profile.

**Errors.** One shape for every failure, with a stable `code` so a client can branch without parsing English:

```json
{
  "error": {
    "code": "invalid_state",
    "message": "The login session expired or was already used. Start again.",
    "provider": "google"
  }
}
```

| HTTP | `code` | Cause |
| --- | --- | --- |
| 404 | `provider_not_found` | No such provider, or it is disabled (the route does not exist, so the framework answers 404). |
| 422 | `missing_code` / `missing_state` / `missing_verifier` | Bad request body. |
| 400 | `invalid_state` | State unknown, expired or reused. |
| 401 | `provider_rejected` | The provider said no (`access_denied`, bad client, expired code). |
| 401 | `invalid_id_token` | Signature, issuer, audience, expiry or nonce failed. |
| 502 | `provider_unreachable` | Network failure or 5xx from the provider. |
| 500 | `mapping_failed` | The payload had no id. Logged with the payload keys, not the payload values. |

Every error is also a `LoginFailed` event. Rate limiting is your `settings.api.middleware`; the README shows `throttle:10,1` on the callback routes.

---

## 10. What a disabled provider does, exactly

`"enabled": false` on a provider, or deleting its entry, means:

| Surface | Result |
| --- | --- |
| `php artisan route:list` | No routes for it. The package loops over enabled providers when registering, so nothing is registered. |
| `GET /auth/facebook/redirect` | A plain framework 404. No package error page, no redirect, no hint that the provider exists. |
| `SocialLogin::providers()` | Not in the list. |
| `SocialLogin::buttons()` / `<x-social-login-buttons />` | No button. |
| `GET /api/social/providers` | Not in the array, so a client drawing from the API drops it too. |
| `SocialLogin::provider('facebook')` | `ProviderDisabledException`. This is for a developer calling it by name, not a user-facing path. |
| `social-login:check` | Listed as `disabled`, with no credential warnings. |
| Config validation | Credentials are not checked while disabled, so an empty entry is valid. |

Turning it on is a file edit plus a config cache clear (`php artisan config:clear` locally, or your deploy's cache rebuild). Nothing else.

---

## 11. Optional: one call that logs in or registers

He asked for registering and logging in to be one call. Two layers, and the second one is optional and off by default.

**Layer 1 (always available): one call, returns the profile.** `SocialLogin::callback($provider, $request)` or `POST /api/social/{provider}/token`. Your app gets a normalised `SocialProfile` and decides what to do with it. No provider-specific code, ever.

**Layer 2 (opt-in): one call, returns the user too.** With `"identities": { "enabled": true }` in `settings`, the package also stores the link between a provider identity and your user, so the same person logging in with the same provider resolves to the same user.

```json
"identities": {
  "enabled": false,
  "table": "social_identities",
  "users": {
    "model": "App\\Models\\User",
    "create": true,
    "link_by_email": false,
    "fill": {
      "name": "name",
      "email": "email",
      "avatar": "avatar_url"
    }
  }
}
```

```php
$result = SocialLogin::loginOrRegister('google', $request);

$result->user;          // App\Models\User
$result->isNewIdentity; // true when this provider identity was just linked
$result->profile;       // the normalised profile
```

Rules it follows, all stated in the README:

- Identity lookup is `(provider, provider_user_id)`. That pair is unique in the table and is what makes a returning user the same user.
- `create: true` creates a user when no identity matches and no email matches. It fills only the fields in `fill`, and it never sets a password: the `users` table's password column must be nullable, and the README says so.
- `link_by_email: false` by default. With it on, a verified email matching an existing user links that identity to that user. This is the one place where an account can be attached to another account by email, so it is opt-in and it requires `email_verified` to be true, never an unverified address.
- It never merges two existing users.
- The migration is published, not auto-loaded: `php artisan vendor:publish --tag=social-login-migrations`.

Table:

```php
Schema::create('social_identities', function (Blueprint $table) {
    $table->id();
    $table->string('provider', 50);
    $table->string('provider_user_id', 191);
    $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
    $table->string('email')->nullable();
    $table->json('tokens')->nullable();        // only when store_tokens is true
    $table->timestamp('linked_at');
    $table->timestamp('last_login_at')->nullable();
    $table->timestamps();
    $table->unique(['provider', 'provider_user_id']);
});
```

`store_tokens` defaults to `false`. With it on, the access and refresh tokens are encrypted with the app key in `tokens`, which is what makes `refresh()` useful across requests; with it off, tokens live only in the response and your app keeps them if it wants them.

If this layer feels like too much for v1, it can be cut and the package still does what he asked: one call, one normalised profile, no provider-specific mapping in the app. That is the decision in section 17.

---

## 12. Security model

What the package does, and why, so it can be reviewed:

- **State**: random 40 characters, stored server-side in the session per provider with a timestamp, checked once and deleted. A callback without a matching state fails with `invalid_state`. This is CSRF protection for the callback.
- **PKCE**: S256 only, verifier 64 random characters, kept in the session for the web flow and supplied by the client for the native flow. `plain` is not supported. X refuses without it, so it is on for X by default and recommended in the README for the rest.
- **nonce**: generated for every OIDC login and checked against the `id_token` when one comes back.
- **id_token validation**: signature against the provider's JWKS (cached 24h, refetched once on an unknown `kid`), `iss` must equal the configured `issuer`, `aud` must equal `client_id`, `exp`/`iat` checked with 60 seconds of leeway, `nonce` compared. An `id_token` from a provider without a `jwks_uri` is decoded but marked untrusted, and `trust_id_token` must be `false` for that provider.
- **redirect_uri**: must be absolute, `https`, and, when `allowed_redirect_hosts` is set, on that list. A provider whose `redirect_uri` is plain `http` is refused unless `allow_http_redirect_uri` is on, which is a local-development switch.
- **Secrets**: never in the JSON, only `${ENV}` placeholders. Nothing secret is logged; a failed token exchange logs status, provider and error code, not the body, because the body can contain tokens.
- **Apple**: the `.p8` key is read from a path at runtime, the generated `client_secret` JWT is cached in memory for the request and rebuilt per login, and it is never written to disk or the session.
- **State and profile data**: the profile goes into the session only when the web flow succeeds, keyed `social_login`, and is read once by your app. Tokens are not put in the session by default; they are in the `SocialResult` and, if `store_tokens` is on, encrypted in the identities table.
- **No user enumeration**: a disabled or unknown provider answers 404, and a failed login redirects to the same `after_failure` regardless of why, with the reason only in the flash payload.

---

## 13. Artisan commands

```
php artisan social-login:check
```

Prints one table, and exits non-zero when an enabled provider is misconfigured:

```
 provider    enabled  credentials   callback                                  notes
 google      yes      ok            https://app.test/auth/google/callback      -
 facebook    no       -             -                                          disabled
 apple       yes      MISSING       https://app.test/auth/apple/callback       APPLE_KEY_PATH not set
 linkedin    yes      ok            https://app.test/auth/linkedin/callback    needs the "Sign In with LinkedIn using OpenID Connect" product
```

Same spirit as `egypt-payments:check`: it tells you the exact callback URL to paste into each provider's console, which is the step people get wrong.

```
php artisan social-login:providers --json
```

Machine-readable list of enabled providers with capabilities, for a deploy script or a CI check.

---

## 14. Tests

The suite runs against mocked provider endpoints; no test needs a real client id, and no test touches the network.

**JSON toggles** (`tests/Feature/JsonControlTest.php`)
- A provider with `enabled: false` registers no route: `GET /auth/facebook/redirect` is 404, and `route:list` has no entry.
- The same provider with `enabled: true` registers both routes and redirects to the right authorize URL with the right `client_id`, `scope` and `state`.
- `SocialLogin::providers()` and `SocialLogin::buttons()` include only enabled providers, in file order.
- A provider added only in the test's JSON (Spotify) works end to end with no PHP class for it.
- `settings.routes.enabled: false` registers nothing.
- Deep merge: a provider entry that sets only `scopes` keeps the package default endpoints; a list replaces rather than appends.
- `${ENV}` placeholders resolve, and `${ENV:-fallback}` falls back.
- An enabled provider with empty credentials throws `MissingCredentialsException` at login, and `social-login:check` exits non-zero.

**State and PKCE** (`tests/Feature/StateAndPkceTest.php`)
- A callback with no state, a wrong state, an expired state, or a reused state fails with `invalid_state` and dispatches `LoginFailed`.
- The verifier sent at the token endpoint hashes to the challenge sent at authorization (S256), asserted against the recorded request.
- PKCE is sent for X and for any provider with `pkce: true`, and omitted when false.
- The native `token` endpoint accepts a code plus verifier and rejects a missing verifier.

**Signatures and tokens** (`tests/Unit/IdTokenTest.php`, `tests/Unit/AppleSecretTest.php`)
- A valid `id_token` signed with a generated RSA key and served from a fake JWKS validates; a tampered payload, wrong `iss`, wrong `aud`, expired `exp`, or wrong `nonce` each fail with `invalid_id_token`.
- An unknown `kid` triggers one JWKS refetch, then fails.
- The Apple client secret is an ES256 JWT with `iss` = team id, `sub` = client id, `aud` = `https://appleid.apple.com`, and it verifies against the matching public key; the cached value is reused within `ttl`.

**Providers** (`tests/Feature/Providers/*Test.php`, one per provider)
- Google: happy path, `email_verified` cast to bool, missing email lands in `missing`.
- Facebook: happy path; a payload with no email produces `email: null` and does not throw; the nested `picture.data.url` maps to `avatar_url`.
- GitHub: token endpoint receives `Accept: application/json`; a private-email payload triggers exactly one `/user/emails` call and picks the primary verified address; a list with only unverified addresses yields `null`, never an unverified email.
- LinkedIn: OIDC claims map, `email_verified` preserved.
- Apple: the callback arrives as `form_post` and the route accepts POST; the first-login `user` field fills the name; a second login without it still works; `email_verified: "true"` string casts to `true`.
- Microsoft: `email` missing falls back to `preferred_username`; `mobilePhone` present maps to `phone`; absent leaves it null with no error.
- X: Basic auth header on the token request, PKCE verifier sent, no email in the profile, `capabilities()->email` is false.
- GitLab: a self-hosted base URL from the JSON changes all three endpoints.
- Discord: userinfo mapping.

**Profile contract** (`tests/Unit/SocialProfileTest.php`)
- Every provider fixture maps to a profile with the same 17 keys.
- `missing` lists exactly the required fields the payload did not have.
- A payload with no id throws `ProfileMappingException`, and the message names the payload keys but not their values.

**API** (`tests/Feature/ApiTest.php`)
- `/api/social/providers` lists enabled providers only, with `redirect_url` and `callback_method`.
- The callback endpoint returns the documented JSON shape, and the error responses match the code table.
- `api.enabled: false` registers no API routes at all.

**Identities** (`tests/Feature/IdentitiesTest.php`)
- The same provider identity twice resolves to one user.
- `create: false` with no match returns no user instead of creating one.
- `link_by_email` off does not attach to an existing email; on, it attaches only when `email_verified` is true.

Target: around 60 tests. `phpunit.xml` with no network, `Http::fake()` for every provider call.

---

## 15. Package tree as built

```
composer.json                       php ^8.2, illuminate/* ^11|^12, phpunit ^11
config/social-login.php             path + cache
stubs/social-login.json             all 9 providers, every one disabled, ${ENV} credentials
resources/providers/*.json          9 default entries (endpoints, maps, quirks)
resources/views/components/buttons.blade.php
resources/icons/*.svg               google, facebook, github, linkedin, apple, microsoft, x, gitlab, discord
routes/web.php                      per enabled provider
routes/api.php                      per enabled provider, when api.enabled
src/SocialLoginServiceProvider.php  merge, singleton, routes, publish tags, command
src/SocialLoginManager.php          providers(), has(), provider(), buttons(), redirect(), callback()
src/ProviderRepository.php          loads the JSON, deep merge, env placeholders, cache
src/Contracts/Provider.php          authorizeUrl(), exchange(), profile(), refresh(), capabilities()
src/Contracts/ProfileMapper.php
src/Contracts/TokenValidator.php
src/Data/SocialProfile.php
src/Data/SocialTokens.php
src/Data/SocialResult.php
src/Data/ProviderCapabilities.php
src/Engine/AuthorizationCodeFlow.php
src/Engine/Pkce.php
src/Engine/StateStore.php
src/Engine/JwksCache.php
src/Engine/IdTokenValidator.php
src/Engine/ProfileMapper.php
src/Providers/JsonProvider.php      the one generic driver
src/Providers/AppleClientSecret.php
src/Http/Controllers/WebRedirectController.php
src/Http/Controllers/WebCallbackController.php
src/Http/Controllers/ApiController.php
src/Http/Middleware/  (none by default)
src/Events/LoginSucceeded.php
src/Events/LoginFailed.php
src/Exceptions/*.php
src/Console/CheckCommand.php
src/Console/ProvidersCommand.php
database/migrations/create_social_identities_table.php.stub
schema/social-login.schema.json     JSON Schema, so an editor validates the file
tests/                              section 14
README.md  README.ar.md  CHANGELOG.md  SECURITY.md  LICENSE (MIT)
.github/workflows/tests.yml         matrix: php 8.2/8.3/8.4 x laravel 11/12
```

Dependencies: `illuminate/*` only, plus PHPUnit for dev. HTTP goes through Laravel's `Http` facade, so `Http::fake()` in tests needs no extra package, and no Guzzle client is added.

---

## 16. README plan (English and Arabic)

Same structure as the payments README, because he already ships that one:

1. What it is, in five lines, with the JSON promise first.
2. Install, publish, and the smallest possible working example (Google, five lines of config, one route).
3. The JSON file explained: settings, then one provider entry, then the full key table.
4. Every provider: its own section with the console steps (where to create the app, which callback URL to paste, which product or permission must be enabled), and the JSON block.
5. The unified profile: the field table, and the phone table with the honest answer per provider.
6. The API: routes, request and response bodies, error codes.
7. Turning a provider off: the exact table from section 10.
8. Adding a provider from JSON: the Spotify example.
9. Security notes: state, PKCE, nonce, `id_token` validation, what to store.
10. Optional identities layer.
11. Commands.
12. **Known gaps**, stated plainly, matching the payments README's honesty:
    - No provider is tested against a real developer account yet. Apple in particular needs a paid Apple Developer account and a `.p8` key, so Apple is implemented against the documented flow and covered by tests with generated keys, not a live login.
    - X and LinkedIn require app review or a product to be enabled before their scopes work, so their live paths are documented but not verified end to end.
    - No phone number from 8 of the 9 providers, and Microsoft's is usually empty.
    - No token storage or refresh persistence unless the identities layer is on.
    - No OAuth 1.0, no Telegram, no WhatsApp, no provider that needs a custom signature scheme without a driver class.
    - No account linking UI, no "unlink provider" endpoint, no admin panel.
    - Facebook's Graph version is pinned in JSON and must be bumped by hand when Facebook retires it (v25.0 is supported until July 2028).

The Arabic README is a full translation, not a summary, matching `README.ar.md` in the payments package.

---

## 17. Decisions for him before code

1. **Package name.** `0x15b3f/laravel-social-login`, namespace `SocialLogin\`. The alternative is `laravel-social-auth` / `SocialAuth\`. The name is on Packagist and in the namespace, so it should be settled now. My pick: `laravel-social-login`.
2. **The identities layer (section 11).** On by default and fully built, or built but off by default, or left for v2? My pick: built, off by default, one section in the README. It answers "register and log in in one call" without deciding for him how users are stored.
3. **The API on by default?** My pick: off by default, because a package that registers `/api/*` routes without being asked is a surprise. One JSON key turns it on.
4. **Which providers start enabled in the published stub.** My pick: none. Every one ships `false`, so a fresh install registers no routes until he fills credentials, which also means no accidental live login buttons.
5. **Provider order in the buttons.** File order, so he controls it by moving entries. No sort logic.

Once 1 to 5 are answered, the build order is: provider JSON + repository + manager, the generic engine with state and PKCE, id_token validation, the nine provider entries, the web routes, the API, the identities layer, the command, the tests, then both READMEs. The spec is the contract; if the build needs to change it, the spec changes first and he sees the diff.

---

## 18. Where the endpoint facts came from

Checked 29 December 2026:

- Google: `https://accounts.google.com/.well-known/openid-configuration`
- Microsoft: `https://login.microsoftonline.com/common/v2.0/.well-known/openid-configuration`
- Apple: `https://appleid.apple.com/.well-known/openid-configuration`
- LinkedIn: `https://www.linkedin.com/oauth/.well-known/openid-configuration`
- GitLab: `https://gitlab.com/.well-known/openid-configuration`
- Discord: `https://discord.com/.well-known/openid-configuration`
- X: `https://api.x.com/.well-known/oauth-authorization-server`, as documented in the official `xdevplatform/docs` repository (authorize `https://x.com/i/oauth2/authorize`, token `https://api.x.com/2/oauth2/token`, PKCE S256 required)
- GitHub: GitHub Docs, "Authorizing OAuth apps" (`https://github.com/login/oauth/authorize`, `https://github.com/login/oauth/access_token`, `user:email` for the emails endpoint)
- Facebook: Facebook Login "Manually Build a Login Flow" and the Graph API changelog (latest version v27.0, v25.0 supported until 29 July 2028)
