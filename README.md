<div align="center">

**English** · [Français](README.fr.md)

# Maxcode Accounting Lock for Magento 2

**Issued invoices and credit memos cannot be canceled any more: the Cancel button disappears and every other way to cancel is refused. Credit memo adjustments, to which Magento applies no VAT, are forbidden too (can be switched off). Free, no core override, two settings.**

![License: free EULA](https://img.shields.io/badge/license-free%20EULA-1E4FA3)
![Magento 2.4](https://img.shields.io/badge/Magento-2.4.x-F26322)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4)
![Packagist](https://img.shields.io/packagist/v/maxcode/module-accounting-lock?color=0F1E4D)

</div>

## The problem

Under the usual bookkeeping rules, an issued invoice is not canceled and not deleted: a mistake is
corrected with a **credit memo**, and a credit memo is not canceled either: a **new invoice** is issued.

Magento does not follow that rule. An invoice that is still *open* (state "Pending") has a **Cancel**
button, and so does a credit memo that is still *pending*. Canceling an invoice also changes the totals of
the order: the figures you reported are no longer the ones in the database.

> This rule is the one usually followed in bookkeeping. It is **not accounting or legal advice**: ask your
> accountant to confirm that it applies to you before relying on it.

## What it does

- **No more Cancel button** on invoices and credit memos in the admin, and no more *Void* button on invoices.
- **Every other way is refused with a clear message**: the admin, the REST API
  (`POST /V1/invoices/:id/void`, `POST /V1/creditmemo/:id`) and any code that calls Magento's own services.
  Magento has no GraphQL mutation to cancel an invoice or a credit memo.
- **One line in a log file for each blocked attempt**, with no personal data: the kind of document, its
  internal number, the operation and the word `blocked` (`var/log/maxcode_accounting_lock.log`). A refused
  adjustment is logged with the internal number of the order and the operation `adjustment`.
- **One setting for the lock**, on by default: *Stores > Configuration > Maxcode by eBusiness360.fr > Accounting Lock*. Per default or per
  website, so a multi-website shop can switch it off for one of its websites.
- **Credit memo adjustments forbidden (on by default, can be switched off).** See [Credit memo adjustments](#credit-memo-adjustments).
- **Canceling an order is not affected**: it stays possible as long as no invoice exists.
- **Documents that are already canceled are never modified.** There is no migration and no data patch.
- **No core override**: plugins, one admin template and two settings. Nothing is written to the database apart from the configuration.
- **Translated** into English and French. **Unit tests** included.

Messages shown to the user:

| Operation | Message |
|---|---|
| Cancel an invoice | An issued invoice cannot be canceled: correct it with a credit memo. |
| Void an invoice | An issued invoice cannot be voided: correct it with a credit memo. |
| Cancel a credit memo | An issued credit memo cannot be canceled: issue a new invoice. |
| Credit memo with an adjustment (if forbidden, the default) | Credit memo adjustments are disabled: Magento applies no VAT to them. Refund whole items or the shipping instead. |

## Good to know

- **An invoice that is still open can no longer be canceled**, for example an offline payment that is still
  pending. Magento offers a credit memo only once the invoice is paid, so such an invoice has to be paid
  first (or kept open) and then corrected with a credit memo. Decide this with your accountant before
  you install the module on a shop that works that way.
- **Payment refusals reported by the payment provider are still processed.** When a payment under review
  is refused (*Deny payment*, or a notification from the provider), Magento cancels the open invoice
  created for that payment and then cancels the order. Blocking that step would leave the provider
  (payment refused) and Magento (order in review) in two different states, so it is the one case that is
  let through.
- **Documents already canceled** stay as they are. To see how many you have:

  ```sql
  SELECT COUNT(*) FROM sales_invoice WHERE state = 3;     -- canceled invoices
  SELECT COUNT(*) FROM sales_creditmemo WHERE state = 3;  -- canceled credit memos
  ```

- Code that writes to the database directly, or that changes the `state` of a document and saves it
  without calling Magento's methods, is not stopped: the module guards the methods and services that
  Magento itself uses to cancel.

## Credit memo adjustments

Magento's credit memo form has two free amounts, **Adjustment Refund** and **Adjustment Fee**. Magento applies
**no VAT** to them: they are added to or taken from the grand total as they are. Yet a goodwill gesture (a
price reduction) or a return fee kept from the refund is in principle subject to VAT, and e-invoicing
platforms may refuse these lines (a VAT exemption without a VATEX code).

The setting **Forbid credit memo adjustments** (*Yes* by default) makes them impossible:

- the two fields disappear from the credit memo form in the admin (*Sales > Orders > Credit Memo*), also after
  *Update Totals*; a line says why;
- any credit memo with an adjustment other than zero is **refused**, wherever it comes from: the admin, the REST
  API (`POST /V1/creditmemo`, `POST /V1/invoice/:id/refund` and `POST /V1/order/:id/refund` with
  `arguments.adjustment_positive` / `adjustment_negative`) and any code that calls Magento's refund services;
- **refunding the shipping stays possible**: Magento applies VAT to it;
- credit memos already issued are never modified;
- with the setting on *No*, Magento behaves as usual.

**Consequence to know:** without adjustments, Magento only refunds **whole items** (and the shipping). A
goodwill gesture of any amount can no longer be issued as a credit memo in Magento: it has to be handled
another way, decided with your accountant.

**Upgrading from 1.0.x:** the rule is on by default, so installing 1.1.0 turns it on for existing shops. To
keep adjustments, set it to *No* (globally or per website) in the admin, or run
`bin/magento config:set maxcode_accounting_lock/creditmemo/block_adjustments 0` and then
`bin/magento cache:clean config`.

> This is a technical setting, **not accounting, tax or legal advice**: have it validated by your accountant.

## Installation

```bash
bin/magento maintenance:enable
composer require "maxcode/module-accounting-lock:*"
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy fr_FR en_US
bin/magento cache:flush
bin/magento maintenance:disable
```

- **Update**: the same commands, with `composer update "maxcode/*"` instead of the `composer require` line.
- Replace `fr_FR en_US` with the languages of your store and its admin.
- Developer mode: skip `setup:di:compile` and `setup:static-content:deploy`.

Requirements: Magento Open Source or Adobe Commerce 2.4.6 or later, PHP 8.1 or later.
Tested on Magento Open Source 2.4.8-p5 with PHP 8.4. The methods the module relies on were compared by
reading the code of Magento 2.4.6, 2.4.8-p5 and 2.4.9: they are identical.

## Configuration

**Stores > Configuration > Maxcode by eBusiness360.fr > Accounting Lock > Invoices and credit memos**

| Setting | Default | Role |
|---|---|---|
| Block the cancellation of invoices and credit memos | Yes | Yes: documents cannot be canceled. No: Magento behaves as without the module. |

**Stores > Configuration > Maxcode by eBusiness360.fr > Accounting Lock > Credit memo adjustments**

| Setting | Default | Role |
|---|---|---|
| Forbid credit memo adjustments | Yes | Yes: no Adjustment Refund or Adjustment Fee on a credit memo (fields hidden, credit memo refused). No: Magento behaves as usual. |

Each value is read for the website of the document, so each website of a multi-website shop can have its own.
Access to the setting is controlled by the ACL resource `Maxcode_AccountingLock::config`.

## For developers

| Piece | Role |
|---|---|
| `Plugin/InvoiceLock` | `afterCanCancel`, `afterCanVoid` (buttons), `beforeCancel` (only for an open invoice, the only case where Magento cancels something), `beforeVoid` on `Magento\Sales\Model\Order\Invoice` |
| `Plugin/CreditmemoLock` | `afterCanCancel` (button) on `Magento\Sales\Model\Order\Creditmemo`; `beforeCancel` only matters if an extension adds that method, Magento's model has none |
| `Plugin/CreditmemoManagementLock` | `beforeCancel` on `Magento\Sales\Api\CreditmemoManagementInterface` (admin controller and REST route) |
| `Plugin/PaymentGatewayFlow` | `aroundDeny` and `aroundUpdate` on `Magento\Sales\Model\Order\Payment`: lets through the invoice cancellation Magento triggers for a refused payment |
| `Plugin/RefundAdapterAdjustmentLock` | `beforeRefund` on `Magento\Sales\Model\Order\RefundAdapterInterface`, the step every credit memo refund goes through (credit memo service, `RefundInvoice`, `RefundOrder`), before any online refund and any save |
| `Plugin/RefundInvoiceValidationAdjustmentLock`, `Plugin/RefundOrderValidationAdjustmentLock` | `afterValidate` on the validators of the REST refund routes, so that they answer with the module's message instead of *Could not save a Creditmemo* |
| `Plugin/Adminhtml/CreditmemoAdjustmentsForm` | `beforeToHtml` on `Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Adjustments`: uses the module's template (shipping kept, both adjustments removed) when adjustments are forbidden |
| `Model/AdjustmentGuard` | detects an adjustment (order and base currency), decides, refuses |
| `Model/Guard` | decides, writes the log line, throws the `LocalizedException` |
| `Model/Config` | reads `maxcode_accounting_lock/general/enabled` and `maxcode_accounting_lock/creditmemo/block_adjustments` for the store of the document |
| `dev/prove-lock.php` | proof script for a local installation: loads an open invoice and a pending credit memo inside an SQL transaction that is rolled back, and checks `canCancel()` and the refusals |

On Magento 2.4.6 to 2.4.9 the core credit memo service already refuses to cancel (*You can not cancel Credit Memo*).
The module still gives its own message and protects a replacement implementation that would really cancel.

To stop using the module, run `bin/magento module:disable Maxcode_AccountingLock`: Magento behaves as before.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License and support

Free for any number of Magento installations that you own or operate. You receive the full source
code and may adapt it to your needs; redistribution is not allowed. See [LICENSE](LICENSE)
(free-module EULA).

Provided as is, **without support or update commitment**. For questions and paid services:
[ebusiness360.fr](https://www.ebusiness360.fr/contact/).
