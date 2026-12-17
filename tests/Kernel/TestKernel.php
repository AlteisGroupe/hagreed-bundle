<?php

namespace Alteis\HagreedBundle\Tests\Kernel;

use Alteis\HagreedBundle\AlteisHagreedBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

class TestKernel extends Kernel
{
    private readonly string $configHash;

    /**
     * @param array<string, mixed> $hagreedConfig
     */
    public function __construct(
        private readonly array $hagreedConfig = [],
    ) {
        $this->configHash = md5(serialize($this->hagreedConfig));
        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new TwigBundle(),
            new AlteisHagreedBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $hagreedConfig = $this->hagreedConfig;

        $loader->load(static function (ContainerBuilder $container) use ($hagreedConfig): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test-secret',
                'test' => true,
                'assets' => ['enabled' => true],
            ]);

            $container->loadFromExtension('alteis_hagreed', $hagreedConfig);
        });
    }

    public function getProjectDir(): string
    {
        return sys_get_temp_dir().'/alteis_hagreed_bundle_test_'.$this->configHash;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/alteis_hagreed_bundle_test_'.$this->configHash.'/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/alteis_hagreed_bundle_test_'.$this->configHash.'/log';
    }
}
