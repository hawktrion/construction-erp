<main class="app-main">
  <div class="app-content-header"><div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2"><h1 class="fs-3 mb-0">Bill <?= esc($bill['bill_number']) ?></h1><div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="<?= site_url('bills') ?>">Back</a><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="<?= site_url('bills/' . $bill['id'] . '/pdf') ?>">Preview PDF</a><a class="btn btn-primary" href="<?= site_url('bills/' . $bill['id'] . '/pdf?download=1') ?>">Download PDF</a><?php if (!in_array($bill['status'], ['paid', 'cancelled'], true)): ?><a class="btn btn-outline-primary" href="<?= site_url('bills/' . $bill['id'] . '/edit') ?>">Edit</a><?php endif ?></div></div></div>
  <div class="app-content"><div class="container-fluid">
    <?php if ($message = session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc($message) ?></div><?php endif ?>
    <?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($message) ?></div><?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="row g-3 mb-3">
      <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Grand Total</div><div class="fs-4">₹<?= number_format((float) $bill['total'], 2) ?></div></div></div></div>
      <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Amount Paid</div><div class="fs-4">₹<?= number_format($paid, 2) ?></div></div></div></div>
      <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Outstanding</div><div class="fs-4">₹<?= number_format($balance, 2) ?></div></div></div></div>
      <div class="col-md-3"><div class="card h-100"><div class="card-body"><div class="text-secondary">Status</div><div class="fs-5"><?= esc(ucwords(str_replace('_', ' ', $bill['status']))) ?></div></div></div></div>
    </div>
    <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Bill information</h2></div><div class="card-body"><dl class="row mb-0">
      <dt class="col-sm-3">Client</dt><dd class="col-sm-9"><?= esc($bill['client_name'] ?: '—') ?></dd>
      <dt class="col-sm-3">Billing address</dt><dd class="col-sm-9"><?= nl2br(esc($bill['client_address'] ?: '—')) ?></dd>
      <dt class="col-sm-3">Project</dt><dd class="col-sm-9"><?= esc($bill['project_name']) ?></dd>
      <dt class="col-sm-3">Site</dt><dd class="col-sm-9"><?= esc($bill['site_name'] ?: '—') ?><?= !empty($bill['site_address']) ? ' — ' . esc($bill['site_address']) : '' ?></dd>
      <dt class="col-sm-3">Bill date</dt><dd class="col-sm-9"><?= esc($bill['bill_date']) ?></dd>
      <dt class="col-sm-3">Due date</dt><dd class="col-sm-9"><?= esc($bill['due_date'] ?: '—') ?></dd>
      <dt class="col-sm-3">Description</dt><dd class="col-sm-9"><?= nl2br(esc($bill['description'] ?: '—')) ?></dd>
    </dl></div></div>

    <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Item-wise bill details</h2></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Sr. No.</th><th>Description</th><th class="text-end">Qty.</th><th>Unit</th><th class="text-end">Rate</th><th class="text-end">Amount</th></tr></thead><tbody>
      <?php foreach ($items as $index => $item): ?><tr><td><?= $index + 1 ?></td><td><?= esc($item['description']) ?></td><td class="text-end"><?= $item['quantity'] !== null ? number_format((float) $item['quantity'], 3) : '—' ?></td><td><?= esc($item['unit'] ?: '—') ?></td><td class="text-end"><?= (float) $item['rate'] > 0 ? '₹' . number_format((float) $item['rate'], 2) : '—' ?></td><td class="text-end">₹<?= number_format((float) ($item['amount'] ?? $item['line_total'] ?? 0), 2) ?></td></tr><?php endforeach ?>
      <?php if ($items === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">No billing items.</td></tr><?php endif ?>
    </tbody></table></div></div>

    <div class="row g-3 mb-3"><div class="col-lg-7">
      <div class="card h-100"><div class="card-header"><h2 class="h5 mb-0">Notes and terms</h2></div><div class="card-body">
        <h3 class="h6">Remarks</h3><p><?= nl2br(esc($bill['notes'] ?: '—')) ?></p><h3 class="h6">Payment terms</h3><p class="mb-0"><?= nl2br(esc($bill['payment_terms'] ?: '—')) ?></p>
      </div></div>
    </div><div class="col-lg-5">
      <div class="card"><div class="card-header"><h2 class="h5 mb-0">Payment summary</h2></div><div class="card-body">
        <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong>₹<?= number_format((float) $bill['subtotal'], 2) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span>Discount<?= $bill['discount_type'] === 'percentage' ? ' (' . number_format((float) $bill['discount_value'], 2) . '%)' : '' ?></span><strong>− ₹<?= number_format((float) $bill['discount'], 2) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span>Additional charges</span><strong>₹<?= number_format((float) $bill['additional_charges'], 2) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span>GST<?= (int) $bill['gst_enabled'] === 1 && $bill['gst_mode'] === 'percentage' ? ' (' . number_format((float) $bill['gst_rate'], 2) . '%)' : '' ?></span><strong>₹<?= number_format((float) $bill['gst_amount'], 2) ?></strong></div>
        <hr><div class="d-flex justify-content-between mb-2"><span>Grand Total</span><strong>₹<?= number_format((float) $bill['total'], 2) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span>Amount paid</span><strong>₹<?= number_format($paid, 2) ?></strong></div>
        <div class="d-flex justify-content-between fs-5"><span>Balance due</span><strong>₹<?= number_format($balance, 2) ?></strong></div>
      </div></div>
    </div></div>

    <?php if ($bill['status'] !== 'paid' && $bill['status'] !== 'cancelled' && $bill['status'] !== 'draft' && $balance > 0): ?>
      <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Record payment</h2></div><div class="card-body"><form method="post" action="<?= site_url('bills/' . $bill['id'] . '/pay') ?>" class="row g-2"><?= csrf_field() ?>
        <div class="col-md-2"><label class="form-label" for="paymentAmount">Amount (₹)</label><input id="paymentAmount" name="amount" type="number" min="0.01" max="<?= esc(number_format($balance, 2, '.', '')) ?>" step="0.01" class="form-control" placeholder="Amount" required></div>
        <div class="col-md-2"><label class="form-label" for="paymentDate">Date</label><input id="paymentDate" name="payment_date" type="date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-2"><label class="form-label" for="paymentMethod">Method</label><input id="paymentMethod" name="payment_method" class="form-control" maxlength="50" placeholder="Cash / UPI" required></div>
        <div class="col-md-2"><label class="form-label" for="paymentReference">Reference</label><input id="paymentReference" name="reference" class="form-control" maxlength="100" placeholder="Optional"></div>
        <div class="col-md-3"><label class="form-label" for="paymentNotes">Notes</label><input id="paymentNotes" name="notes" class="form-control" maxlength="1000" placeholder="Optional"></div>
        <div class="col-md-1 d-flex align-items-end"><button class="btn btn-success w-100">Pay</button></div>
      </form></div></div>
    <?php endif ?>
    <div class="card"><div class="card-header"><h2 class="h5 mb-0">Payment history</h2></div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Date</th><th>Reference</th><th>Amount</th><th>Method</th><th>Transaction</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
      <?php foreach ($payments as $payment): ?><tr><td><?= esc($payment['payment_date']) ?></td><td><?= esc($payment['payment_reference']) ?></td><td>₹<?= number_format((float) $payment['amount'], 2) ?></td><td><?= esc($payment['payment_method']) ?></td><td><?= esc($payment['transaction_reference'] ?: '—') ?></td><td><?= esc(ucfirst($payment['status'])) ?></td><td><?= esc($payment['remarks'] ?: '—') ?></td></tr><?php endforeach ?>
      <?php if ($payments === []): ?><tr><td colspan="7" class="text-center text-secondary py-4">No payments recorded.</td></tr><?php endif ?>
    </tbody></table></div></div>
  </div></div>
</main>
