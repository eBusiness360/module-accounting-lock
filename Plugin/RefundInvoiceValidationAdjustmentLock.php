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
use Magento\Sales\Api\Data\InvoiceInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order\Validation\RefundInvoiceInterface;
use Magento\Sales\Model\ValidatorResultInterface;
use Maxcode\AccountingLock\Model\AdjustmentGuard;

/**
 * Validation de la route REST POST /V1/invoice/:id/refund (service RefundInvoice) : un avoir qui porte un
 * ajustement interdit y est refusé avec le message du module.
 *
 * Sans ce plugin, l'avoir serait tout de même refusé (plugin RefundAdapterAdjustmentLock), mais RefundInvoice
 * remplace toute erreur de remboursement par « Could not save a Creditmemo » ; la validation, elle, renvoie son
 * message tel quel (« Creditmemo Document Validation Error(s) »).
 */
class RefundInvoiceValidationAdjustmentLock
{
    /**
     * @param AdjustmentGuard $adjustmentGuard Décision et journal.
     */
    public function __construct(private readonly AdjustmentGuard $adjustmentGuard)
    {
    }

    /**
     * Ajoute le message du module au résultat de la validation si l'avoir porte un ajustement interdit.
     *
     * @param RefundInvoiceInterface   $subject    Validateur.
     * @param ValidatorResultInterface $result     Résultat de la validation de Magento.
     * @param InvoiceInterface         $invoice    Facture remboursée.
     * @param OrderInterface           $order      Commande.
     * @param CreditmemoInterface      $creditmemo Avoir à créer.
     *
     * @return ValidatorResultInterface
     */
    public function afterValidate(
        RefundInvoiceInterface $subject,
        $result,
        InvoiceInterface $invoice,
        OrderInterface $order,
        CreditmemoInterface $creditmemo
    ) {
        return $result instanceof ValidatorResultInterface
            ? $this->adjustmentGuard->addToValidation($result, $creditmemo, $order)
            : $result;
    }
}
