<?php
$currency = $settings['currency'] ?? 'INR';
$symbol = $currency === 'INR' ? '₹' : $currency . ' ';
$money = static fn ($value): string => $symbol . number_format((float) $value, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Bill <?= esc($bill['bill_number']) ?></title>
  <style>
    @page { size: A4 portrait; margin: 9mm 11mm 15mm; }
    * { box-sizing: border-box; }
    body { color: #172033; font-family: "DejaVu Sans", sans-serif; font-size: 9px; line-height: 1.3; }
    .header { border-bottom: 3px solid #175c45; padding-bottom: 7px; margin-bottom: 9px; }
    .brand { width: 100%; }
    .brand td { vertical-align: middle; }
    .logo { max-width: 75px; max-height: 48px; }
    .company { color: #175c45; font-size: 18px; font-weight: bold; margin: 0 0 3px; }
    .muted { color: #667085; }
    .title-row { width: 100%; margin-bottom: 8px; }
    .title-row td { vertical-align: top; }
    .invoice-title { color: #175c45; font-size: 20px; font-weight: bold; letter-spacing: 1px; }
    .bill-meta { text-align: right; }
    .bill-meta strong { color: #172033; }
    .section-heading { color: #175c45; font-size: 10px; font-weight: bold; margin: 0 0 4px; text-transform: uppercase; }
    .parties { width: 100%; border-collapse: collapse; margin-bottom: 9px; }
    .parties td { vertical-align: top; width: 50%; padding: 6px; border: 1px solid #d5dde5; }
    .items { border-collapse: collapse; width: 100%; margin-bottom: 7px; }
    .items thead { display: table-header-group; }
    .items tr { page-break-inside: avoid; }
    .items th { background: #175c45; color: #fff; font-weight: bold; padding: 5px 4px; text-align: left; }
    .items td { border: 1px solid #d5dde5; padding: 4px; vertical-align: top; }
    .items tbody tr:nth-child(even) { background: #f5f8f7; }
    .right { text-align: right !important; }
    .center { text-align: center !important; }
    .summary-wrap { width: 100%; margin: 4px 0 7px; page-break-inside: avoid; }
    .summary { border-collapse: collapse; margin-left: auto; width: 54%; }
    .summary td { padding: 3px 6px; border-bottom: 1px solid #e1e6eb; }
    .summary .grand td { border-top: 2px solid #175c45; border-bottom: 2px solid #175c45; color: #175c45; font-size: 11px; font-weight: bold; padding-top: 5px; padding-bottom: 5px; }
    .amount-words { background: #f1f6f3; border-left: 3px solid #175c45; padding: 6px; margin: 7px 0; }
    .notes { margin-top: 7px; }
    .bottom-section { bottom: 0; left: 11mm; position: fixed; right: 11mm; }
    .signatures { width: 100%; page-break-inside: avoid; }
    .signatures td { vertical-align: bottom; width: 50%; }
    .signature-box { border-top: 1px solid #667085; margin-top: 23px; padding-top: 4px; text-align: center; }
    .stamp { border: 1px dashed #98a2b3; color: #667085; height: 38px; margin-left: auto; padding-top: 12px; text-align: center; width: 105px; }
    .footer { border-top: 1px solid #d5dde5; color: #667085; font-size: 7px; margin-top: 4px; padding-top: 4px; text-align: center; }
  </style>
</head>
<body>
  <div class="header">
    <table class="brand"><tr>
      <?php if ($logoPath !== ''): ?><td style="width:105px"><img class="logo" src="<?= esc($logoPath) ?>" alt="Company logo"></td><?php endif ?>
      <td><h1 class="company"><?= esc($settings['company_name'] ?? 'Construction Company') ?></h1>
        <?php if (!empty($settings['company_address'])): ?><div><?= nl2br(esc($settings['company_address'])) ?></div><?php endif ?>
        <?php if (!empty($settings['company_phone'])): ?><div>Phone: <?= esc($settings['company_phone']) ?></div><?php endif ?>
        <?php if (!empty($settings['company_email'])): ?><div>Email: <?= esc($settings['company_email']) ?></div><?php endif ?>
        <?php if (!empty($settings['gst_details'])): ?><div>GSTIN: <?= esc($settings['gst_details']) ?></div><?php endif ?>
      </td>
    </tr></table>
  </div>

  <table class="title-row"><tr>
    <td><div class="invoice-title">TAX INVOICE</div><div class="muted">Construction works bill</div></td>
    <td class="bill-meta"><div><strong>Bill No:</strong> <?= esc($bill['bill_number']) ?></div><div><strong>Bill Date:</strong> <?= esc($bill['bill_date']) ?></div><div><strong>Due Date:</strong> <?= esc($bill['due_date'] ?: '—') ?></div><div><strong>Status:</strong> <?= esc(ucwords(str_replace('_', ' ', $bill['status']))) ?></div></td>
  </tr></table>

  <table class="parties"><tr>
    <td><div class="section-heading">Bill to</div><strong><?= esc($bill['client_name'] ?: '—') ?></strong>
      <?php if (!empty($bill['client_contact_person'])): ?><div><?= esc($bill['client_contact_person']) ?></div><?php endif ?>
      <?php if (!empty($bill['client_address'])): ?><div><?= nl2br(esc($bill['client_address'])) ?></div><?php endif ?>
      <?php if (!empty($bill['client_phone'])): ?><div><?= esc($bill['client_phone']) ?></div><?php endif ?>
      <?php if (!empty($bill['client_gst_number'])): ?><div>GSTIN: <?= esc($bill['client_gst_number']) ?></div><?php endif ?>
    </td>
    <td><div class="section-heading">Project / site</div><strong><?= esc($bill['project_name']) ?></strong>
      <?php if (!empty($bill['site_name'])): ?><div>Site: <?= esc($bill['site_name']) ?></div><?php endif ?>
      <?php if (!empty($bill['site_address'])): ?><div><?= nl2br(esc($bill['site_address'])) ?></div><?php elseif (!empty($bill['project_address']) || !empty($bill['project_location'])): ?><div><?= nl2br(esc($bill['project_address'] ?: $bill['project_location'])) ?></div><?php endif ?>
    </td>
  </tr></table>

  <?php if (!empty($bill['description'])): ?><p><strong>Bill description:</strong> <?= nl2br(esc($bill['description'])) ?></p><?php endif ?>
  <table class="items"><thead><tr><th style="width:7%">Sr.</th><th style="width:42%">Description</th><th class="right" style="width:12%">Qty.</th><th style="width:10%">Unit</th><th class="right" style="width:14%">Rate</th><th class="right" style="width:15%">Amount</th></tr></thead><tbody>
    <?php foreach ($bill['items'] as $index => $item): ?><tr><td class="center"><?= $index + 1 ?></td><td><?= nl2br(esc($item['description'])) ?></td><td class="right"><?= $item['quantity'] !== null ? number_format((float) $item['quantity'], 3) : '—' ?></td><td><?= esc($item['unit'] ?: '—') ?></td><td class="right"><?= (float) $item['rate'] > 0 ? $money($item['rate']) : '—' ?></td><td class="right"><?= $money($item['amount'] ?? $item['line_total'] ?? 0) ?></td></tr><?php endforeach ?>
  </tbody></table>

  <div class="summary-wrap"><table class="summary">
    <tr><td>Subtotal</td><td class="right"><?= $money($bill['subtotal']) ?></td></tr>
    <tr><td>Discount<?= $bill['discount_type'] === 'percentage' ? ' (' . number_format((float) $bill['discount_value'], 2) . '%)' : '' ?></td><td class="right">− <?= $money($bill['discount']) ?></td></tr>
    <tr><td>Additional charges</td><td class="right"><?= $money($bill['additional_charges']) ?></td></tr>
    <tr><td>GST<?= (int) $bill['gst_enabled'] === 1 && $bill['gst_mode'] === 'percentage' ? ' (' . number_format((float) $bill['gst_rate'], 2) . '%)' : '' ?></td><td class="right"><?= $money($bill['gst_amount']) ?></td></tr>
    <tr class="grand"><td>Grand Total</td><td class="right"><?= $money($bill['total']) ?></td></tr>
    <tr><td>Amount paid</td><td class="right"><?= $money($bill['paid_amount']) ?></td></tr>
    <tr><td><strong>Outstanding balance</strong></td><td class="right"><strong><?= $money($bill['outstanding']) ?></strong></td></tr>
  </table></div>

  <div class="amount-words"><strong>Amount in words:</strong> <?= esc($bill['amount_words']) ?></div>
  <?php if (!empty($bill['payment_terms'])): ?><div class="notes"><strong>Payment terms</strong><br><?= nl2br(esc($bill['payment_terms'])) ?></div><?php endif ?>
  <?php if (!empty($bill['notes'])): ?><div class="notes"><strong>Notes / remarks</strong><br><?= nl2br(esc($bill['notes'])) ?></div><?php endif ?>
  <div class="bottom-section">
    <table class="signatures"><tr>
      <td><div class="signature-box">Customer acknowledgement</div></td>
      <td><div class="stamp">Company stamp</div><div class="signature-box">Authorized signature</div></td>
    </tr></table>
    <div class="footer"><?= esc($settings['company_name'] ?? 'Construction Company') ?> · Thank you for your business</div>
  </div>
</body>
</html>
