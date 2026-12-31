# Sepidar PHP SDK

[فارسی](#fa) · [English](#en) · [Swagger](https://pourjanali.github.io/sepidar-api-docs/) · [OpenAPI 112](https://pourjanali.github.io/sepidar-api-docs/sepidar-api.json) · [MIT](License)

ECommerce authentication and legacy integrations · ورود با کد اتصال و روش‌های قبلی

<a id="fa"></a>
<div dir="rtl">

## فارسی

### راه‌اندازی

فایل [SepidarECommerceClient.php](SepidarECommerceClient.php) را کنار اسکریپت خود قرار دهید. PHP 8 با افزونهٔ cURL کافی است و Composer لازم نیست. مقادیر زیر را در محیط اجرای PHP تنظیم کنید. کلاس فایل `.env` را خودکار نمی‌خواند.

```dotenv
SEPIDAR_API_URL=http://localhost:7373/api
SEPIDAR_CONNECTION_CODE=replace-with-test-code
```

### نمونهٔ ورود، تمدید و لغو آزمایشی

این نمونه در انتها نشست را لغو می‌کند. درخواست‌های کاری را پس از ورود و پیش از لغو قرار دهید.

```php
use App\Sepidar\SepidarECommerceClient;

require_once __DIR__ . '/SepidarECommerceClient.php';
$client = new SepidarECommerceClient(getenv('SEPIDAR_API_URL'));
$login = $client->login(getenv('SEPIDAR_CONNECTION_CODE'));
if (!$login['success']) {
    throw new RuntimeException($login['message']);
}

$headers = $client->getAuthenticatedHeaders();
// $items = $client->get('Items', $integration);
$refresh = $client->refresh();
if (!$refresh['success']) {
    throw new RuntimeException($refresh['message']);
}
$logout = $client->revoke();
if (!$logout['success']) {
    throw new RuntimeException($logout['message']);
}
```

### درخواست احرازشده

متدهای `get($path, $integration)` و `post($path, $body, $integration)` توکن دسترسی را با Bearer می‌فرستند. برای مسیرهایی که فقط Bearer می‌خواهند، آرگومان آخر را حذف کنید. طبق تعریف `GET /Items` در نسخهٔ ۱۱۲، چهار هدر زیر لازم است. سه مقدار اول را از فرایند یکپارچه‌سازی خود تأمین کنید. کلاس جدید این مقادیر را تولید نمی‌کند.

```php
$integration = [
    'IntegrationID' => $integrationId,
    'ArbitraryCode' => $uuid,
    'EncArbitraryCode' => $encryptedCode,
    'GenerationVersion' => 101,
];
$items = $client->get('Items', $integration);
```

### مدیریت نشست و خطا

- خروجی موفق شامل `success`، `status` و `data` است. در خطا `message` را بررسی کنید. وضعیت صفر یعنی پاسخ HTTP در دسترس نیست. پیش از ورود یا پس از لغو، دریافت هدرها خطای `LogicException` می‌دهد.
- برای هر حساب و آدرس، نمونهٔ جدا بسازید. نشست فقط در حافظه است. در اجرای بعدی با `refresh($savedRefreshToken)` نشست را از سر بگیرید و پس از موفقیت، `data.RefreshToken` جدید را در محل امن جایگزین کنید. برای لغو مستقیم از `revoke($savedRefreshToken)` استفاده کنید.
- تمدید دستی است. خطای تمدید یا لغو، توکن‌های قبلی را از حافظه حذف نمی‌کند. در خطای ۴۰۱ ابتدا اعتبار توکن، هدرها و دسترسی را بررسی کنید. درخواست ثبت سند را خودکار تکرار نکنید.
- بیرون از محیط محلی از HTTPS استفاده کنید. کد اتصال، هدرها و پاسخ ورود و تمدید را در لاگ یا خروجی عمومی قرار ندهید.

### روش‌های قبلی

[کلاینت قبلی](SepidarApiClient.php) برای ورود با سریال، نسخه، نام کاربری و رمز یا `setDirectKeys()` حفظ شده است. به OpenSSL و cURL نیاز دارد. [نمونه‌ها](examples/) را فقط در محیط آزمایش اجرا کنید. کلاینت قدیمی اعتبار گواهی TLS را بررسی نمی‌کند و برخی نمونه‌ها اطلاعات ورود را چاپ می‌کنند. [نمونهٔ CLI جدید](examples/example-ecommerce.php) با `php examples/example-ecommerce.php` اجرا می‌شود و در پایان برای لغو نشست تلاش می‌کند.

</div>

<a id="en"></a>

## English

### Setup

Copy [SepidarECommerceClient.php](SepidarECommerceClient.php) next to your script. Use PHP 8 with cURL. No Composer installation is required. Export the following variables in the PHP process environment. The class does not load dotenv files.

```dotenv
SEPIDAR_API_URL=http://localhost:7373/api
SEPIDAR_CONNECTION_CODE=replace-with-test-code
```

### Sign in, rotate and revoke a test session

This example revokes the session at the end. Place application calls after login and before revoke.

```php
use App\Sepidar\SepidarECommerceClient;

require_once __DIR__ . '/SepidarECommerceClient.php';
$client = new SepidarECommerceClient(getenv('SEPIDAR_API_URL'));
$login = $client->login(getenv('SEPIDAR_CONNECTION_CODE'));
if (!$login['success']) {
    throw new RuntimeException($login['message']);
}

$headers = $client->getAuthenticatedHeaders();
// $items = $client->get('Items', $integration);
$refresh = $client->refresh();
if (!$refresh['success']) {
    throw new RuntimeException($refresh['message']);
}
$logout = $client->revoke();
if (!$logout['success']) {
    throw new RuntimeException($logout['message']);
}
```

### Authenticated requests

`get($path, $integration)` and `post($path, $body, $integration)` add the access token as a Bearer credential. Omit the last argument for Bearer-only endpoints. The API 112 schema for `GET /Items` requires the four headers below. Provide the first three values from your integration workflow. The new class does not generate them.

```php
$integration = [
    'IntegrationID' => $integrationId,
    'ArbitraryCode' => $uuid,
    'EncArbitraryCode' => $encryptedCode,
    'GenerationVersion' => 101,
];
$items = $client->get('Items', $integration);
```

### Session and error handling

- Success returns `success`, `status` and `data`. Check `message` on failure. Status zero means no HTTP response is available. Requesting headers before login or after revoke throws `LogicException`.
- Use one instance per account and URL. State is in memory only. Resume in another process with `refresh($savedRefreshToken)`. Replace the stored secret with the new `data.RefreshToken` after success. Use `revoke($savedRefreshToken)` for direct revocation.
- Refresh is explicit. Failed refresh or revoke leaves local tokens unchanged. On 401, check credentials, headers and permissions before retrying. Avoid automatic retries for writes.
- Use HTTPS outside local development. Keep the connection code, headers and token responses out of logs and public output.

### Legacy authentication

The [original client](SepidarApiClient.php) supports serial and generation version with username/password or `setDirectKeys()`. It requires OpenSSL and cURL. Use the [legacy examples](examples/) only in a test environment. The legacy transport disables TLS certificate verification and some examples print credentials. Run the [new CLI example](examples/example-ecommerce.php) with `php examples/example-ecommerce.php`. It attempts revocation on exit.

## ECommerce API · قرارداد درخواست‌ها

| POST · relative to `/api` | JSON body · بدنه | HTTP 201 · پاسخ |
| --- | --- | --- |
| `/Users/ECommerceLogin` | `{"ConnectionCode":"…"}` | `AccessToken`, `RefreshToken`, `UserID`, `Title` |
| `/Users/ECommerceRefresh` | `{"RefreshToken":"…"}` | `AccessToken`, `RefreshToken`, `UserID`, `Title` |
| `/Users/ECommerceRevoke` | `{"RefreshToken":"…"}` | Response envelope · پاسخ سرویس |

[Desktop tester](https://github.com/pourjanali/SepidarAPITester) · [PHP SDK](https://github.com/pourjanali/sepidar-php-sdk) · [Laravel examples](https://github.com/pourjanali/sepidar-laravel)
