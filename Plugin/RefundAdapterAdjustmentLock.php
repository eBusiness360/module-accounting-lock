<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Plugin;

use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order\RefundAdapterInterface;
use Maxcode\AccountingLock\Model\AdjustmentGuard;

/**
 * Point de passage unique de tout remboursement par avoir : refuse un avoir qui porte un ajustement interdit.
 *
 * RefundAdapterInterface::refund() est appelé par le service d'avoirs (enregistrement d'un avoir dans
 * l'administration, route REST POST /V1/creditmemo, code qui appelle CreditmemoManagementInterface::refund())
 * et par les services RefundInvoice et RefundOrder (routes REST POST /V1/invoice/:id/refund et
 * /V1/order/:id/refund). Il passe avant tout remboursement en ligne et avant tout enregistrement.
 */
class RefundAdapterAdjustmentLock
{
    /**
     * @param AdjustmentGuard $adjustmentGuard Décision et refus.
     */
    public function __construct(private readonly AdjustmentGuard $adjustmentGuard)
    {
    }

    /**
     * Refuse l'avoir s'il porte un ajustement et que le réglage est actif pour son site web.
     *
     * @param RefundAdapterInterface $subject    Adaptateur de remboursement.
     * @param CreditmemoInterface    $creditmemo Avoir à rembourser.
     * @param OrderInterface         $order      Commande.
     * @param bool                   $isOnline   Remboursement en ligne.
     *
     * @return null
     * @throws \Magento\Framework\Exception\LocalizedException Si l'avoir porte un ajustement interdit.
     */
    public function beforeRefund(
        RefundAdapterInterface $subject,
        CreditmemoInterface $creditmemo,
        OrderInterface $order,
        $isOnline = false
    ) {
        $this->adjustmentGuard->assertAllowed($creditmemo, $order);

        return null;
    }
}
