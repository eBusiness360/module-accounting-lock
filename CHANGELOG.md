# Changelog — Maxcode_AccountingLock

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versionnage [SemVer](https://semver.org/lang/fr/).

## [1.1.0] - 2026-12-14 — Interdire les ajustements d'avoir

### Ajouté
- Réglage « Interdire les ajustements d'avoir » (*Boutiques > Configuration > Maxcode by eBusiness360.fr > Accounting Lock > Ajustements d'avoir*, par défaut ou par site web, **Oui** par défaut). Activé :
  - les champs « Ajustement remboursement » et « Frais d'ajustement » disparaissent du formulaire de création d'avoir (et après « Mettre à jour les totaux ») ; le remboursement des frais de port reste ;
  - tout avoir dont un ajustement est différent de zéro est refusé avec un message clair, quelle que soit son origine : administration, API REST (`POST /V1/creditmemo`, `POST /V1/invoice/:id/refund`, `POST /V1/order/:id/refund`), code qui appelle les services de remboursement de Magento (plugin sur `RefundAdapterInterface`, et sur les validateurs `RefundInvoice` / `RefundOrder` pour le message des routes REST) ;
  - une ligne `blocked` par avoir refusé dans `var/log/maxcode_accounting_lock.log` (numéro interne de la commande, opération `adjustment`).
- Raison : Magento n'applique aucune TVA aux ajustements, et les plateformes de facture électronique peuvent refuser ces lignes (exonération sans code VATEX). Conséquence : sans ajustement, Magento ne rembourse que des articles entiers (et les frais de port). Réglage technique, à faire valider par votre expert-comptable.
- Traductions anglais et français, tests unitaires.

### Mise à jour depuis 1.0.x
- La règle étant active par défaut, la mise à jour vers 1.1.0 l'active sur les boutiques existantes. Pour garder les ajustements : la régler sur Non (globalement ou par site web) dans l'administration, ou `bin/magento config:set maxcode_accounting_lock/creditmemo/block_adjustments 0` puis `bin/magento cache:clean config`.

### Inchangé
- Réglage sur Non : comportement natif de Magento. Le blocage des annulations de factures et d'avoirs ne change pas. Aucune migration.

## [1.0.3] - 2026-12-09 — Onglet Maxcode by eBusiness360.fr

### Modifié
- Onglet de configuration renommé « Maxcode by eBusiness360.fr ».

## [1.0.2] - 2026-12-02 — Maxcode Core installé avec le module

### Modifié
- `maxcode/module-core` (^1.0.11) est requis par composer et `Maxcode_Core` figure dans la `sequence` du module : Maxcode Core est toujours installé avec lui.

## [1.0.1] - 2026-11-10

### Modifié
- Le réglage se trouve maintenant dans l'onglet « Maxcode » de Boutiques > Configuration (avec les autres modules Maxcode), et non plus dans l'onglet « Ventes ». La section reste « Accounting Lock » ; la valeur déjà enregistrée n'est pas touchée (même chemin de configuration).

## [1.0.0] - 2026-11-10 — Première version

### Ajouté
- Une facture émise et un avoir émis ne peuvent plus être annulés : le bouton « Annuler » (et le bouton « Void » d'une facture) disparaît de l'administration, et toute tentative passant par Magento est refusée avec un message clair (contrôleurs d'administration, routes REST `POST /V1/invoices/:id/void` et `POST /V1/creditmemo/:id`, code qui appelle les services de Magento). Message pour une facture : « corrigez-la par un avoir » ; pour un avoir : « émettez une nouvelle facture ».
- Réglage Boutiques > Configuration > Ventes > Accounting Lock (par défaut ou par site web, activé par défaut) avec un texte d'aide qui dit ce que le blocage change.
- Une ligne dans `var/log/maxcode_accounting_lock.log` par tentative bloquée (type du document, identifiant interne, opération, « blocked »), sans donnée personnelle.
- Le refus de paiement signalé par la passerelle de paiement (revue de paiement) annule toujours la facture ouverte créée pour ce paiement, pour ne pas laisser la passerelle et Magento dans deux états différents.
- L'annulation d'une commande n'est pas concernée. Les documents déjà annulés ne sont jamais modifiés ; aucune migration.
- Traductions anglais et français, tests unitaires, script de preuve `dev/prove-lock.php`.
