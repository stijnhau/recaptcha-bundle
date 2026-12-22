<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Test;

use Symfony\Component\HttpClient\Response\JsonMockResponse;

/**
 * Stands in for Google in an app's tests, as the mock_response_factory of the
 * stijnhau_recaptcha.client HTTP client. PASSING_TOKEN is a person; any other
 * token gets Google's answer to a forged one.
 */
final readonly class FakeSiteverify
{
    public const string PASSING_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

    public function __construct(
        private string $action = 'register',
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): JsonMockResponse
    {
        parse_str($options['body'] ?? '', $body);

        return new JsonMockResponse(self::PASSING_TOKEN === ($body['response'] ?? null)
            ? ['success' => true, 'action' => $this->action, 'score' => 0.9]
            : ['success' => false, 'error-codes' => ['invalid-input-response']]);
    }
}
