<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Integration;

use Loki\QuoteAddressExtended\Repository\QuoteAddressExtendedRepository;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetGuestEmail;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Customer\Model\Address\Config as AddressConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address;
use Magento\Sales\Model\Order\Address\Renderer;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    AppArea('frontend'),
    DbIsolation(true),
    DataFixture(Product::class, as: 'product'),
    DataFixture(GuestCart::class, as: 'cart'),
    DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
    DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$']),
]
class AddressFormatTest extends TestCase
{
    private const HTML_FORMAT = '{{var firstname}} {{var lastname}}'
        . '{{depend example_address_field}}<br />Example address field: {{var example_address_field}}{{/depend}}';
    private const PDF_FORMAT = '{{var firstname}} {{var lastname}}'
        . '{{depend example_address_field}}|Example address field: {{var example_address_field}}{{/depend}}|';

    #[Config('customer/address_templates/html', self::HTML_FORMAT, 'store', 'default')]
    public function testOptInHtmlOrderAndPrintFormatUsesLinkedExampleColumn(): void
    {
        $this->assertConfiguredFormat('html', self::HTML_FORMAT);
        $order = $this->placeOrderWithExample('Side <gate> & bell');
        $shipping = $order->getShippingAddress();
        self::assertNotNull($shipping);
        /** @var QuoteAddressExtendedRepository $repository */
        $repository = Bootstrap::getObjectManager()->create(QuoteAddressExtendedRepository::class);
        $row = $repository->getByOrderAddress($shipping);
        self::assertSame('Side <gate> & bell', $row->getData('example_address_field'));
        self::assertSame($this->getEntityId($shipping), $row->getOrderAddressId());

        $html = (string)$this->createRenderer()->format($shipping, 'html');
        self::assertStringContainsString('Example address field: Side &lt;gate&gt; &amp; bell', $html);
        self::assertStringNotContainsString('Side <gate>', $html);
        $billing = $order->getBillingAddress();
        self::assertInstanceOf(Address::class, $billing);
        self::assertStringNotContainsString(
            'Example address field:',
            (string)$this->createRenderer()->format($billing, 'html')
        );
    }

    #[Config('customer/address_templates/pdf', self::PDF_FORMAT, 'store', 'default')]
    public function testOptInPdfAddressFormatUsesLinkedExampleColumn(): void
    {
        $this->assertConfiguredFormat('pdf', self::PDF_FORMAT);
        $order = $this->placeOrderWithExample('Side entrance');
        $shipping = $order->getShippingAddress();
        self::assertNotNull($shipping);
        $pdfAddress = (string)$this->createRenderer()->format($shipping, 'pdf');

        self::assertStringContainsString('|Example address field: Side entrance|', $pdfAddress);
        self::assertStringNotContainsString('{{', $pdfAddress);
    }

    #[
        Config('customer/address_templates/html', self::HTML_FORMAT, 'store', 'default'),
        Config('customer/address_templates/pdf', self::PDF_FORMAT, 'store', 'default'),
    ]
    public function testOptInFormatsOmitLabelWhenExampleIsEmpty(): void
    {
        $this->assertConfiguredFormat('html', self::HTML_FORMAT);
        $this->assertConfiguredFormat('pdf', self::PDF_FORMAT);
        $order = $this->placeOrderWithExample('');
        $shipping = $order->getShippingAddress();
        self::assertNotNull($shipping);

        foreach (['html', 'pdf'] as $type) {
            $formatted = (string)$this->createRenderer()->format($shipping, $type);
            self::assertStringContainsString((string)$shipping->getFirstname(), $formatted);
            self::assertStringNotContainsString('Example address field:', $formatted);
            self::assertStringNotContainsString('{{', $formatted);
        }
    }

    #[
        Config('customer/address_templates/html', 'Merchant format: {{var firstname}}', 'store', 'default'),
        Config('customer/address_templates/pdf', 'Merchant PDF: {{var firstname}}|', 'store', 'default'),
    ]
    public function testMerchantFormatsWithoutOptInRemainUnchanged(): void
    {
        $this->assertConfiguredFormat('html', 'Merchant format: {{var firstname}}');
        $this->assertConfiguredFormat('pdf', 'Merchant PDF: {{var firstname}}|');
        $order = $this->placeOrderWithExample('Not automatically appended');
        $shipping = $order->getShippingAddress();
        self::assertNotNull($shipping);

        self::assertSame(
            'Merchant format: ' . $shipping->getFirstname(),
            (string)$this->createRenderer()->format($shipping, 'html')
        );
        self::assertSame(
            'Merchant PDF: ' . $shipping->getFirstname() . '|',
            (string)$this->createRenderer()->format($shipping, 'pdf')
        );
    }

    private function placeOrderWithExample(string $value): Order
    {
        $objectManager = Bootstrap::getObjectManager();
        $cart = DataFixtureStorageManager::getStorage()->get('cart');
        self::assertInstanceOf(Quote::class, $cart);
        $cartId = $this->getEntityId($cart);
        /** @var CartRepositoryInterface $cartRepository */
        $cartRepository = $objectManager->create(CartRepositoryInterface::class);
        $quote = $cartRepository->get($cartId);
        self::assertInstanceOf(Quote::class, $quote);
        /** @var QuoteAddressExtendedRepository $repository */
        $repository = $objectManager->create(QuoteAddressExtendedRepository::class);
        $row = $repository->getOrCreateByQuoteAddressId($this->getEntityId($quote->getShippingAddress()));
        $row->setAddressType('shipping');
        $row->setData('example_address_field', $value);
        $repository->save($row);
        /** @var CartManagementInterface $cartManagement */
        $cartManagement = $objectManager->get(CartManagementInterface::class);
        $orderId = (int)$cartManagement->placeOrder($cartId);
        /** @var OrderRepositoryInterface $orderRepository */
        $orderRepository = $objectManager->create(OrderRepositoryInterface::class);
        $order = $orderRepository->get($orderId);
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }

    private function createRenderer(): Renderer
    {
        $objectManager = Bootstrap::getObjectManager();

        $renderer = $objectManager->create(Renderer::class, [
            'addressConfig' => $objectManager->create(AddressConfig::class),
        ]);
        self::assertInstanceOf(Renderer::class, $renderer);

        return $renderer;
    }

    private function getEntityId(AbstractModel $model): int
    {
        $id = $model->getId();
        self::assertTrue(is_numeric($id));
        self::assertGreaterThan(0, (int)$id);

        return (int)$id;
    }

    private function assertConfiguredFormat(string $type, string $expected): void
    {
        /** @var ScopeConfigInterface $config */
        $config = Bootstrap::getObjectManager()->get(ScopeConfigInterface::class);
        self::assertSame(
            $expected,
            $config->getValue('customer/address_templates/' . $type, ScopeInterface::SCOPE_STORE, 'default')
        );
    }
}
