<div dir="rtl">

# laravel-social-login

دخول اجتماعي للارافيل، وكل مزوّد عنده مدخل واحد في ملف JSON. جوجل، فيسبوك، جيتهب، لينكدإن، أبل، مايكروسوفت، إكس، جيتلاب، ديسكورد، وأي خدمة تانية بتتكلم OAuth 2.0 أو OpenID Connect.

- ملف JSON واحد بيحدد المزوّدين الموجودين، وبياناتهم، والصلاحيات المطلوبة، وإزاي بيانات كل مزوّد تتحوّل لمستخدم.
- بيرجع لك بروفايل واحد بنفس الشكل من كل المزوّدين، فالكود بتاعك ما بيفرّقش بين مزوّد ومزوّد.
- المزوّد اللي تقفله مالوش routes ولا زرار ولا سطر في الـAPI، والرابط بتاعه بيرجّع 404 عادي.
- إضافة مزوّد جديد = كائن JSON. مفيش كلاس، مفيش ملف إعدادات، مفيش كود.

محتاج PHP 8.2 أو أحدث، ولارافيل 11 أو 12.

## التنصيب

```bash
composer require 0x15b3f/laravel-social-login
php artisan vendor:publish --tag=social-login-config
```

الأمر بينشر ملف `config/social-login.json` وفيه التسعة مزوّدين جاهزين وكلهم مقفولين. حطّ البيانات اللي معاك، وخلّي `enabled` بـ `true` للمزوّد اللي عايزه، وبعدها:

```bash
php artisan social-login:check
```

بيطبع كل مزوّد، وهل شغّال ولا لأ، وإيه الناقص، والـcallback URL اللي تحطه في لوحة المزوّد.

## بداية سريعة بجوجل

```json
"google": {
    "enabled": true,
    "client_id": "${GOOGLE_CLIENT_ID}",
    "client_secret": "${GOOGLE_CLIENT_SECRET}"
}
```

`${GOOGLE_CLIENT_ID}` بيتقرأ من البيئة، فالملف ما فيهوش أي سر وينفع يترفع على جيتهب زي ما هو. باقي حاجة جوجل (العناوين، الصلاحيات، المابنج) موجودة في الملف أصلاً.

ساعتها بيبقى عندك راوتين:

```
GET /auth/google/redirect
GET /auth/google/callback
```

وحطّ الزرار في أي مكان:

```blade
<x-social-login-buttons />
```

وفي الكول باك، الباكدج بيحط البروفايل في السيشن باسم `social_login` وبيحوّل على `after_login`:

```php
Route::get('/dashboard', function () {
    $profile = session('social_login');

    // $profile['email'], $profile['name'], $profile['avatar_url'], ...
});
```

ولو عايز تتحكم بنفسك، سيب الراوتس الجاهزة واستخدم المانجر:

```php
use SocialLogin\Facades\SocialLogin;

$result = SocialLogin::callback('google', $request);

$result->profile->email;
$result->profile->isComplete();
$result->tokens->accessToken;
```

## ملف الـJSON

فيه بلوكين: `settings` و `providers`. قايمة المفاتيح كاملة في [spec/API.md](spec/API.md)، وملف `schema/social-login.schema.json` بيخلّي الإديتور يفحص الملف وانت بتكتب.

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

ملفك بيتدمج فوق الافتراضي بتاع الباكدج لنفس المزوّد. المفاتيح اللي تكتبها هي اللي تكسب، والقوايم بتستبدل مش بتتضاف، وأي حاجة تسيبها فاضية بتاخد الافتراضي. وده اللي بيخلّي تحديث الباكدج يصلّح عنوان endpoint انت ما لمستهوش من غير ما يلمس بياناتك.

## المزوّدين

كل مزوّد تحت موجود في الملف الجاهز بعناوينه الحقيقية ومشاكله متعالجة.

| المزوّد | البروتوكول | الكول باك | الموبايل | ملاحظات |
| --- | --- | --- | --- | --- |
| google | OpenID Connect | GET | لا | `hd` و `prompt` بيتحطوا في `authorize_params` |
| facebook | OAuth2 + Graph | GET | لا | الإيميل ممكن يغيب؛ إصدار Graph مفتاح في الـJSON (`v25.0` افتراضيًا، مدعوم لحد يوليو 2028) |
| github | OAuth2 | GET | لا | الإيميل المخفي محتاج النداء التاني، وهو متظبّط |
| linkedin | OpenID Connect | GET | لا | التطبيق محتاج منتج "Sign In with LinkedIn using OpenID Connect" |
| apple | OpenID Connect | POST | لا | `client_secret` عبارة عن JWT متوقّع بمفتاح `.p8`؛ الاسم بييجي أول مرة بس |
| microsoft | OpenID Connect | GET | أحيانًا | `mobilePhone` من Graph، وغالبًا فاضي؛ الـtenant `${MICROSOFT_TENANT:-common}` |
| x | OAuth2 | GET | لا | PKCE إجباري، وتوكن endpoint بـBasic auth |
| gitlab | OpenID Connect | GET | لا | بيشتغل على سيرفر خاص، غيّر العناوين أو حط `discovery_url` |
| discord | OpenID Connect | GET | لا | `identify` مع `email` كفاية |

