<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Test\Unit\Plugin;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\InvoiceInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order\RefundAdapterInterface;
use Magento\Sales\Model\Order\Validation\RefundInvoiceInterface;
use Magento\Sales\Model\Order\Validation\RefundOrderInterface;
use Magento\Sales\Model\ValidatorResult;
use Maxcode\AccountingLock\Model\AdjustmentGuard;
use Maxcode\AccountingLock\Model\Config;
use Maxcode\AccountingLock\Model\GatewayFlow;
use Maxcode\AccountingLock\Model\Guard;
use Maxcode\AccountingLock\Plugin\RefundAdapterAdjustmentLock;
use Maxcode\AccountingLock\Plugin\RefundInvoiceValidationAdjustmentLock;
use Maxcode\AccountingLock\Plugin\RefundOrderValidationAdjustmentLock;
use Maxcode\AccountingLock\Test\Unit\Model\AdjustmentGuardTest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Les trois points d'accroche serveur de l'interdiction des ajustements d'avoir.
 */
class RefundAdjustmentLockTest extends TestCase
{
    public function testTheRefundAdapterRefusesACreditMemoWithAnAdjustment(): void
    {
        $plugin = new RefundAdapterAdjustmentLock($this->adjustmentGuard(true));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage(AdjustmentGuardTest::MESSAGE);
        $plugin->beforeRefund(
            $this->createMock(RefundAdapterInterface::class),
            $this->creditmemo(10.0, 0.0),
            $this->order(),
            true
        );
    }

    public function testTheRefundAdapterLetsAShippingOnlyCreditMemoThrough(): void
    {
        $plugin = new RefundAdapterAdjustmentLock($this->adjustmentGuard(true));

        $this->assertNull($plugin->beforeRefund(
            $this->createMock(RefundAdapterInterface::class),
            $this->creditmemo(0.0, 0.0),
            $this->order()
        ));
    }

    public function testTheRefundAdapterKeepsTheNativeBehaviourWhenTheRuleIsOff(): void
    {
        $plugin = new RefundAdapterAdjustmentLock($this->adjustmentGuard(false));

        $this->assertNull($plugin->beforeRefund(
            $this->createMock(RefundAdapterInterface::class),
            $this->creditmemo(10.0, 4.0),
            $this->order()
        ));
    }

    public function testTheInvoiceRefundRouteGetsTheMessageOfTheModule(): void
    {
        $plugin = new RefundInvoiceValidationAdjustmentLock($this->adjustmentGuard(true));
        $result = new ValidatorResult();

        $returned = $plugin->afterValidate(
            $this->createMock(RefundInvoiceInterface::class),
            $result,
            $this->createMock(InvoiceInterface::class),
            $this->order(),
            $this->creditmemo(0.0, 2.0)
        );

        $this->assertSame($result, $returned);
        $this->assertSame([AdjustmentGuardTest::MESSAGE], $result->getMessages());
    }

    public function testTheOrderRefundRouteGetsTheMessageOfTheModule(): void
    {
        $plugin = new RefundOrderValidationAdjustmentLock($this->adjustmentGuard(true));
        $result = new ValidatorResult();

        $plugin->afterValidate(
            $this->createMock(RefundOrderInterface::class),
            $result,
            $this->order(),
            $this->creditmemo(3.0, 0.0)
        );

        $this->assertSame([AdjustmentGuardTest::MESSAGE], $result->getMessages());
    }

    public function testTheValidationKeepsMagentoMessagesAndAddsNothingWhenTheRuleIsOff(): void
    {
        $plugin = new RefundOrderValidationAdjustmentLock($this->adjustmentGuard(false));
        $result = new ValidatorResult();
        $result->addMessage('Magento message');

        $plugin->afterValidate(
            $this->createMock(RefundOrderInterface::class),
            $result,
            $this->order(),
            $this->creditmemo(3.0, 0.0)
        );

        $this->assertSame(['Magento message'], $result->getMessages());
    }

    private function adjustmentGuard(bool $blocked): AdjustmentGuard
    {
        $config = $this->createMock(Config::class);
        $config->method('isAdjustmentBlocked')->willReturn($blocked);

        return new AdjustmentGuard(
            $config,
            new Guard($config, new GatewayFlow(), $this->createMock(LoggerInterface::class))
        );
    }

    private function creditmemo(float $positive, float $negative): CreditmemoInterface
    {
        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $creditmemo->method('getAdjustmentPositive')->willReturn($positive);
        $creditmemo->method('getAdjustmentNegative')->willReturn($negative);
        $creditmemo->method('getBaseAdjustmentPositive')->willReturn($positive);
        $creditmemo->method('getBaseAdjustmentNegative')->willReturn($negative);
        $creditmemo->method('getShippingAmount')->willReturn(9.9);
        $creditmemo->method('getStoreId')->willReturn(1);

        return $creditmemo;
    }

    private function order(): OrderInterface
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getEntityId')->willReturn(42);
        $order->method('getStoreId')->willReturn(1);

        return $order;
    }
}
