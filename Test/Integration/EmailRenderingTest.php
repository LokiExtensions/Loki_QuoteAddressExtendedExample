<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Integration;

use Magento\Email\Model\Template;
use Magento\Framework\DataObject;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\ShipmentFactory;
use Magento\Sales\Model\ResourceModel\Order\Creditmemo as CreditmemoResource;
use Magento\Sales\Model\ResourceModel\Order\Invoice as InvoiceResource;
use Magento\Sales\Model\ResourceModel\Order\Shipment as ShipmentResource;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    AppArea('frontend'),
    DbIsolation(true),
    DataFixture('Magento/Sales/_files/order.php'),
]
class EmailRenderingTest extends TestCase
{
    public function testEmptyValuesOmitBothExampleRows(): void
    {
        foreach ($this->renderTemplates('', '') as $id => $html) {
            self::assertStringNotContainsString('Example address field', $html, $id);
        }
    }

    public function testBothAddressesRenderTheirOwnValues(): void
    {
        foreach ($this->renderTemplates('Delivery entrance', 'Accounts office') as $id => $html) {
            self::assertStringContainsString('Delivery entrance', $html, $id);
            self::assertStringContainsString('Accounts office', $html, $id);
            self::assertSame(2, substr_count($html, 'Example address field'), $id);
        }
    }

    public function testShippingOnlyOmitsTheBillingRow(): void
    {
        foreach ($this->renderTemplates('Delivery entrance', '') as $id => $html) {
            self::assertStringContainsString('Delivery entrance', $html, $id);
            self::assertSame(1, substr_count($html, 'Example address field'), $id);
        }
    }

    public function testBillingOnlyOmitsTheShippingRow(): void
    {
        foreach ($this->renderTemplates('', 'Accounts office') as $id => $html) {
            self::assertStringContainsString('Accounts office', $html, $id);
            self::assertSame(1, substr_count($html, 'Example address field'), $id);
        }
    }

    public function testAddressValuesAreEscapedAsText(): void
    {
        foreach ($this->renderTemplates('<b>Shipping & desk</b>', '<i>Billing & desk</i>') as $id => $html) {
            self::assertStringContainsString('&lt;b&gt;Shipping &amp; desk&lt;/b&gt;', $html, $id);
            self::assertStringContainsString('&lt;i&gt;Billing &amp; desk&lt;/i&gt;', $html, $id);
            self::assertStringNotContainsString('<b>Shipping', $html, $id);
            self::assertStringNotContainsString('<i>Billing', $html, $id);
        }
    }

    /**
     * @return array<string, string>
     */
    private function renderTemplates(string $shipping, string $billing): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $order = $objectManager->create(Order::class);
        self::assertInstanceOf(Order::class, $order);
        $order->loadByIncrementId('100000001');
        self::assertNotEmpty($order->getId());
        $storeManager = $objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);
        $store = $storeManager->getStore($order->getStoreId());
        $invoiceService = $objectManager->get(InvoiceService::class);
        self::assertInstanceOf(InvoiceService::class, $invoiceService);
        $invoice = $invoiceService->prepareInvoice($order);
        $invoice->register();
        $invoiceResource = $objectManager->get(InvoiceResource::class);
        self::assertInstanceOf(InvoiceResource::class, $invoiceResource);
        $invoiceResource->save($invoice);
        $shipmentFactory = $objectManager->get(ShipmentFactory::class);
        self::assertInstanceOf(ShipmentFactory::class, $shipmentFactory);
        $shipmentQuantities = [];
        foreach ($order->getAllItems() as $orderItem) {
            $orderItemId = $orderItem->getId();
            self::assertTrue(is_int($orderItemId) || is_string($orderItemId));
            $shipmentQuantities[$orderItemId] = $orderItem->getQtyToShip();
        }
        $shipment = $shipmentFactory->create($order, $shipmentQuantities);
        self::assertInstanceOf(Shipment::class, $shipment);
        self::assertNotEmpty($shipment->getAllItems());
        $shipmentResource = $objectManager->get(ShipmentResource::class);
        self::assertInstanceOf(ShipmentResource::class, $shipmentResource);
        $shipmentResource->save($shipment);
        $creditmemoFactory = $objectManager->get(CreditmemoFactory::class);
        self::assertInstanceOf(CreditmemoFactory::class, $creditmemoFactory);
        $creditmemo = $creditmemoFactory->createByOrder($order);
        $creditmemoResource = $objectManager->get(CreditmemoResource::class);
        self::assertInstanceOf(CreditmemoResource::class, $creditmemoResource);
        $creditmemoResource->save($creditmemo);
        $variables = [
            'order' => $order,
            'order_id' => $order->getId(),
            'invoice' => $invoice,
            'invoice_id' => $invoice->getId(),
            'shipment' => $shipment,
            'shipment_id' => $shipment->getId(),
            'creditmemo' => $creditmemo,
            'creditmemo_id' => $creditmemo->getId(),
            'store' => $store,
            'order_data' => [
                'customer_name' => 'Email Test Customer',
                'is_not_virtual' => true,
                'email_customer_note' => '',
            ],
            'formattedBillingAddress' => 'Billing address',
            'formattedShippingAddress' => 'Shipping address',
            'payment_html' => 'Check / Money order',
            'created_at_formatted' => 'December 29, 2026',
            'loki_shipping_address_extended' => new DataObject(['example_address_field' => $shipping]),
            'loki_billing_address_extended' => new DataObject(['example_address_field' => $billing]),
        ];
        $rendered = [];
        foreach (EmailRegistrationTest::templateIds() as $coreId => $file) {
            $id = 'loki_quote_address_extended_example_' . $coreId;
            $order->setCustomerIsGuest((int)str_contains($file, '_guest'));
            $template = $objectManager->create(Template::class);
            self::assertInstanceOf(Template::class, $template);
            $template->setDesignConfig(['area' => 'frontend', 'store' => $store->getId()]);
            $template->loadDefault($id);
            $html = $template->getProcessedTemplate($variables);
            self::assertStringContainsString('Billing address', $html, $id);
            self::assertStringNotContainsString('Error filtering template', $html, $id);
            self::assertStringNotContainsString('{{', $html, $id);
            $rendered[$id] = $html;
        }

        return $rendered;
    }
}
