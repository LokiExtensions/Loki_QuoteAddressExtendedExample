<?php

declare(strict_types=1);

namespace Loki\QuoteAddressExtendedExample\Test\Unit;

use Loki\QuoteAddressExtendedExample\Plugin\CustomerAddressValue;
use Magento\Framework\Exception\InputException;
use PHPUnit\Framework\TestCase;

class CustomerAddressValueTest extends TestCase
{
    public function testAcceptsEmptyAndUnicodeTextWithoutChangingIt(): void
    {
        $validator = new CustomerAddressValue();
        foreach (['', '  text  ', '<script>alert(1)</script>', str_repeat('é', 255)] as $value) {
            self::assertSame($value, $validator->validate($value));
        }
    }

    public function testRejectsMoreThan255Characters(): void
    {
        $this->expectException(InputException::class);
        (new CustomerAddressValue())->validate(str_repeat('é', 256));
    }

    public function testRejectsArrayInput(): void
    {
        $this->expectException(InputException::class);
        (new CustomerAddressValue())->validate(['unexpected']);
    }

    public function testRejectsInvalidUtf8(): void
    {
        $this->expectException(InputException::class);
        (new CustomerAddressValue())->validate("\xFF");
    }

    public function testRejectsNonStringScalarsAndObjects(): void
    {
        foreach ([null, false, 123, 1.5, new \stdClass()] as $value) {
            try {
                (new CustomerAddressValue())->validate($value);
                self::fail('Non-string input was accepted.');
            } catch (InputException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
