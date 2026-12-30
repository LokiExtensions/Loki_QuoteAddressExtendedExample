<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Plugin;

use Magento\Framework\Exception\InputException;

class CustomerAddressValue
{
    public const FIELD = 'example_address_field';
    public const FORM_DATA = 'loki_example_customer_address_form_data';

    /**
     * Validate the untrusted customer address form value.
     *
     * @param mixed $value
     * @return string
     * @throws InputException
     */
    public function validate(mixed $value): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > 255) {
            throw new InputException(__('Example address field must be text of at most 255 characters.'));
        }

        return $value;
    }
}
