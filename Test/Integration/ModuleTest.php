<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Integration;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Module\Manager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    public function testExampleAndRequiredModulesAreRegisteredAndEnabled(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        /** @var ComponentRegistrar $registrar */
        $registrar = $objectManager->get(ComponentRegistrar::class);
        /** @var Manager $manager */
        $manager = $objectManager->get(Manager::class);

        foreach ([
            'Loki_QuoteAddressExtendedExample',
            'LokiCheckout_Core',
            'Loki_FieldComponents',
            'Loki_QuoteAddressExtended',
            'Magento_Email',
            'Magento_Sales',
            'Magento_Store',
        ] as $moduleName) {
            self::assertNotNull($registrar->getPath(ComponentRegistrar::MODULE, $moduleName), $moduleName);
            self::assertTrue($manager->isEnabled($moduleName), $moduleName);
        }
    }
}
