<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Checks Google reCAPTCHA v3 tokens. Forms do this through Form\RecaptchaType;
 * call it yourself for a JSON API.
 *
 * Unless both keys are set, verify() lets everything through: Google has no
 * always-pass test keys for v3, so local dev and tests need it off. One key
 * alone counts as off too - without the site key no browser could ever get a
 * token to check.
 */
final readonly class RecaptchaVerifier
{
    public function __construct(
        private string $siteKey,
        private string $secretKey,
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private float $minScore = 0.5,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->siteKey && '' !== $this->secretKey;
    }

    /** The public key for the browser; empty when the check is off, so the page needn't ask for a token. */
    public function getSiteKey(): string
    {
        return $this->isConfigured() ? $this->siteKey : '';
    }

    /**
     * When Google can't be reached the token passes: that makes a form less
     * bot-resistant for a while, rather than taking it down. Keep a rate
     * limiter behind it.
     */
    public function verify(string $token, ?string $clientIp, string $expectedAction): bool
    {
        if (!$this->isConfigured()) {
            return true;
        }

        if ('' === $token) {
            return false;
        }

        try {
            $result = $this->httpClient->request('POST', '/recaptcha/api/siteverify', [
                'body' => array_filter([
                    'secret' => $this->secretKey,
                    'response' => $token,
                    'remoteip' => $clientIp,
                ]),
            ])->toArray(false);
        } catch (\Throwable $exception) {
            $this->logger->warning('reCAPTCHA verification request failed, allowing the submission through.', ['exception' => $exception]);

            return true;
        }

        return true === ($result['success'] ?? false)
            && $expectedAction === ($result['action'] ?? null)
            && ($result['score'] ?? 0.0) >= $this->minScore;
    }
}
