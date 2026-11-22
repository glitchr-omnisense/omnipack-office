<?php

namespace Base\Office\Tests\Kernel;

use Base\Office\Controller\Client\VisioController;
use Base\Office\Visio\Gateways;
use Omnimeet\Registry;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/office 3.0 presumes no provider: omnimeet/direct (the video call from browser to browser) is suggested
 * like omnimeet/jitsi, the family core omnisense/omnimeet stays required; the persistence bridge is the site's
 * (omnibridge/doctrine or omnibridge/eloquent). Without them the bundle boots, the registry of gateways is empty
 * and a video room says the call is unavailable.
 */
final class WithoutSuggestedPackagesTest extends TestCase
{
    private const SUGGESTED = [
        'omnimeet/direct' => 'Omnimeet\\Direct\\',
        'omnimeet/jitsi' => 'Omnimeet\\Jitsi\\',
    ];

    private static function composer(): array
    {
        return json_decode((string) file_get_contents(\dirname(__DIR__, 2).'/composer.json'), true, flags: \JSON_THROW_ON_ERROR);
    }

    public function testTheGatewaysAndThePersistenceAreSuggestedNotRequired(): void
    {
        $composer = self::composer();
        foreach (['omnimeet/direct', 'omnimeet/jitsi', 'omnibridge/doctrine'] as $package) {
            self::assertArrayNotHasKey($package, $composer['require'], $package.' is not required');
            self::assertArrayHasKey($package, $composer['suggest'], $package.' is suggested');
        }
        self::assertArrayHasKey('omnimeet/direct', $composer['require-dev'], 'there for the bundle\'s own suite');
        self::assertArrayHasKey('omnibridge/doctrine', $composer['require-dev'], 'there for the bundle\'s own suite');
        self::assertArrayHasKey('omnisense/omnimeet', $composer['require'], 'the family core stays');
    }

    public function testTheSourceNamesNoPersistence(): void
    {
        $named = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(\dirname(__DIR__, 2).'/src', \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ('php' === $file->getExtension() && preg_match_all('/^use (Doctrine\\\\(?:ORM|DBAL|Persistence|Bundle)\\\\|Omnibridge\\\\Doctrine\\\\)\S+;/m', (string) file_get_contents($file->getPathname()), $m)) {
                $named[] = $file->getFilename().': '.implode(', ', $m[0]);
            }
        }
        self::assertSame([], $named);
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheBundleBootsWithItsCoreOnly(): void
    {
        if (!class_exists('App\\Kernel')) {
            self::markTestSkipped('Needs a host application (its kernel).');
        }
        if ([] !== $dependents = self::dependents(array_keys(self::SUGGESTED))) {
            self::markTestSkipped('The host\'s other packages require what is hidden here: '.implode(', ', $dependents).'.');
        }
        WithoutSuggestedPackagesKernel::hide(array_values(self::SUGGESTED));
        $kernel = new WithoutSuggestedPackagesKernel('test', true);
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->boot();
        } finally {
            ob_end_clean();
        }
        try {
            $container = $kernel->getContainer();
            if (!$container->hasParameter('office.visio.gateway')) {
                self::markTestSkipped('The host application does not load omnipack/office.');
            }
            self::assertFalse(class_exists('Omnimeet\\Direct\\DirectGatewayFactory'), 'hidden');
            $services = $container->get('test.service_container');
            self::assertFalse($services->has('Omnimeet\\Direct\\SignalStoreInterface'), 'the store is omnimeet/direct\'s');
            self::assertFalse($services->has('Omnimeet\\Direct\\Signaling'));

            $gateways = $services->get(Gateways::class);
            foreach ($services->get(Registry::class)->names() as $name) {
                self::assertNull($gateways->factory($name), $name.': named by the application, its package not installed');
            }
            self::assertNull($gateways->factory(), 'the default gateway ("direct") is not there');
            self::assertFalse($gateways->isDirect());
            self::assertNull($gateways->turn());
            $rooms = new \ReflectionMethod(\Base\Office\Visio\Rooms::class, 'openOnGateway');
            self::assertFalse($rooms->invoke($services->get(\Base\Office\Visio\Rooms::class), new \Base\Office\Entity\Visio\Room('test:1', null, null, new \DateTimeImmutable('+1 hour'), new \DateTimeImmutable('+2 hours'))), 'no direct gateway installed: the room is not opened on it');
            self::assertInstanceOf(VisioController::class, $services->get(VisioController::class), 'the room\'s page is there, it says the call is unavailable');
        } finally {
            $kernel->shutdown();
            (new \Symfony\Component\Filesystem\Filesystem())->remove($kernel->getCacheDir());
        }
    }

    /** @return list<string> the host's installed packages, other than this one, that require one of these */
    private static function dependents(array $packages): array
    {
        $installed = \dirname((string) (new \ReflectionClass(\Composer\Autoload\ClassLoader::class))->getFileName()).'/installed.json';
        $data = is_file($installed) ? json_decode((string) file_get_contents($installed), true) : [];
        $found = [];
        foreach ($data['packages'] ?? $data as $package) {
            if (\is_array($package) && 'omnipack/office' !== ($package['name'] ?? '') && array_intersect($packages, array_keys($package['require'] ?? []))) {
                $found[] = $package['name'];
            }
        }

        return $found;
    }
}
