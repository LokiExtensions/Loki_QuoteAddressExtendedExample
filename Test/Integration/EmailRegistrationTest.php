<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Integration;

use Magento\Email\Model\Template\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class EmailRegistrationTest extends TestCase
{
    public function testRegistrationsAreUniqueOptInTemplates(): void
    {
        $xml = simplexml_load_file(dirname(__DIR__, 2) . '/etc/email_templates.xml');
        self::assertNotFalse($xml);
        $actual = [];
        foreach ($xml->template as $template) {
            $actual[(string)$template['id']] = (string)$template['file'];
            self::assertSame('Loki_QuoteAddressExtendedExample', (string)$template['module']);
            self::assertStringContainsString('Loki', (string)$template['label']);
        }

        $expected = [];
        foreach (self::templateIds() as $id => $file) {
            $expected['loki_quote_address_extended_example_' . $id] = $file;
        }

        self::assertSame($expected, $actual);
    }

    public function testMagentoTemplateIdsStillResolveToMagentoSales(): void
    {
        $config = Bootstrap::getObjectManager()->get(Config::class);
        self::assertInstanceOf(Config::class, $config);
        foreach (self::templateIds() as $id => $file) {
            self::assertSame('Magento_Sales', $config->getTemplateModule($id), $id);
            self::assertSame(
                'Loki_QuoteAddressExtendedExample',
                $config->getTemplateModule('loki_quote_address_extended_example_' . $id)
            );
            self::assertSame($file, basename($config->getTemplateFilename($id)));
        }
    }

    /**
     * @return array<string, string>
     */
    public static function templateIds(): array
    {
        $templates = [];
        foreach (['order', 'invoice', 'shipment', 'creditmemo'] as $type) {
            $templates['sales_email_' . $type . '_template'] = $type . '_new.html';
            $templates['sales_email_' . $type . '_guest_template'] = $type . '_new_guest.html';
        }

        return $templates;
    }
}
