<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Plugin;

use Loki\QuoteAddressExtended\Repository\CustomerAddressExtendedRepository;
use Loki\QuoteAddressExtended\Util\CustomerAddressOwnership;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Module\Manager;

class SaveCustomerAddress
{
    /**
     * Construct the address-book persistence plugin.
     *
     * @param Http $request
     * @param Session $session
     * @param CustomerAddressExtendedRepository $repository
     * @param CustomerAddressOwnership $ownership
     * @param CustomerAddressValue $validator
     * @param Manager $moduleManager
     */
    public function __construct(
        private readonly Http $request,
        private readonly Session $session,
        private readonly CustomerAddressExtendedRepository $repository,
        private readonly CustomerAddressOwnership $ownership,
        private readonly CustomerAddressValue $validator,
        private readonly Manager $moduleManager
    ) {
    }

    /**
     * Persist the optional field only for the authenticated address form.
     *
     * @param AddressRepositoryInterface $subject
     * @param callable $proceed
     * @param AddressInterface $address
     * @return AddressInterface
     * @throws InputException
     * @phpstan-param callable(AddressInterface): AddressInterface $proceed
     */
    public function aroundSave(
        AddressRepositoryInterface $subject,
        callable $proceed,
        AddressInterface $address
    ): AddressInterface {
        $post = $this->request->getPostValue();
        if (!$this->moduleManager->isEnabled('Loki_QuoteAddressExtended')
            || !$this->request->isPost()
            || strtolower($this->request->getFullActionName()) !== 'customer_address_formpost'
            || !is_array($post)
            || !array_key_exists(CustomerAddressValue::FIELD, $post)
        ) {
            return $proceed($address);
        }

        $customerId = (int)$this->session->getCustomerId();
        if ($customerId < 1 || (int)$address->getCustomerId() !== $customerId
            || ($address->getId() && !$this->ownership->isOwnedBy((int)$address->getId(), $customerId))
        ) {
            throw new InputException(__('Address not found.'));
        }

        $this->session->setData(CustomerAddressValue::FORM_DATA, [
            'address_id' => (int)$address->getId(),
            'value' => $post[CustomerAddressValue::FIELD],
        ]);
        $value = $this->validator->validate($post[CustomerAddressValue::FIELD]);
        $saved = $proceed($address);
        if (!$this->ownership->isOwnedBy((int)$saved->getId(), $customerId)) {
            throw new InputException(__('Address not found.'));
        }

        $row = $this->repository->getOrCreateByCustomerAddressId((int)$saved->getId());
        $row->setData(CustomerAddressValue::FIELD, $value);
        $this->repository->save($row);
        $this->session->unsetData(CustomerAddressValue::FORM_DATA);

        return $saved;
    }
}
