<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AccountingLock
 */
declare(strict_types=1);

namespace Maxcode\AccountingLock\Model;

use Magento\Framework\Phrase;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\ValidatorResultInterface;

/**
 * Interdiction des ajustements d'avoir (« Ajustement remboursement » et « Frais d'ajustement »).
 *
 * Magento n'applique aucune TVA à ces deux montants. Quand le réglage est actif pour le site web de l'avoir, un
 * avoir dont l'un des deux est différent de zéro est refusé. Le remboursement des frais de port n'est pas
 * concerné : Magento lui applique la TVA.
 */
class AdjustmentGuard
{
    /**
     * Écart en dessous duquel un montant est considéré comme nul (arrondis de conversion de devise).
     */
    private const EPSILON = 0.00001;

    /**
     * @param Config $config Réglages du module.
     * @param Guard  $guard  Journal et refus.
     */
    public function __construct(
        private readonly Config $config,
        private readonly Guard $guard
    ) {
    }

    /**
     * Les ajustements sont-ils interdits pour cette vue de magasin ?
     *
     * @param int|string|null $storeId Vue de magasin de l'avoir ou de la commande.
     *
     * @return bool
     */
    public function isBlocked(int|string|null $storeId): bool
    {
        return $this->config->isAdjustmentBlocked($storeId);
    }

    /**
     * L'avoir porte-t-il un ajustement (remboursement ou frais), en devise de la commande ou en devise de base ?
     *
     * @param CreditmemoInterface $creditmemo Avoir.
     *
     * @return bool
     */
    public function hasAdjustment(CreditmemoInterface $creditmemo): bool
    {
        foreach ([
            $creditmemo->getAdjustmentPositive(),
            $creditmemo->getAdjustmentNegative(),
            $creditmemo->getBaseAdjustmentPositive(),
            $creditmemo->getBaseAdjustmentNegative(),
        ] as $amount) {
            if ($amount !== null && $amount !== '' && abs((float) $amount) > self::EPSILON) {
                return true;
            }
        }

        return false;
    }

    /**
     * L'avoir doit-il être refusé ? Oui si le réglage est actif pour son site web et qu'il porte un ajustement.
     *
     * @param CreditmemoInterface $creditmemo Avoir.
     * @param OrderInterface|null $order      Commande, pour sa vue de magasin si l'avoir n'en a pas encore.
     *
     * @return bool
     */
    public function isRefused(CreditmemoInterface $creditmemo, ?OrderInterface $order = null): bool
    {
        return $this->hasAdjustment($creditmemo) && $this->isBlocked($this->storeId($creditmemo, $order));
    }

    /**
     * Refuse l'avoir s'il porte un ajustement interdit : une ligne de journal, puis une exception au message clair.
     *
     * @param CreditmemoInterface $creditmemo Avoir.
     * @param OrderInterface|null $order      Commande de l'avoir.
     *
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException Si l'avoir est refusé.
     */
    public function assertAllowed(CreditmemoInterface $creditmemo, ?OrderInterface $order = null): void
    {
        if ($this->isRefused($creditmemo, $order)) {
            $this->guard->refuse(
                Guard::DOCUMENT_ORDER,
                $this->orderId($creditmemo, $order),
                'adjustment',
                $this->message()
            );
        }
    }

    /**
     * Ajoute le message du module au résultat d'une validation de Magento si l'avoir porte un ajustement
     * interdit, avec une ligne de journal.
     *
     * @param ValidatorResultInterface $result     Résultat de la validation de Magento.
     * @param CreditmemoInterface      $creditmemo Avoir.
     * @param OrderInterface|null      $order      Commande de l'avoir.
     *
     * @return ValidatorResultInterface
     */
    public function addToValidation(
        ValidatorResultInterface $result,
        CreditmemoInterface $creditmemo,
        ?OrderInterface $order = null
    ): ValidatorResultInterface {
        if ($this->isRefused($creditmemo, $order)) {
            $this->guard->log(Guard::DOCUMENT_ORDER, $this->orderId($creditmemo, $order), 'adjustment');
            $result->addMessage((string) $this->message());
        }

        return $result;
    }

    /**
     * Message montré à l'utilisateur.
     *
     * @return Phrase
     */
    public function message(): Phrase
    {
        // Une seule chaîne littérale : bin/magento i18n:collect-phrases ne lit pas les concaténations.
        // phpcs:ignore Generic.Files.LineLength.TooLong
        return __('Credit memo adjustments are disabled: Magento applies no VAT to them. Refund whole items or the shipping instead.');
    }

    /**
     * Vue de magasin de l'avoir, sinon celle de sa commande.
     *
     * @param CreditmemoInterface $creditmemo Avoir.
     * @param OrderInterface|null $order      Commande.
     *
     * @return int|string|null
     */
    private function storeId(CreditmemoInterface $creditmemo, ?OrderInterface $order): int|string|null
    {
        $storeId = $creditmemo->getStoreId();
        if (($storeId === null || $storeId === '') && $order !== null) {
            $storeId = $order->getStoreId();
        }

        return $storeId;
    }

    /**
     * Identifiant interne de la commande (l'avoir refusé n'a pas encore d'identifiant).
     *
     * @param CreditmemoInterface $creditmemo Avoir.
     * @param OrderInterface|null $order      Commande.
     *
     * @return int|string|null
     */
    private function orderId(CreditmemoInterface $creditmemo, ?OrderInterface $order): int|string|null
    {
        return $order?->getEntityId() ?? $creditmemo->getOrderId();
    }
}
