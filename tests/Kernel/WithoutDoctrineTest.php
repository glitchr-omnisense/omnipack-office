<?php

namespace Base\Office\Tests\Kernel;

use Base\Database\Repository\Repositories;
use Base\Office\Entity\ContactRequest;
use Base\Office\OfficeBundle;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/office 3.1 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), the bundle on the core alone and omnibridge/eloquent on SQLite
 * (Base\Testing\PackageKernel). Its entities are discovered, omnibridge:schema:create makes their tables, a contact
 * request is written and read back through its repository.
 */
final class WithoutDoctrineTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheOfficeRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        // Doctrine, and the suggested video gateways.
        WithoutPackages::install([...WithoutPackages::DOCTRINE, 'Omnimeet\\Direct\\', 'Omnimeet\\Jitsi\\']);
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $kernel = new PackageKernel([\League\FlysystemBundle\FlysystemBundle::class, \Base\Admin\AdminBundle::class, \Omnimeet\Bridge\Symfony\OmnimeetBundle::class, OfficeBundle::class], ['framework' => ['http_client' => true, 'lock' => true], 'office' => ['recipient' => 'contact@example.org', 'sender' => 'noreply@example.org'], 'flysystem' => ['storages' => ['local.cache' => ['adapter' => 'local', 'options' => ['directory' => sys_get_temp_dir().'/flysystem-cache']]]]], name: 'office-without-doctrine');
        $kernel->clean();
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));

        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach (['office', 'office_contact_request'] as $table) {
            self::assertContains($table, $tables, $table.' made by omnibridge:schema:create');
        }

        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $request = new ContactRequest('A patient', 'patient@example.org', 'A question.');
        $unitOfWork->persist($request);
        $unitOfWork->flush();
        $unitOfWork->clear();
        $read = $container->get(Repositories::class)->of(ContactRequest::class)->findOneBy(['email' => 'patient@example.org']);
        self::assertInstanceOf(ContactRequest::class, $read);

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
