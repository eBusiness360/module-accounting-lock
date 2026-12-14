<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Test\Unit\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\ValidatorResult;
use Maxcode\AccountingLock\Model\AdjustmentGuard;
use Maxcode\AccountingLock\Model\Config;
use Maxcode\AccountingLock\Model\GatewayFlow;
use Maxcode\AccountingLock\Model\Guard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class AdjustmentGuardTest extends TestCase
{
    public const MESSAGE = 'Credit memo adjustments are disabled: Magento applies no VAT to them. '
        . 'Refund whole items or the shipping instead.';

    /**
     * @param array<int, mixed> $amounts Ajustement positif, négatif, positif de base, négatif de base.
     */
    #[DataProvider('adjustmentProvider')]
    public function testDetectsAnAdjustmentInEitherCurrency(array $amounts, bool $expected): void
    {
        $guard = $this->guard(true);

        $this->assertSame($expected, $guard->hasAdjustment($this->creditmemo(...$amounts)));
    }

    /**
     * @return array<string, array{array<int, mixed>, bool}>
     */
    public static function adjustmentProvider(): array
    {
        return [
            'no adjustment (null)' => [[null, null, null, null], false],
            'zeros as Magento stores them' => [['0.0000', '0.0000', '0.0000', '0.0000'], false],
            'empty strings' => [['', '', '', ''], false],
            'rounding noise' => [[0.000001, 0, 0, 0], false],
            'adjustment refund' => [[5.0, 0, 5.0, 0], true],
            'adjustment fee' => [[0, '12.50', 0, '12.50'], true],
            'base currency only' => [[0, 0, 0, 3.2], true],
            'negative amount' => [[-1, 0, 0, 0], true],
        ];
    }

    public function testAnAdjustmentIsRefusedWhenTheRuleIsOnAndLogged(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with('blocked', ['document' => 'order', 'id' => 42, 'operation' => 'adjustment']);
        $guard = $this->guard(true, $logger);

        try {
            $guard->assertAllowed($this->creditmemo(5, 0, 5, 0), $this->order(42, 1));
            $this->fail('An exception was expected.');
        } catch (LocalizedException $e) {
            $this->assertSame(self::MESSAGE, $e->getMessage());
        }
    }

    public function testACreditMemoWithoutAdjustmentPasses(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('info');

        $this->guard(true, $logger)->assertAllowed($this->creditmemo(0, 0, 0, 0), $this->order(42, 1));
        $this->addToAssertionCount(1);
    }

    public function testNothingIsRefusedWhenTheRuleIsOff(): void
    {
        $this->guard(false)->assertAllowed($this->creditmemo(5, 2, 5, 2), $this->order(42, 1));
        $this->addToAssertionCount(1);
    }

    public function testTheRuleIsReadForTheStoreOfTheCreditMemo(): void
    {
        $config = $this->createMock(Config::class);
        $config->expects($this->once())->method('isAdjustmentBlocked')->with(4)->willReturn(false);
        $guard = new AdjustmentGuard($config, $this->baseGuard($config));

        $this->assertFalse($guard->isRefused($this->creditmemo(5, 0, 5, 0, 4), $this->order(42, 9)));
    }

    public function testWithoutAStoreOnTheCreditMemoTheStoreOfTheOrderIsUsed(): void
    {
        $config = $this->createMock(Config::class);
        $config->expects($this->once())->method('isAdjustmentBlocked')->with(9)->willReturn(true);
        $guard = new AdjustmentGuard($config, $this->baseGuard($config));

        $this->assertTrue($guard->isRefused($this->creditmemo(5, 0, 5, 0, null), $this->order(42, 9)));
    }

    public function testTheValidationGetsTheMessageOfTheModule(): void
    {
        $result = new ValidatorResult();

        $this->guard(true)->addToValidation($result, $this->creditmemo(0, 3, 0, 3), $this->order(42, 1));

        $this->assertSame([self::MESSAGE], $result->getMessages());
    }

    public function testTheValidationIsLeftAloneWithoutAdjustment(): void
    {
        $result = new ValidatorResult();

        $this->guard(true)->addToValidation($result, $this->creditmemo(0, 0, 0, 0), $this->order(42, 1));

        $this->assertFalse($result->hasMessages());
    }

    public function testTheCancellationLockSettingHasNoEffectOnTheAdjustmentRule(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $config->method('isAdjustmentBlocked')->willReturn(false);
        $guard = new AdjustmentGuard($config, $this->baseGuard($config));

        $this->assertFalse($guard->isRefused($this->creditmemo(5, 0, 5, 0), $this->order(42, 1)));
    }

    private function guard(bool $blocked, ?LoggerInterface $logger = null): AdjustmentGuard
    {
        $config = $this->createMock(Config::class);
        $config->method('isAdjustmentBlocked')->willReturn($blocked);

        return new AdjustmentGuard($config, $this->baseGuard($config, $logger));
    }

    private function baseGuard(Config $config, ?LoggerInterface $logger = null): Guard
    {
        return new Guard($config, new GatewayFlow(), $logger ?? $this->createMock(LoggerInterface::class));
    }

    private function creditmemo(
        mixed $positive,
        mixed $negative,
        mixed $basePositive,
        mixed $baseNegative,
        int|null $storeId = 1
    ): CreditmemoInterface {
        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $creditmemo->method('getAdjustmentPositive')->willReturn($positive);
        $creditmemo->method('getAdjustmentNegative')->willReturn($negative);
        $creditmemo->method('getBaseAdjustmentPositive')->willReturn($basePositive);
        $creditmemo->method('getBaseAdjustmentNegative')->willReturn($baseNegative);
        $creditmemo->method('getStoreId')->willReturn($storeId);
        $creditmemo->method('getOrderId')->willReturn(42);

        return $creditmemo;
    }

    private function order(int $id, int $storeId): OrderInterface
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getEntityId')->willReturn($id);
        $order->method('getStoreId')->willReturn($storeId);

        return $order;
    }
}
