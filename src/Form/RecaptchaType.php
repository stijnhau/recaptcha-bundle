<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Form;

use Stijnhau\RecaptchaBundle\RecaptchaVerifier;
use Stijnhau\RecaptchaBundle\Validator\Recaptcha;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * reCAPTCHA v3 has nothing to solve, so this is a hidden input. The script in
 * templates/form/recaptcha.html.twig asks Google for a token when the form is
 * submitted (tokens expire after about 2 minutes, so not on page load), puts
 * it in the input and lets the submission go on. The Recaptcha constraint
 * then checks it.
 *
 * While the check is off (see RecaptchaVerifier) there is no script.
 *
 * @extends AbstractType<string>
 */
final class RecaptchaType extends AbstractType
{
    public function __construct(
        private readonly RecaptchaVerifier $verifier,
    ) {
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['site_key'] = $this->verifier->getSiteKey();
        $view->vars['recaptcha_action'] = $options['recaptcha_action'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'recaptcha_action' => 'register',
            'mapped' => false,
            'label' => false,
            // HiddenType hands its errors to the parent form; keep them next to the field.
            'error_bubbling' => false,
            'constraints' => static fn (Options $options): array => [new Recaptcha($options['recaptcha_action'])],
        ]);
        $resolver->setAllowedTypes('recaptcha_action', 'string');
    }

    public function getParent(): string
    {
        return HiddenType::class;
    }
}
