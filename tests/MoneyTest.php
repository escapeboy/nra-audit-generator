<?php
declare(strict_types=1);

use Audit\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    /**
     * @dataProvider amounts
     */
    public function testFormatRoundsHalfUpLikePhpBefore84(float $value, string $expected): void
    {
        self::assertSame($expected, Money::format($value));
    }

    public static function amounts(): array
    {
        return [
            // 0.22499999999999998 as a double; PHP 8.4 number_format() gives 0.22
            'vat tie 0.75*0.25*1.2' => [0.75 * 0.25 * 1.2, '0.23'],
            'vat 9% on 0.30 x5'     => [(9 * 0.30 / 100) * 5, '0.14'],
            'sum 9% on 0.30 x5'     => [(0.30 * (1 + 9 / 100)) * 5, '1.64'],
            'exact tie'             => [0.125, '0.13'],
            'negative tie'          => [-0.125, '-0.13'],
            'tiny negative'         => [-0.001, '0.00'],
            'zero'                  => [0.0, '0.00'],
            'int zero'              => [0, '0.00'],
            'plain'                 => [13.16, '13.16'],
            'large'                 => [1234567.891, '1234567.89'],
            'no thousands sep'      => [1000000.0, '1000000.00'],
        ];
    }

    public function testXmlUsesHalfUpRounding(): void
    {
        $shop = new \Audit\Shop('104056065', 'RF0000020', 'viky.com', new DateTime('2020-03-24'), false, 2020, 4);
        $order = new \Audit\Order(
            '1',
            new DateTime('2020-04-13'),
            '1',
            new DateTime('2020-04-13'),
            0,
            \Audit\PaymentTypes\Other::class,
            [],
            null,
            null,
            null
        );
        $order->addItem(new \Audit\Item('a', 0.75, 0.25, 20));
        $shop->addOrder($order);

        $xml = (string) \Audit\XmlConverter::convert($shop);

        self::assertStringContainsString('<art_sum>0.23</art_sum>', $xml);
        self::assertStringContainsString('<ord_total2>0.23</ord_total2>', $xml);
    }
}
