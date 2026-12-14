<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Test\Unit\Plugin\Adminhtml;

use Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Adjustments;
use Magento\Sales\Block\Adminhtml\Order\Creditmemo\Totals;
use Magento\Sales\Model\Order\Creditmemo;
use Maxcode\AccountingLock\Model\AdjustmentGuard;
use Maxcode\AccountingLock\Model\Config;
use Maxcode\AccountingLock\Model\GatewayFlow;
use Maxcode\AccountingLock\Model\Guard;
use Maxcode\AccountingLock\Plugin\Adminhtml\CreditmemoAdjustmentsForm;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CreditmemoAdjustmentsFormTest extends TestCase
{
    public function testTheFormWithoutAdjustmentFieldsIsUsedWhenTheRuleIsOn(): void
    {
        $block = $this->block($this->creditmemo(1));
        $block->expects($this->once())->method('setTemplate')->with(CreditmemoAdjustmentsForm::TEMPLATE);

        $this->plugin(true)->beforeToHtml($block);
    }

    public function testTheMagentoFormIsKeptWhenTheRuleIsOff(): void
    {
        $block = $this->block($this->creditmemo(1));
        $block->expects($this->never())->method('setTemplate');

        $this->plugin(false)->beforeToHtml($block);
    }

    public function testTheRuleIsReadForTheStoreOfTheCreditMemo(): void
    {
        $config = $this->createMock(Config::class);
        $config->expects($this->once())->method('isAdjustmentBlocked')->with(6)->willReturn(false);
        $plugin = new CreditmemoAdjustmentsForm(new AdjustmentGuard(
            $config,
            new Guard($config, new GatewayFlow(), $this->createMock(LoggerInterface::class))
        ));

        $plugin->beforeToHtml($this->block($this->creditmemo(6)));
    }

    public function testTheCreditMemoOfTheTotalsBlockIsUsedBeforeInitTotals(): void
    {
        $parent = $this->createMock(Totals::class);
        $parent->method('getSource')->willReturn($this->creditmemo(1));
        $block = $this->block(null, $parent);
        $block->expects($this->once())->method('setTemplate')->with(CreditmemoAdjustmentsForm::TEMPLATE);

        $this->plugin(true)->beforeToHtml($block);
    }

    public function testNothingHappensWithoutACreditMemo(): void
    {
        $block = $this->block(null);
        $block->expects($this->never())->method('setTemplate');

        $this->plugin(true)->beforeToHtml($block);
    }

    public function testTheReplacementTemplateKeepsTheShippingAndDropsBothAdjustments(): void
    {
        $template = (string) file_get_contents(
            dirname(__DIR__, 4) . '/view/adminhtml/templates/order/creditmemo/create/totals/adjustments.phtml'
        );

        $this->assertStringContainsString('name="creditmemo[shipping_amount]"', $template);
        $this->assertStringNotContainsString('creditmemo[adjustment_positive]', $template);
        $this->assertStringNotContainsString('creditmemo[adjustment_negative]', $template);
    }

    private function plugin(bool $blocked): CreditmemoAdjustmentsForm
    {
        $config = $this->createMock(Config::class);
        $config->method('isAdjustmentBlocked')->willReturn($blocked);

        return new CreditmemoAdjustmentsForm(new AdjustmentGuard(
            $config,
            new Guard($config, new GatewayFlow(), $this->createMock(LoggerInterface::class))
        ));
    }

    /**
     * @return Adjustments&\PHPUnit\Framework\MockObject\MockObject
     */
    private function block(?Creditmemo $source, ?Totals $parent = null): Adjustments
    {
        $block = $this->createMock(Adjustments::class);
        $block->method('getSource')->willReturn($source);
        $block->method('getParentBlock')->willReturn($parent ?? false);

        return $block;
    }

    private function creditmemo(int $storeId): Creditmemo
    {
        $creditmemo = $this->createMock(Creditmemo::class);
        $creditmemo->method('getStoreId')->willReturn($storeId);

        return $creditmemo;
    }
}
