<?php

declare(strict_types=1);

namespace Stijnhau\RecaptchaBundle;

use Stijnhau\RecaptchaBundle\Form\RecaptchaType;
use Stijnhau\RecaptchaBundle\Validator\RecaptchaValidator;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * stijnhau_recaptcha:
 *     site_key: '%env(RECAPTCHA_SITE_KEY)%'
 *     secret_key: '%env(RECAPTCHA_SECRET_KEY)%'
 *     min_score: 0.5     # 0.0 is surely a bot, 1.0 surely a person
 */
final class StijnhauRecaptchaBundle extends AbstractBundle
{
    /** The scoped HTTP client that talks to Google; tests give it a mock_response_factory. */
    public const string HTTP_CLIENT = 'stijnhau_recaptcha.client';

    protected string $extensionAlias = 'stijnhau_recaptcha';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('site_key')->defaultValue('%env(RECAPTCHA_SITE_KEY)%')->end()
                ->scalarNode('secret_key')->defaultValue('%env(RECAPTCHA_SECRET_KEY)%')->end()
                ->floatNode('min_score')->defaultValue(0.5)->min(0)->max(1)->end()
            ->end();
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('framework', ['http_client' => ['scoped_clients' => [
            self::HTTP_CLIENT => ['base_uri' => 'https://www.google.com', 'timeout' => 5],
        ]]]);
        // Before the app's own themes, so those can override its blocks.
        $builder->prependExtensionConfig('twig', ['form_themes' => ['@StijnhauRecaptcha/form/recaptcha.html.twig']]);
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services()->defaults()->private();

        $services->set(RecaptchaVerifier::class)
            ->args([
                $config['site_key'],
                $config['secret_key'],
                service(self::HTTP_CLIENT),
                service('logger'),
                $config['min_score'],
            ]);

        $services->set(RecaptchaType::class)
            ->args([service(RecaptchaVerifier::class)])
            ->tag('form.type');

        $services->set(RecaptchaValidator::class)
            ->args([service(RecaptchaVerifier::class), service('request_stack')])
            ->tag('validator.constraint_validator');
    }
}
