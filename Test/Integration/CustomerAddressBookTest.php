<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Integration;

use Loki\QuoteAddressExtended\Repository\CustomerAddressExtendedRepository;
use Loki\QuoteAddressExtendedExample\Plugin\CustomerAddressValue;
use Loki\QuoteAddressExtendedExample\ViewModel\CustomerAddressField;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Block\Address\Book;
use Magento\Customer\Block\Address\Grid;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Customer\Model\Customer as CustomerModel;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\Exception\InputException;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    AppArea('frontend'),
    DbIsolation(true),
    DataFixture(Customer::class, ['addresses' => [[]]], as: 'customer'),
    DataFixture(Customer::class, ['addresses' => [[]]], as: 'other'),
]
class CustomerAddressBookTest extends TestCase
{
    /**
     * @var Session
     */
    private Session $session;

    /**
     * @var Http
     */
    private Http $request;

    /**
     * @var AddressRepositoryInterface
     */
    private AddressRepositoryInterface $addressRepository;

    /**
     * @var CustomerAddressExtendedRepository
     */
    private CustomerAddressExtendedRepository $extendedRepository;

    /**
     * @var CustomerAddressField
     */
    private CustomerAddressField $viewModel;

    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = Bootstrap::getObjectManager();
        $session = $objectManager->get(Session::class);
        $request = $objectManager->get(Http::class);
        $addressRepository = $objectManager->get(AddressRepositoryInterface::class);
        $extendedRepository = $objectManager->get(CustomerAddressExtendedRepository::class);
        $viewModel = $objectManager->get(CustomerAddressField::class);
        self::assertInstanceOf(Session::class, $session);
        self::assertInstanceOf(Http::class, $request);
        self::assertInstanceOf(AddressRepositoryInterface::class, $addressRepository);
        self::assertInstanceOf(CustomerAddressExtendedRepository::class, $extendedRepository);
        self::assertInstanceOf(CustomerAddressField::class, $viewModel);
        $this->session = $session;
        $this->request = $request;
        $this->addressRepository = $addressRepository;
        $this->extendedRepository = $extendedRepository;
        $this->viewModel = $viewModel;
        $this->session->setCustomerId($this->getCustomer('customer')->getDataModel()->getId());
        $this->request->setRouteName('customer')
            ->setControllerName('address')->setActionName('formPost')->setMethod('POST');
    }

    protected function tearDown(): void
    {
        $this->request->setPostValue([])->setParams([]);
        $this->session->setCustomerId(null)->setAddressFormData(null);
        $this->session->unsetData(CustomerAddressValue::FORM_DATA);
        parent::tearDown();
    }

    public function testCreatesUpdatesAndClearsParentStorage(): void
    {
        $address = $this->getAddress('customer');
        foreach (['First value', str_repeat('é', 255), ''] as $value) {
            $this->save($address, $value);
            self::assertSame($value, $this->getStoredValue((int)$address->getId()));
        }
    }

    public function testNewAddressUsesItsAssignedId(): void
    {
        $address = clone $this->getAddress('customer');
        $originalId = $address->getId();
        $address->setId(0)->setIsDefaultBilling(false)->setIsDefaultShipping(false);
        $saved = $this->save($address, 'New address');
        self::assertGreaterThan(0, (int)$saved->getId());
        self::assertNotSame($originalId, $saved->getId());
        self::assertSame('New address', $this->getStoredValue((int)$saved->getId()));
    }

    public function testInvalidValueDoesNotChangeStoredAddress(): void
    {
        $address = $this->getAddress('customer');
        $this->save($address, 'Original');
        try {
            $this->save($address, str_repeat('x', 256));
            self::fail('Oversized value was accepted.');
        } catch (InputException) {
            self::assertSame('Original', $this->getStoredValue((int)$address->getId()));
        }
    }

    public function testCannotSaveAnotherCustomersAddress(): void
    {
        $this->expectException(InputException::class);
        $this->save($this->getAddress('other'), 'Forbidden');
    }

    public function testForgingCustomerIdDoesNotBypassOwnership(): void
    {
        $address = $this->getAddress('other');
        $customerId = $this->getAddress('customer')->getCustomerId();
        $address->setCustomerId((int)$customerId);
        $this->expectException(InputException::class);
        $this->save($address, 'Forbidden');
    }

    public function testGuestCannotWriteTheField(): void
    {
        $this->session->setCustomerId(null);
        $this->expectException(InputException::class);
        $this->save($this->getAddress('customer'), 'Forbidden');
    }

    public function testViewModelLoadsOnlyOwnedValuesAndShowsMissingRowsAsEmpty(): void
    {
        $address = $this->getAddress('customer');
        self::assertSame('', $this->viewModel->getValue((int)$address->getId()));
        $this->save($address, '<script>text only</script>');
        self::assertSame('<script>text only</script>', $this->viewModel->getValue((int)$address->getId()));
        $this->session->setCustomerId(null);
        self::assertSame('', $this->viewModel->getValue((int)$address->getId()));
    }

    public function testOmittedFieldPreservesExistingValue(): void
    {
        $address = $this->getAddress('customer');
        $this->save($address, 'Keep');
        $this->request->setPostValue([]);
        $this->addressRepository->save($address);
        self::assertSame('Keep', $this->getStoredValue((int)$address->getId()));
    }

    public function testOtherRoutesDoNotConsumePostedField(): void
    {
        $address = $this->getAddress('customer');
        $this->save($address, 'Keep');
        $this->request->setActionName('unrelated');
        $this->save($address, 'Ignored');
        self::assertSame('Keep', $this->getStoredValue((int)$address->getId()));
    }

    public function testViewModelDoesNotExposeAnotherCustomersValue(): void
    {
        $address = $this->getAddress('other');
        $row = $this->extendedRepository->getOrCreateByCustomerAddressId((int)$address->getId());
        $row->setData(CustomerAddressValue::FIELD, 'Private');
        $this->extendedRepository->save($row);
        self::assertSame('', $this->viewModel->getValue((int)$address->getId()));
    }

    public function testFailedInputCanBeCorrectedOnTheSameForm(): void
    {
        $address = $this->getAddress('customer');
        $value = str_repeat('x', 256);
        try {
            $this->save($address, $value);
            self::fail('Oversized value was accepted.');
        } catch (InputException) {
            $this->request->setParam('id', $address->getId());
            self::assertSame($value, $this->viewModel->getFormValue());
            self::assertSame('', $this->viewModel->getFormValue());
        }
    }

    #[
        DataFixture(Customer::class, ['addresses' => [[]]], as: 'customer'),
        DataFixture(Customer::class, ['addresses' => [[]]], as: 'other'),
        DataFixture(Customer::class, ['addresses' => [
            ['default_billing' => true, 'default_shipping' => true],
            [], [], [], [], [], [], [], [], [], [], [], [],
        ]], as: 'overview'),
    ]
    public function testOverviewUsesNativePagesAndOneBulkRead(): void
    {
        $customer = $this->getCustomer('overview')->getDataModel();
        $this->session->setCustomerId($customer->getId());
        $addresses = $customer->getAddresses();
        self::assertIsArray($addresses);
        self::assertCount(13, $addresses);
        $expected = [];
        foreach (array_values($addresses) as $index => $address) {
            $id = (int)$address->getId();
            $expected[$id] = $index % 2 === 0 ? 'Value ' . $id : '';
            if ($index % 2 === 0) {
                $row = $this->extendedRepository->getOrCreateByCustomerAddressId($id);
                $row->setData(CustomerAddressValue::FIELD, $expected[$id]);
                $this->extendedRepository->save($row);
            }
        }
        $foreignId = (int)$this->getAddress('other')->getId();
        $foreign = $this->extendedRepository->getOrCreateByCustomerAddressId($foreignId);
        $foreign->setData(CustomerAddressValue::FIELD, 'Private');
        $this->extendedRepository->save($foreign);
        $currentCustomer = $this->createMock(CurrentCustomer::class);
        $currentCustomer->method('getCustomer')->willReturn($customer);
        $objectManager = Bootstrap::getObjectManager();
        $book = $objectManager->create(Book::class, ['currentCustomer' => $currentCustomer]);
        $resource = $objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(Book::class, $book);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $defaultId = (int)$customer->getDefaultBilling();
        self::assertGreaterThan(0, $defaultId);
        self::assertSame($defaultId, (int)$customer->getDefaultShipping());
        $book->getAddressById($defaultId);
        $connection = $resource->getConnection();
        self::assertInstanceOf(Mysql::class, $connection);
        $profiler = $connection->getProfiler();
        $enabled = $profiler->getEnabled();
        $seen = [];
        try {
            foreach ([1 => 10, 2 => 2] as $page => $pageSize) {
                $this->request->setParam('p', $page)->setParam('limit', 10);
                $layout = $objectManager->create(LayoutInterface::class);
                self::assertInstanceOf(LayoutInterface::class, $layout);
                $grid = $layout->createBlock(Grid::class, 'address_grid', ['data' => ['customer' => $customer]]);
                self::assertInstanceOf(Grid::class, $grid);
                $pageAddresses = $grid->getAdditionalAddresses();
                self::assertCount($pageSize, $pageAddresses);
                $pageIds = array_map(static fn (AddressInterface $address): int => (int)$address->getId(), $pageAddresses);
                self::assertSame([], array_intersect($seen, $pageIds));
                $seen = array_merge($seen, $pageIds);
                $profiler->setEnabled(true);
                $before = count($profiler->getQueryProfiles() ?: []);
                $rows = $this->viewModel->getOverviewRows($grid, $book);
                $queries = array_slice($profiler->getQueryProfiles() ?: [], $before);
                $profiler->setEnabled($enabled);
                $selects = array_filter(
                    $queries,
                    static fn ($query): bool => str_starts_with(ltrim($query->getQuery(), " \f\n\r\t\v\x00"), 'SELECT')
                );
                self::assertCount(1, $selects, 'Overview must batch values without per-address ownership reads.');
                self::assertStringContainsString(
                    $resource->getTableName('loki_customer_address_extended'),
                    reset($selects)->getQuery()
                );
                self::assertSame(array_merge([$defaultId], $pageIds), array_keys($rows));
                self::assertArrayNotHasKey($foreignId, $rows);
                foreach ($rows as $id => $row) {
                    self::assertSame($expected[$id], $row['value']);
                    self::assertSame((int)$customer->getId(), (int)$row['address']->getCustomerId());
                }
            }
            self::assertCount(12, $seen);
            $this->session->setCustomerId($this->getAddress('other')->getCustomerId());
            self::assertSame([], $this->viewModel->getOverviewRows($grid, $book));
        } finally {
            $profiler->setEnabled($enabled);
        }
    }

    private function save(AddressInterface $address, mixed $value): AddressInterface
    {
        $this->request->setPostValue([CustomerAddressValue::FIELD => $value]);
        return $this->addressRepository->save($address);
    }

    private function getAddress(string $alias): AddressInterface
    {
        $addresses = $this->getCustomer($alias)->getDataModel()->getAddresses();
        self::assertIsArray($addresses);
        self::assertCount(1, $addresses);
        $address = reset($addresses);
        self::assertInstanceOf(AddressInterface::class, $address);
        return $this->addressRepository->getById((int)$address->getId());
    }

    private function getStoredValue(int $addressId): string
    {
        $value = $this->extendedRepository->getByCustomerAddressId($addressId)
            ->getData(CustomerAddressValue::FIELD);
        self::assertTrue($value === null || is_string($value));
        return (string)$value;
    }

    private function getCustomer(string $alias): CustomerModel
    {
        $customer = DataFixtureStorageManager::getStorage()->get($alias);
        self::assertInstanceOf(CustomerModel::class, $customer);
        return $customer;
    }
}
