# StijnhauRecaptchaBundle

Google reCAPTCHA v3 for Symfony apps. Shared by [CityWars](https://github.com/stijnhau/CityWars), [Crime-Life](https://github.com/stijnhau/Crime-life) and [F1Manager](https://github.com/stijnhau/F1Manager).

| Piece | What it does |
|---|---|
| `Form\RecaptchaType` | A hidden form field that gets a token from Google on submit and checks it |
| `Validator\Recaptcha` | The constraint behind that field |
| `RecaptchaVerifier` | The check itself, to call from a JSON API |
| `Test\FakeSiteverify` | Stands in for Google in your tests |

- **Off until both keys are set.** There is no script on the page and every submission passes, so local dev needs no Google account.
- **When Google can't be reached, submissions pass**, with a warning in the log. Keep a rate limiter behind the form.

## Install

```bash
composer require stijnhau/recaptcha-bundle
```

Without Flex, register `Stijnhau\RecaptchaBundle\StijnhauRecaptchaBundle` in `config/bundles.php`.

Create a key of type v3 at <https://www.google.com/recaptcha/admin>. Both variables must exist, but may be empty:

```dotenv
RECAPTCHA_SITE_KEY=
RECAPTCHA_SECRET_KEY=
```

The configuration is optional. These are the defaults:

```yaml
# config/packages/stijnhau_recaptcha.yaml
stijnhau_recaptcha:
    site_key: '%env(RECAPTCHA_SITE_KEY)%'
    secret_key: '%env(RECAPTCHA_SECRET_KEY)%'
    min_score: 0.5     # 0.0 is surely a bot, 1.0 surely a person
```

## In a form

```php
use Stijnhau\RecaptchaBundle\Form\RecaptchaType;

$builder->add('captcha', RecaptchaType::class, ['recaptcha_action' => 'register']);
```

`register` is the default action. The error message comes in English, French and Dutch; override it in your app's `validators` translations.

## In a JSON API

Give the page `$verifier->getSiteKey()` (empty when the check is off), have it call `grecaptcha.execute(siteKey, {action: 'register'})` right before sending, and check the token:

```php
if (!$verifier->verify($token, $request->getClientIp(), 'register')) {
    // refuse
}
```

## Content-Security-Policy

Allow `https://www.google.com` and `https://www.gstatic.com` in `script-src`, and `https://www.google.com` in `frame-src`.

The form field's script is inline. If your policy asks for a nonce, add it in a form theme of your own:

```twig
{# templates/form/recaptcha_nonce.html.twig #}
{% block recaptcha_script_attributes %}nonce="{{ csp_nonce() }}"{% endblock %}
```

```yaml
# config/packages/twig.yaml
twig:
    form_themes: ['form/recaptcha_nonce.html.twig']
```

## In your tests

Leave the keys empty to skip the check, or set them to anything and fake Google:

```yaml
# config/packages/stijnhau_recaptcha.yaml
when@test:
    framework:
        http_client:
            scoped_clients:
                stijnhau_recaptcha.client:
                    mock_response_factory: Stijnhau\RecaptchaBundle\Test\FakeSiteverify
    services:
        Stijnhau\RecaptchaBundle\Test\FakeSiteverify: ~
```

`FakeSiteverify::PASSING_TOKEN` then passes, and any other token is refused.

## Tests

```bash
composer install
vendor/bin/phpunit
```
