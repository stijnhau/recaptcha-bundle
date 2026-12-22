<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use Stijnhau\RecaptchaBundle\Test\FakeSiteverify;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RecaptchaFormTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->keys('the-site-key', 'the-secret');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        unset($_SERVER['RECAPTCHA_SITE_KEY'], $_SERVER['RECAPTCHA_SECRET_KEY']);
    }

    public function testThePageAsksGoogleForATokenOnSubmit(): void
    {
        $crawler = static::createClient()->request('GET', '/sign-up');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('input[type="hidden"][name="sign_up[captcha]"]'));
        $script = $crawler->filter('form script');
        self::assertCount(1, $script);
        self::assertNull($script->attr('nonce'));
        self::assertStringContainsString('https://www.google.com/recaptcha/api.js?render=', $script->text());
        self::assertStringContainsString("var siteKey = 'the\\u002Dsite\\u002Dkey';", $script->text());
        self::assertStringContainsString("var action = 'register';", $script->text());
    }

    public function testAnAppsFormThemeCanGiveTheScriptANonce(): void
    {
        $crawler = static::createClient(['environment' => 'nonce'])->request('GET', '/sign-up');

        self::assertSame('abc123', $crawler->filter('form script')->attr('nonce'));
    }

    public function testAValidTokenPasses(): void
    {
        $client = static::createClient();
        $client->request('POST', '/sign-up', ['sign_up' => ['captcha' => FakeSiteverify::PASSING_TOKEN]]);

        self::assertResponseIsSuccessful();
        self::assertSame('Welcome', $client->getResponse()->getContent());
    }

    #[TestWith(['', 'en', 'Please confirm you are not a robot.'])]
    #[TestWith(['forged-token', 'en', 'Please confirm you are not a robot.'])]
    #[TestWith(['forged-token', 'fr', 'Veuillez confirmer que vous n’êtes pas un robot.'])]
    #[TestWith(['forged-token', 'nl', 'Bevestig dat je geen robot bent.'])]
    public function testAMissingOrRejectedTokenIsAnErrorNextToTheField(string $token, string $language, string $message): void
    {
        $client = static::createClient();
        $crawler = $client->request('POST', '/sign-up', ['sign_up' => ['captcha' => $token]], server: ['HTTP_ACCEPT_LANGUAGE' => $language]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame($message, $crawler->filter('form li')->text());
        // Tokens are single-use, so a submitted one is never echoed back.
        self::assertSame('', (string) $crawler->filter('input[name="sign_up[captcha]"]')->attr('value'));
    }

    #[TestWith(['', ''])]
    #[TestWith(['the-site-key', ''])]
    #[TestWith(['', 'the-secret'])]
    public function testWithoutBothKeysThereIsNoScriptAndEverythingPasses(string $siteKey, string $secretKey): void
    {
        $this->keys($siteKey, $secretKey);
        $client = static::createClient();

        $crawler = $client->request('GET', '/sign-up');
        self::assertCount(0, $crawler->filter('script'));

        $client->submit($crawler->selectButton('Sign up')->form());
        self::assertSame('Welcome', $client->getResponse()->getContent());
    }

    private function keys(string $siteKey, string $secretKey): void
    {
        $_SERVER['RECAPTCHA_SITE_KEY'] = $siteKey;
        $_SERVER['RECAPTCHA_SECRET_KEY'] = $secretKey;
    }
}
