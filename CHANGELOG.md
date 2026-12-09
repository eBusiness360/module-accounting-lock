# Changelog — Maxcode_AccountingLock

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versionnage [SemVer](https://semver.org/lang/fr/).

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
