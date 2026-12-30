<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\QuoteAddressExtendedExample\Plugin\CustomerAddressValue;
use Magento\Framework\Exception\InputException;
use PHPUnit\Framework\TestCase;

class CustomerAddressValueTest extends TestCase
{
    use TestTrait;

    public function testUnicodeCharacterLimit(): void
    {
        $this->forAll(Generators::choose(0, 512))->then(function (int $length): void {
            $value = str_repeat('é', $length);
            $validator = new CustomerAddressValue();
            if ($length <= 255) {
                self::assertSame($value, $validator->validate($value));
                return;
            }

            try {
                $validator->validate($value);
                self::fail('Oversized text was accepted.');
            } catch (InputException) {
                $this->addToAssertionCount(1);
            }
        });
    }
}