### جوجل

1. اعمل OAuth client في Google Cloud، نوعه "Web application".
2. ضيف `https://your-app.test/auth/google/callback` في authorized redirect URIs.
3. حط الـclient id والسر في `GOOGLE_CLIENT_ID` و `GOOGLE_CLIENT_SECRET`.

### فيسبوك

1. اعمل تطبيق على developers.facebook.com، وضيف منتج Facebook Login.
2. حط `https://your-app.test/auth/facebook/callback` في valid OAuth redirect URIs.
3. `FACEBOOK_CLIENT_ID` و `FACEBOOK_CLIENT_SECRET`. فيسبوك بيرجّع الإيميل بس لو الحساب عنده واحد؛ حساب برقم موبايل بس بيرجع `email: null`، وده مش خطأ.

### جيتهب

1. Settings، Developer settings، OAuth Apps، New OAuth App.
2. Callback URL: `https://your-app.test/auth/github/callback`.
3. `GITHUB_CLIENT_ID` و `GITHUB_CLIENT_SECRET`.

جيتهب بيخفي إيميل أي حد مغيّر إعداد الخصوصية. الباكدج بينادي `/user/emails` وبياخد العنوان الأساسي المتحقَّق منه. ومن 5 يناير 2027 التطبيقات الجديدة بتاخد توكنات بتنتهي، فخزّن الـrefresh token لو هتحتاج التوكن بعدين.

### لينكدإن

1. اعمل تطبيق، وبعدها اطلب منتج "Sign In with LinkedIn using OpenID Connect". من غيره الصلاحيات بترجع `unauthorized_scope_error` والرسالة مش موضّحة.
2. Redirect URL: `https://your-app.test/auth/linkedin/callback`.

### أبل

1. في حساب المطوّر، اعمل Services ID للويب، ومفتاح مفعّل عليه Sign in with Apple. نزّل الـ`.p8` مرة واحدة؛ أبل مش بتديه تاني.
2. حط return URL بـ `https://your-app.test/auth/apple/callback` على دومين حقيقي. أبل بترفض `localhost` و `http`.
3. خلّي `APPLE_KEY_PATH` على ملف الـ`.p8`، وحط `APPLE_KEY_ID` و `APPLE_TEAM_ID` و `APPLE_CLIENT_ID`.

أبل بتبعت الكول باك POST مش redirect بكويري، وعشان كده الراوت بتاعها بتقبل `POST`. وكمان بتبعت اسم المستخدم أول مرة بس ومش بتبعت تاني، فاحفظ البروفايل أول ما ييجي.

### مايكروسوفت

1. سجّل تطبيق في Entra ID، ضيف منصة الويب، وredirect URI `https://your-app.test/auth/microsoft/callback`.
2. اعمل client secret، وحط `MICROSOFT_CLIENT_ID` و `MICROSOFT_CLIENT_SECRET`، و `MICROSOFT_TENANT` لو مش multi-tenant.

### إكس

1. اعمل project و app في بوابة مطوّري إكس، وحط الكول باك `https://your-app.test/auth/x/callback`.
2. حط `X_CLIENT_ID` و `X_CLIENT_SECRET`. إكس مش بيرجّع إيميل خالص، والملف الجاهز فيه `"require": []` عشان كده.

### جيتلاب

1. Preferences، Applications، اعمل application بصلاحيات `openid profile email`.
2. Redirect URI: `https://your-app.test/auth/gitlab/callback`. ولو على سيرفر خاص حط `GITLAB_URL`.

### ديسكورد

1. Developer portal، New Application، OAuth2، ضيف الـredirect `https://your-app.test/auth/discord/callback`.
2. حط `DISCORD_CLIENT_ID` و `DISCORD_CLIENT_SECRET`.

## البروفايل

كل المزوّدين بينتهوا لكائن واحد:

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

`raw` هي بيانات المزوّد زي ما هي، لو احتجت حقل مش في اللستة. و `claims` هي الـ`id_token` بعد التحقق منها، لو المزوّد بعتها.

### بخصوص رقم الموبايل

أغلب المزوّدين مش بيرجّعوه، والباكدج مش بيدّعي غير كده:

| المزوّد | الموبايل |
| --- | --- |
| microsoft | ممكن، من `mobilePhone` في Graph، وكثيرًا فاضي |
| google, facebook, github, linkedin, apple, x, gitlab, discord | لا |

فالـ`phone` بيكون `null` في الحالة العادية، و `phone_verified` بيكون `false` إلا لو المزوّد بيضمن الرقم، و `missing` بيقول لك إيه اللي تطلبه:

```php
if (in_array('phone', $result->profile->missing, true)) {
    return redirect()->route('profile.complete'); // الشاشة بتاعتك
}
```

