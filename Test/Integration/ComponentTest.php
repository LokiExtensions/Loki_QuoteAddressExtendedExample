<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Integration;

use Loki\Components\Component\Component;
use Loki\Components\Component\ComponentFactory;
use Loki\Components\Config\XmlConfig;
use Loki\QuoteAddressExtended\Component\QuoteAddressExtendedField\QuoteAddressExtendedFieldRepository;
use Loki\QuoteAddressExtended\Component\QuoteAddressExtendedField\QuoteAddressExtendedFieldViewModel;
use Loki\QuoteAddressExtended\Repository\QuoteAddressExtendedRepository;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Catalog\Test\Fixture\Virtual;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend'), DbIsolation(true)]
class ComponentTest extends TestCase
{
    private const NAME = 'loki-checkout.customer.example_address_field';

    protected function tearDown(): void
    {
        /** @var CheckoutState $state */
        $state = Bootstrap::getObjectManager()->get(CheckoutState::class);
        $state->reset();
        $state->setQuoteId(0);
        parent::tearDown();
    }

    #[
        DataFixture(Product::class, as: 'product'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
    ]
    public function testPhysicalCartComponentPersistsExampleOnShippingAddress(): void
    {
        $quote = $this->loadQuote();
        self::assertFalse((bool)$quote->isVirtual());
        $component = $this->createComponent($quote);
        self::assertSame('shipping', $this->getViewModel($component)->getStep());
        $repository = $this->getRepository($component);
        self::assertSame('', $repository->getValue());
        $repository->saveValue('Side entrance');

        $reloadedComponent = $this->createComponent($this->loadQuote());
        self::assertSame('Side entrance', $this->getRepository($reloadedComponent)->getValue());
        /** @var QuoteAddressExtendedRepository $rows */
        $rows = Bootstrap::getObjectManager()->create(QuoteAddressExtendedRepository::class);
        $row = $rows->getByQuoteAddressId($this->getEntityId($quote->getShippingAddress()));
        self::assertSame('Side entrance', $row->getData('example_address_field'));
        self::assertSame('shipping', $row->getAddressType());

        $this->expectException(NoSuchEntityException::class);
        $rows->getByQuoteAddressId($this->getEntityId($quote->getBillingAddress()));
    }

    #[
        DataFixture(Virtual::class, as: 'product'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
    ]
    public function testVirtualCartComponentPersistsExampleOnBillingAddress(): void
    {
        $quote = $this->loadQuote();
        self::assertTrue((bool)$quote->isVirtual());
        $component = $this->createComponent($quote);
        self::assertSame('billing', $this->getViewModel($component)->getStep());
        $this->getRepository($component)->saveValue('Accounts department');

        self::assertSame(
            'Accounts department',
            $this->getRepository($this->createComponent($this->loadQuote()))->getValue()
        );
        /** @var QuoteAddressExtendedRepository $rows */
        $rows = Bootstrap::getObjectManager()->create(QuoteAddressExtendedRepository::class);
        $row = $rows->getByQuoteAddressId($this->getEntityId($quote->getBillingAddress()));
        self::assertSame('Accounts department', $row->getData('example_address_field'));
        self::assertSame('billing', $row->getAddressType());
    }

    #[
        DataFixture(Product::class, as: 'product'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
    ]
    public function testOptionalExampleCanBeSavedEmptyAndCleared(): void
    {
        $component = $this->createComponent($this->loadQuote());
        $block = $component->getBlock();
        self::assertInstanceOf(AbstractBlock::class, $block);
        self::assertFalse((bool)$block->getData('required'));
        self::assertFalse($this->getViewModel($component)->isRequired());
        self::assertNotContains('required', $component->getValidators());
        $repository = $this->getRepository($component);
        $repository->saveValue('');
        self::assertSame('', $this->getRepository($this->createComponent($this->loadQuote()))->getValue());
        $repository->saveValue('Remove this instruction');
        self::assertSame(
            'Remove this instruction',
            $this->getRepository($this->createComponent($this->loadQuote()))->getValue()
        );
        $repository->saveValue('');

        self::assertSame('', $this->getRepository($this->createComponent($this->loadQuote()))->getValue());
        /** @var QuoteAddressExtendedRepository $rows */
        $rows = Bootstrap::getObjectManager()->create(QuoteAddressExtendedRepository::class);
        $row = $rows->getByQuoteAddressId($this->getEntityId($this->loadQuote()->getShippingAddress()));
        self::assertNull($row->getData('example_address_field'));
    }

    private function createComponent(Quote $quote): Component
    {
        $objectManager = Bootstrap::getObjectManager();
        /** @var CheckoutState $state */
        $state = $objectManager->get(CheckoutState::class);
        $state->setQuoteId($this->getEntityId($quote));
        $state->setQuote($quote);
        /** @var LayoutInterface $layout */
        $layout = $objectManager->create(LayoutInterface::class);
        $layout->getUpdate()->load(['loki_checkout_block_customer']);
        $layout->generateXml();
        $layout->generateElements();
        $block = $layout->getBlock(self::NAME);
        self::assertInstanceOf(AbstractBlock::class, $block);
        self::assertSame('auto', $block->getData('address_type'));

        /** @var XmlConfig $config */
        $config = $objectManager->get(XmlConfig::class);
        $definitions = $config->getComponentDefinitions();
        self::assertArrayHasKey(self::NAME, $definitions);
        /** @var ComponentFactory $factory */
        $factory = $objectManager->get(ComponentFactory::class);
        $component = $factory->createFromDefinition($definitions[self::NAME]);
        $component->setBlock($block);
        self::assertInstanceOf(QuoteAddressExtendedFieldRepository::class, $component->getRepository());
        self::assertInstanceOf(QuoteAddressExtendedFieldViewModel::class, $component->getViewModel());
        self::assertSame('example_address_field', $this->getRepository($component)->getFieldName());
        self::assertContains('loki-checkout.sidebar.preview.quote_details', $component->getTargets());

        return $component;
    }

    private function loadQuote(): Quote
    {
        $cart = DataFixtureStorageManager::getStorage()->get('cart');
        self::assertInstanceOf(Quote::class, $cart);
        /** @var CartRepositoryInterface $repository */
        $repository = Bootstrap::getObjectManager()->create(CartRepositoryInterface::class);
        $quote = $repository->get($this->getEntityId($cart));
        self::assertInstanceOf(Quote::class, $quote);

        return $quote;
    }

    private function getRepository(Component $component): QuoteAddressExtendedFieldRepository
    {
        $repository = $component->getRepository();
        self::assertInstanceOf(QuoteAddressExtendedFieldRepository::class, $repository);

        return $repository;
    }

    private function getViewModel(Component $component): QuoteAddressExtendedFieldViewModel
    {
        $viewModel = $component->getViewModel();
        self::assertInstanceOf(QuoteAddressExtendedFieldViewModel::class, $viewModel);

        return $viewModel;
    }

    private function getEntityId(AbstractModel $model): int
    {
        $id = $model->getId();
        self::assertTrue(is_numeric($id));
        self::assertGreaterThan(0, (int)$id);

        return (int)$id;
    }
}
