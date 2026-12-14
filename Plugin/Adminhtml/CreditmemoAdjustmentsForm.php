<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Plugin\Adminhtml;

use Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Adjustments;
use Maxcode\AccountingLock\Model\AdjustmentGuard;

/**
 * Formulaire de création d'un avoir (Ventes > Commandes > Avoir, et son rechargement « Mettre à jour les
 * totaux ») : sans les champs « Ajustement remboursement » et « Frais d'ajustement » quand ils sont interdits.
 *
 * Le bloc de Magento affiche dans un même gabarit le remboursement des frais de port et les deux ajustements :
 * le module le remplace par un gabarit qui garde les frais de port (Magento leur applique la TVA) et dit pourquoi
 * les ajustements manquent. Réglage inactif : gabarit de Magento, rien ne change.
 */
class CreditmemoAdjustmentsForm
{
    public const TEMPLATE = 'Maxcode_AccountingLock::order/creditmemo/create/totals/adjustments.phtml';

    /**
     * @param AdjustmentGuard $adjustmentGuard Réglage.
     */
    public function __construct(private readonly AdjustmentGuard $adjustmentGuard)
    {
    }

    /**
     * Remplace le gabarit avant le rendu si les ajustements sont interdits pour le site web de la commande.
     *
     * @param Adjustments $subject Bloc des frais de port et des ajustements.
     *
     * @return null
     */
    public function beforeToHtml(Adjustments $subject)
    {
        $source = $subject->getSource();
        $parent = $subject->getParentBlock();
        if ($source === null && $parent) {
            $source = $parent->getSource(); // Bloc des totaux de l'avoir, si initTotals() n'est pas encore passé.
        }

        if ($source !== null && $this->adjustmentGuard->isBlocked($source->getStoreId())) {
            $subject->setTemplate(self::TEMPLATE);
        }

        return null;
    }
}
