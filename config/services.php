<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Base\Office\Compliance\ComplianceCheckInterface;
use Base\Office\Controller\Client\VisioController;
use Base\Office\Share\AudienceResolverInterface;
use Base\Office\Visio\SignalStore;
use Omnimeet\Direct\Signaling;
use Omnimeet\Direct\SignalStoreInterface;

/*
 * Everything in src/ is a plain autowired service, the way an application's
 * own src/ is. The back office (CRUD controllers, the agenda, the widgets)
 * is loaded only when omnibase/admin is installed.
 */
return function (ContainerConfigurator $configurator, \Symfony\Component\DependencyInjection\ContainerBuilder $container) {
    $src = dirname(__DIR__).'/src';

    $container->registerForAutoconfiguration(ComplianceCheckInterface::class)->addTag('office.compliance_check');
    $container->registerForAutoconfiguration(AudienceResolverInterface::class)->addTag('office.share_audience');

    $services = $configurator->services();
    $services->defaults()
        ->autowire(true)
        ->autoconfigure(true)
        ->public(false);

    $services->load('Base\\Office\\', $src.'/')
        ->exclude([
            $src.'/DependencyInjection/',
            $src.'/Entity/',
            $src.'/Enum/',
            $src.'/Event/',
            $src.'/Exception/',
            $src.'/Model/',
            $src.'/Form/Model/',
            $src.'/Controller/Admin/',
            $src.'/Admin/',
            $src.'/Compliance/ComplianceResult.php',
            $src.'/OfficeBundle.php',
            $src.'/Visio/SignalStore.php',
        ]);

    $services->load('Base\\Office\\Controller\\Client\\', $src.'/Controller/Client/')
        ->tag('controller.service_arguments');

    // The video room on omnisense/omnimeet: the handshake of omnimeet/direct (suggested) kept in the Signal rows (its
    // factory, built by Omnimeet\Bridge\Symfony\OmnimeetBundle or by VisioGatewayPass, asks for this store), and its
    // rules on them. Without that package no direct gateway, and the room's handshake endpoints refuse.
    if (interface_exists(SignalStoreInterface::class)) {
        $services->set(SignalStore::class);
        $services->alias(SignalStoreInterface::class, SignalStore::class);
        $services->set(Signaling::class)->args([service(SignalStore::class)]);
        $services->get(VisioController::class)->arg('$signaling', service(Signaling::class));
    } else {
        // Symfony keeps an excluded file as an abstract definition (tag container.excluded), whose class a compiler
        // pass may load: this one cannot be, its interface is omnimeet/direct's.
        $services->remove(SignalStore::class);
    }

    if (class_exists('Base\\Admin\\Controller\\AbstractCrudController')) {
        $services->load('Base\\Office\\Controller\\Admin\\', $src.'/Controller/Admin/')
            ->tag('controller.service_arguments');
        $services->load('Base\\Office\\Admin\\', $src.'/Admin/');
    }
};
