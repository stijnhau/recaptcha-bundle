<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * The value must be a reCAPTCHA v3 token for $action that Google scores as a
 * person. Form\RecaptchaType adds it for you.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class Recaptcha extends Constraint
{
    public string $message = 'Please confirm you are not a robot.';
    public string $action = 'register';

    /**
     * @param list<string>|null $groups
     */
    public function __construct(?string $action = null, ?string $message = null, ?array $groups = null, mixed $payload = null)
    {
        parent::__construct(null, $groups, $payload);

        $this->action = $action ?? $this->action;
        $this->message = $message ?? $this->message;
    }
}
