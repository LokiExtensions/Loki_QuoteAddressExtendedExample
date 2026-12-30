<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\ViewModel;

use Loki\QuoteAddressExtended\Repository\CustomerAddressExtendedRepository;
use Loki\QuoteAddressExtended\Util\CustomerAddressOwnership;
use Loki\QuoteAddressExtendedExample\Plugin\CustomerAddressValue;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Block\Address\Book;
use Magento\Customer\Block\Address\Grid;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class CustomerAddressField implements ArgumentInterface
{
    /**
     * Construct the customer-owned address field reader.
     *
     * @param CustomerAddressExtendedRepository $repository
     * @param CustomerAddressOwnership $ownership
     * @param Session $session
     * @param RequestInterface $request
     * @param Manager $moduleManager
     */
    public function __construct(
        private readonly CustomerAddressExtendedRepository $repository,
        private readonly CustomerAddressOwnership $ownership,
        private readonly Session $session,
        private readonly RequestInterface $request,
        private readonly Manager $moduleManager
    ) {
    }

    /**
     * Check whether the logged-in customer can use the parent storage.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->moduleManager->isEnabled('Loki_QuoteAddressExtended')
            && (int)$this->session->getCustomerId() > 0;
    }

    /**
     * Read a string value only from an address owned by this customer.
     *
     * @param int $addressId
     * @return string
     */
    public function getValue(int $addressId): string
    {
        if (!$this->isEnabled()
            || !$this->ownership->isOwnedBy($addressId, (int)$this->session->getCustomerId())
        ) {
            return '';
        }

        try {
            $value = $this->repository->getByCustomerAddressId($addressId)
                ->getData(CustomerAddressValue::FIELD);
            return is_string($value) ? $value : '';
        } catch (NoSuchEntityException) {
            return '';
        }
    }

    /**
     * Read failed form input once, or load the saved address value.
     *
     * @return string
     */
    public function getFormValue(): string
    {
        if (!$this->isEnabled()) {
            return '';
        }

        $requestedId = $this->request->getParam('id');
        $addressId = is_int($requestedId) || is_string($requestedId) ? (int)$requestedId : 0;
        $formData = $this->session->getData(CustomerAddressValue::FORM_DATA);
        $this->session->unsetData(CustomerAddressValue::FORM_DATA);
        if (is_array($formData) && ($formData['address_id'] ?? null) === $addressId) {
            return is_string($formData['value'] ?? null) ? $formData['value'] : '';
        }

        return $this->getValue($addressId);
    }

    /**
     * Batch values for the native page and deduplicated default addresses.
     *
     * @param Grid $grid
     * @param Book $book
     * @return array<int, array{address: AddressInterface, value: string}>
     */
    public function getOverviewRows(Grid $grid, Book $book): array
    {
        $customerId = (int)$this->session->getCustomerId();
        if (!$this->isEnabled() || (int)$grid->getCustomer()->getId() !== $customerId) {
            return [];
        }

        $addresses = [];
        foreach (array_unique([(int)$book->getDefaultBilling(), (int)$book->getDefaultShipping()]) as $id) {
            if ($id > 0) {
                $address = $book->getAddressById($id);
                if ($address !== null) {
                    $addresses[] = $address;
                }
            }
        }

        $rows = [];
        foreach (array_merge($addresses, $grid->getAdditionalAddresses()) as $address) {
            $id = (int)$address->getId();
            if ($id > 0 && (int)$address->getCustomerId() === $customerId) {
                $rows[$id] = ['address' => $address, 'value' => ''];
            }
        }
        if ($rows === []) {
            return [];
        }

        $collection = $this->repository->getCollection();
        $collection->addFieldToFilter('customer_address_id', ['in' => array_keys($rows)]);
        $collection->addFieldToSelect(['customer_address_id', CustomerAddressValue::FIELD]);
        foreach ($collection->getItems() as $item) {
            /** @var DataObject $item */
            $addressId = $item->getData('customer_address_id');
            $id = is_int($addressId) || is_string($addressId) ? (int)$addressId : 0;
            $value = $item->getData(CustomerAddressValue::FIELD);
            if (isset($rows[$id]) && is_string($value)) {
                $rows[$id]['value'] = $value;
            }
        }

        return $rows;
    }
}
