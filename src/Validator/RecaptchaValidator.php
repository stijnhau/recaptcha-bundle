<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Validator;

use Stijnhau\RecaptchaBundle\RecaptchaVerifier;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class RecaptchaValidator extends ConstraintValidator
{
    public function __construct(
        private readonly RecaptchaVerifier $verifier,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Recaptcha) {
            throw new UnexpectedTypeException($constraint, Recaptcha::class);
        }

        $clientIp = $this->requestStack->getCurrentRequest()?->getClientIp();

        // An empty value is a missing token, so unlike most constraints this one doesn't skip it.
        if (!$this->verifier->verify(\is_string($value) ? $value : '', $clientIp, $constraint->action)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
