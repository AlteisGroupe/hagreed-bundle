<?php

namespace Alteis\HagreedBundle\Tests;

use Alteis\HagreedBundle\Command\ExportConsentsCommand;
use Alteis\HagreedBundle\Service\ApiHagreedInterface;
use Alteis\HagreedBundle\Tests\Kernel\TestKernel;
use Alteis\HagreedBundle\Twig\HagreedExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Error\RuntimeError;

class AlteisHagreedBundleTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        restore_exception_handler();
    }

    public function testBundleBootsWithDefaultConfig(): void
    {
        $kernel = new TestKernel();
        $kernel->boot();

        $container = $kernel->getContainer();

        $this->assertSame('hagreed', $container->getParameter('alteis_hagreed.element'));
        $this->assertNull($container->getParameter('alteis_hagreed.template'));
        $this->assertNull($container->getParameter('alteis_hagreed.token'));
        $this->assertSame(5000, $container->getParameter('alteis_hagreed.timeout'));
        $this->assertFalse($container->getParameter('alteis_hagreed.turbo'));
        $this->assertSame([], $container->getParameter('alteis_hagreed.cookies'));
        $this->assertSame([], $container->getParameter('alteis_hagreed.consents_form_list'));
        $this->assertSame(['lang' => null, 'force_lang' => null], $container->getParameter('alteis_hagreed.language'));

        $testContainer = $container->get('test.service_container');
        $this->assertTrue($testContainer->has(ApiHagreedInterface::class));
        $this->assertTrue($testContainer->has(HagreedExtension::class));
        $this->assertTrue($testContainer->has(ExportConsentsCommand::class));

        $kernel->shutdown();
    }

    public function testTwigFunctionsRenderDefaultHeaderAndBodyEnd(): void
    {
        $kernel = new TestKernel([
            'token' => 'my-secret-token',
            'id' => 'custom-hagreed',
            'template' => 'fullpage',
            'timeout' => 3000,
            'language' => [
                'lang' => 'fr',
                'force_lang' => true,
            ],
            'cookies' => [
                [
                    'id' => 'ga',
                    'name' => 'Google Analytics',
                    'description' => 'Analytics cookie',
                    'link' => 'https://example.com/ga',
                    'category' => 'STATISTIQUES',
                ],
            ],
            'consents_form_list' => [
                [
                    'id' => 'contact',
                    'title' => 'Contact form',
                    'description' => 'Contact description',
                    'purposes' => [
                        [
                            'slug' => 'marketing',
                            'name' => 'Marketing',
                            'mandatory' => false,
                            'description' => 'Newsletter',
                            'inputId' => 'field-marketing',
                        ],
                    ],
                ],
            ],
        ]);
        $kernel->boot();

        /** @var Environment $twig */
        $twig = $kernel->getContainer()->get('test.service_container')->get(Environment::class);

        $header = $twig->createTemplate('{{ header_hagreed() }}')->render();
        $this->assertStringContainsString('new Hagreed.default("my-secret-token", hagreedLanguage);', $header);
        $this->assertStringContainsString('window.hagreedBundle.template = "fullpage";', $header);
        $this->assertStringContainsString('window.hagreedBundle.element = "custom-hagreed";', $header);
        $this->assertStringContainsString('window.hagreedBundle.timeout = 3000;', $header);
        $this->assertStringContainsString('hagreedLanguage.lang = "fr";', $header);
        $this->assertStringContainsString('hagreedLanguage.forceLang = true;', $header);
        $this->assertStringContainsString('Google Analytics', $header);
        $this->assertStringContainsString('field-marketing', $header);
        $this->assertStringNotContainsString('turbo:load', $header);

        $bodyEnd = $twig->createTemplate('{{ body_end_hagreed() }}')->render();
        $this->assertSame('<div id="custom-hagreed" class="hagreed"></div>', trim($bodyEnd));

        $kernel->shutdown();
    }

    public function testTwigFunctionRendersTurboHeader(): void
    {
        $kernel = new TestKernel([
            'token' => 'turbo-token',
            'turbo' => true,
        ]);
        $kernel->boot();

        /** @var Environment $twig */
        $twig = $kernel->getContainer()->get('test.service_container')->get(Environment::class);

        $header = $twig->createTemplate('{{ header_hagreed() }}')->render();
        $this->assertStringContainsString('document.addEventListener("turbo:load"', $header);
        $this->assertStringContainsString('new Hagreed.default("turbo-token", hagreedLanguage);', $header);

        $kernel->shutdown();
    }

    public function testHeaderThrowsWhenTokenIsNull(): void
    {
        $kernel = new TestKernel();
        $kernel->boot();

        /** @var Environment $twig */
        $twig = $kernel->getContainer()->get('test.service_container')->get(Environment::class);

        try {
            $twig->createTemplate('{{ header_hagreed() }}')->render();
            $this->fail('Expected RuntimeError was not thrown.');
        } catch (RuntimeError $exception) {
            $this->assertInstanceOf(\Exception::class, $exception->getPrevious());
            $this->assertSame('token is null', $exception->getPrevious()->getMessage());
        } finally {
            $kernel->shutdown();
        }
    }
}