ولو عايزه إجباري، ده تغيير في الإعدادات: `"require": ["email", "phone"]`. مفيش استثناءات بترمى، البروفايل بيقول الناقص بس. والباكدج مش بيبعت SMS ومش بيتحقق من الأرقام.

## الـAPI

شغالة افتراضيًا تحت `/api/social`. اقفلها بـ `"api": { "enabled": false }`.

```
GET  /api/social/providers            اللي ترسمه في شاشة الدخول
GET  /api/social/{provider}/redirect  authorize URL مع state
POST /api/social/{provider}/callback  الكود والـstate، لتطبيق ويب
POST /api/social/{provider}/token     الكود و PKCE verifier، لتطبيق موبايل
POST /api/social/{provider}/refresh   توكن جديد من refresh token
```

`/providers` بيرجّع الشغّال بس، فأي كلاينت بيبني زراير من الرد ده بيفقد المزوّد المقفول من غير أي كود. والأخطاء بترجع بشكل واحد:

```json
{ "error": { "code": "invalid_state", "message": "The login session expired or was already used. Start again.", "provider": "google" } }
```

## إقفال مزوّد

حط `"enabled": false` أو امسح المدخل، وبعدها نضّف كاش الإعدادات.

ده بيشيل الراوتس (ويختفي من `route:list`)، والزرار، والسطر في `/api/social/providers`، والسطر في `SocialLogin::providers()`. والرابط بيرجّع 404 عادي. والبيانات مش بتتفحص وهو مقفول، فمدخل فاضي مش مشكلة.

## إضافة مزوّد

أي خدمة OAuth 2.0 أو OpenID Connect بتشتغل ككائن JSON. سبوتيفاي مثلًا:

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

والراوتس بتبقى موجودة على الطلب اللي بعده.

في مزوّدين محتاجين أكتر من مدخل JSON: OAuth 1.0، أو توقيع بدل الكود، أو تبادل توكن على خطوتين. دول محتاجين كلاس بيطبّق `SocialLogin\Contracts\Provider`، والمدخل بيشاور عليه بـ `"driver": "App\\Social\\SomeProvider"`. المحرّك ما بيعرفش أي مزوّد بالاسم.

## ملاحظات أمان

- الـ`state` عشوائي، ومحفوظ في السيشن، واستخدامه مرة واحدة، وبينتهي بعد `state_ttl`.
- PKCE بـ S256 بس. الـverifier مش بيطلع من السيشن في مسار المتصفح.
- توقيع الـ`id_token` بيتفحص على JWKS بتاع المزوّد، وكمان `iss` و `aud` و `exp` و `nonce`. وأي مزوّد من غير `jwks_uri` مش بيتعتمد عليه في الـclaims.
- الـredirect في المتصفح مش دليل على أي حاجة؛ تبادل الكود هو اللي بيثبت الدخول.
- الـredirect URI لازم يكون `https` إلا لو فتحت `allow_http_redirect_uri` للتطوير المحلي.
- الأسرار في البيئة مش في ملف الـJSON، ومفيش أي سر بيتكتب في اللوج.

## اختياري: جدول الهويات

لو عايز الباكدج يحفظ الربط بين هوية المزوّد والمستخدم بتاعك، شغّله:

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

بيعمل مستخدم بس لو سبت `create` شغّال، وبيملأ الأعمدة اللي تكتبها في `fill` بس، ومش بيحط باسورد أبدًا، والربط بحساب موجود بالإيميل بيحصل بس لو فتحت `link_by_email` والمزوّد قال إن الإيميل متحقَّق منه. مقفول افتراضيًا.

## الأوامر

```
php artisan social-login:check
php artisan social-login:providers --json
```

## الاختبارات

```bash
composer test
```

الاختبارات بتشتغل على ردود مزوّدين متظبّطة، فمش محتاجة بيانات حقيقية ولا إنترنت.

## الناقص

- مفيش مزوّد اتجرّب على حساب مطوّر حقيقي لحد الآن. أبل محتاجة حساب مطوّر مدفوع ومفتاح `.p8`، فهي مغطّاة باختبارات بمفاتيح مولّدة مش بدخول حقيقي.
- إكس ولينكدإن بتحتاج موافقة تطبيق أو منتج مفعّل، فمساراتهم الحقيقية موثّقة بس مش متجرّبة من الأول للآخر.
- مايكروسوفت هي الوحيدة اللي ممكن ترجّع رقم موبايل، وكثيرًا فاضي.
- مفيش تخزين توكنات ولا تجديد محفوظ إلا لو جدول الهويات شغّال.
- مفيش OAuth 1.0، ولا تليجرام، ولا واتساب، ولا أي مزوّد محتاج توقيع خاص من غير كلاس.
- مفيش شاشة ربط حسابات ولا endpoint لفك الربط.
- إصدار Graph فيسبوك متثبّت في الـJSON. غيّره لما فيسبوك تسحب v25.0 في يوليو 2028.

## الترخيص

MIT. شوف [LICENSE](LICENSE).

</div>
