<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle\Tests\App;

use Stijnhau\RecaptchaBundle\StijnhauRecaptchaBundle;
use Stijnhau\RecaptchaBundle\Test\FakeSiteverify;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Environment "test": both keys set, Google faked. "nonce": with the app's own form theme as well.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new StijnhauRecaptchaBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/stijnhau_recaptcha_bundle_tests/cache/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/stijnhau_recaptcha_bundle_tests/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'router' => ['utf8' => true],
            'default_locale' => 'en',
            'enabled_locales' => ['en', 'fr', 'nl'],
            'set_locale_from_accept_language' => true,
            'form' => ['csrf_protection' => false],
            'csrf_protection' => false,
            'http_client' => ['scoped_clients' => [
                StijnhauRecaptchaBundle::HTTP_CLIENT => ['mock_response_factory' => FakeSiteverify::class],
            ]],
        ]);
        $container->extension('twig', [
            'default_path' => __DIR__.'/templates',
            'strict_variables' => true,
            'form_themes' => 'nonce' === $this->environment ? ['nonce_theme.html.twig'] : [],
        ]);

        $services = $container->services();
        $services->set(FakeSiteverify::class);
        $services->set(SignUpController::class)
            ->args([service('form.factory'), service('twig')])
            ->tag('controller.service_arguments')
            ->public();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('sign_up', '/sign-up')->controller(SignUpController::class);
    }
}
