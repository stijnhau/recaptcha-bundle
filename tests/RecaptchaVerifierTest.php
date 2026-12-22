<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Tests;

use Stijnhau\RecaptchaBundle\RecaptchaVerifier;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RecaptchaVerifierTest extends TestCase
{
    #[TestWith(['', ''])]
    #[TestWith(['site-key', ''])]
    #[TestWith(['', 'secret-key'])]
    public function testUnconfiguredVerifierAlwaysPassesWithoutMakingAnHttpCall(string $siteKey, string $secretKey): void
    {
        $verifier = $this->verifier($secretKey, new MockHttpClient(function (): never {
            self::fail('Should not make an HTTP call when unconfigured.');
        }), $siteKey);

        self::assertFalse($verifier->isConfigured());
        self::assertSame('', $verifier->getSiteKey());
        self::assertTrue($verifier->verify('', '127.0.0.1', 'register'));
        self::assertTrue($verifier->verify('some-token', '127.0.0.1', 'register'));
    }

    public function testConfiguredVerifierRejectsAnEmptyTokenWithoutMakingAnHttpCall(): void
    {
        $verifier = $this->verifier('secret-key', new MockHttpClient(function (): never {
            self::fail('Should not make an HTTP call for an empty token.');
        }));

        self::assertTrue($verifier->isConfigured());
        self::assertSame('site-key', $verifier->getSiteKey());
        self::assertFalse($verifier->verify('', '127.0.0.1', 'register'));
    }

    public function testSendsTheSecretTokenAndClientIpToSiteverifyAndAcceptsAHighScore(): void
    {
        $response = new JsonMockResponse(['success' => true, 'action' => 'register', 'score' => 0.9]);
        $verifier = $this->verifier('secret-key', new MockHttpClient($response, 'https://www.google.com'));

        self::assertTrue($verifier->verify('good-token', '203.0.113.7', 'register'));

        self::assertSame('POST', $response->getRequestMethod());
        self::assertSame('https://www.google.com/recaptcha/api/siteverify', $response->getRequestUrl());
        parse_str($response->getRequestOptions()['body'], $body);
        self::assertSame(['secret' => 'secret-key', 'response' => 'good-token', 'remoteip' => '203.0.113.7'], $body);
    }

    public function testRejectsALowScore(): void
    {
        $verifier = $this->verifier('secret-key', new MockHttpClient(new JsonMockResponse(['success' => true, 'action' => 'register', 'score' => 0.1]), 'https://www.google.com'));

        self::assertFalse($verifier->verify('bot-token', null, 'register'));
    }

    public function testTheMinimumScoreCanBeChanged(): void
    {
        $google = static fn (): JsonMockResponse => new JsonMockResponse(['success' => true, 'action' => 'register', 'score' => 0.6]);
        $client = new MockHttpClient($google, 'https://www.google.com');

        self::assertTrue((new RecaptchaVerifier('site-key', 'secret-key', $client, new NullLogger()))->verify('token', null, 'register'));
        self::assertFalse((new RecaptchaVerifier('site-key', 'secret-key', $client, new NullLogger(), 0.7))->verify('token', null, 'register'));
    }

    public function testRejectsAMismatchedAction(): void
    {
        $verifier = $this->verifier('secret-key', new MockHttpClient(new JsonMockResponse(['success' => true, 'action' => 'login', 'score' => 0.9]), 'https://www.google.com'));

        self::assertFalse($verifier->verify('token-for-a-different-action', null, 'register'));
    }

    public function testRejectsATokenGoogleSaysIsInvalid(): void
    {
        $verifier = $this->verifier('secret-key', new MockHttpClient(new JsonMockResponse(['success' => false, 'error-codes' => ['timeout-or-duplicate']]), 'https://www.google.com'));

        self::assertFalse($verifier->verify('a-reused-token', null, 'register'));
    }

    /**
     * A Google-side outage shouldn't take the app's form down with it.
     */
    public function testAFailedRequestFailsOpen(): void
    {
        $verifier = $this->verifier('secret-key', new MockHttpClient(new MockResponse('', ['error' => 'Could not resolve host']), 'https://www.google.com'));

        self::assertTrue($verifier->verify('some-token', null, 'register'));
    }

    private function verifier(string $secretKey, MockHttpClient $client, string $siteKey = 'site-key'): RecaptchaVerifier
    {
        return new RecaptchaVerifier($siteKey, $secretKey, $client, new NullLogger());
    }
}
