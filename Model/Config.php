<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Réglages du module, lus au niveau du site web du document : blocage des annulations, interdiction des
 * ajustements d'avoir.
 */
class Config
{
    public const XML_PATH_ENABLED = 'maxcode_accounting_lock/general/enabled';
    public const XML_PATH_BLOCK_ADJUSTMENTS = 'maxcode_accounting_lock/creditmemo/block_adjustments';

    /**
     * @param ScopeConfigInterface $scopeConfig Lecture de la configuration.
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * Le blocage est-il actif pour la vue de magasin donnée (donc pour son site web) ?
     *
     * Sans vue de magasin connue, c'est la valeur par défaut qui s'applique.
     *
     * @param int|string|null $storeId Vue de magasin du document.
     *
     * @return bool
     */
    public function isEnabled(int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId === null || $storeId === '' ? null : $storeId
        );
    }

    /**
     * Les ajustements d'avoir (« Ajustement remboursement », « Frais d'ajustement ») sont-ils interdits pour
     * la vue de magasin donnée (donc pour son site web) ? Oui par défaut.
     *
     * @param int|string|null $storeId Vue de magasin de l'avoir.
     *
     * @return bool
     */
    public function isAdjustmentBlocked(int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_BLOCK_ADJUSTMENTS,
            ScopeInterface::SCOPE_STORE,
            $storeId === null || $storeId === '' ? null : $storeId
        );
    }
}
