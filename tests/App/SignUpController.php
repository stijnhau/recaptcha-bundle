<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Tests\App;

use Stijnhau\RecaptchaBundle\Form\RecaptchaType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final readonly class SignUpController
{
    public function __construct(
        private FormFactoryInterface $forms,
        private Environment $twig,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $form = $this->forms->createNamedBuilder('sign_up')->add('captcha', RecaptchaType::class)->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return new Response('Welcome');
        }

        return new Response(
            $this->twig->render('sign_up.html.twig', ['form' => $form->createView()]),
            $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK,
        );
    }
}
