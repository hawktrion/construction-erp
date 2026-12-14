<?php
$editing = $bill !== null;
$formItems = old('items', $items, false);
if (!is_array($formItems) || $formItems === []) {
    $formItems = [['description' => '', 'quantity' => '', 'unit' => '', 'rate' => '', 'amount' => '']];
}
$discountType = old('discount_type', $bill['discount_type'] ?? 'fixed');
$gstMode = old('gst_mode', $bill['gst_mode'] ?? 'percentage');
?>
<main class="app-main">
  <div class="app-content-header"><div class="container-fluid"><h1 class="fs-3 mb-0"><?= $editing ? 'Edit Bill' : 'Create Bill' ?></h1></div></div>
  <div class="app-content"><div class="container-fluid">
    <?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($message) ?></div><?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form id="bill-form" method="post" action="<?= $editing ? site_url('bills/' . $bill['id'] . '/edit') : site_url('bills/create') ?>">
      <?= csrf_field() ?>
      <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Bill information</h2></div><div class="card-body">
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label" for="billNumber">Bill Number</label><input id="billNumber" class="form-control" value="<?= esc($bill['bill_number'] ?? 'Generated automatically on save') ?>" readonly></div>
          <div class="col-md-3"><label class="form-label" for="billClient">Client *</label><select id="billClient" name="client_id" class="form-select" required><option value="">Select client</option><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= (string) old('client_id', $bill['client_id'] ?? '') === (string) $client['id'] ? 'selected' : '' ?>><?= esc($client['name']) ?></option><?php endforeach ?></select></div>
          <div class="col-md-3"><label class="form-label" for="billProject">Project *</label><select id="billProject" name="project_id" class="form-select" required><option value="">Select project</option><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" data-client="<?= (int) ($project['client_id'] ?? 0) ?>" <?= (string) old('project_id', $bill['project_id'] ?? '') === (string) $project['id'] ? 'selected' : '' ?>><?= esc($project['name']) ?></option><?php endforeach ?></select></div>
          <div class="col-md-3"><label class="form-label" for="billSite">Site</label><select id="billSite" name="site_id" class="form-select"><option value="">No site</option><?php foreach ($sites as $site): ?><option value="<?= (int) $site['id'] ?>" data-project="<?= (int) $site['project_id'] ?>" <?= (string) old('site_id', $bill['site_id'] ?? '') === (string) $site['id'] ? 'selected' : '' ?>><?= esc($site['name']) ?></option><?php endforeach ?></select></div>
          <div class="col-md-3"><label class="form-label" for="billDate">Bill Date *</label><input id="billDate" type="date" name="bill_date" class="form-control" value="<?= esc(old('bill_date', $bill['bill_date'] ?? date('Y-m-d'))) ?>" required></div>
          <div class="col-md-3"><label class="form-label" for="dueDate">Due Date</label><input id="dueDate" type="date" name="due_date" class="form-control" value="<?= esc(old('due_date', $bill['due_date'] ?? '')) ?>"></div>
          <div class="col-md-3"><label class="form-label" for="billStatus">Status</label><select id="billStatus" name="status" class="form-select"><?php foreach (['draft' => 'Draft', 'unpaid' => 'Unpaid'] as $value => $label): ?><option value="<?= $value ?>" <?= old('status', in_array($bill['status'] ?? '', ['draft', 'unpaid'], true) ? $bill['status'] : 'unpaid') === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></div>
          <div class="col-md-12"><label class="form-label" for="billDescription">Description</label><input id="billDescription" name="description" maxlength="5000" class="form-control" value="<?= esc(old('description', $bill['description'] ?? '')) ?>"></div>
        </div>
      </div></div>

      <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">Billing items</h2><div class="d-flex gap-2"><button class="btn btn-sm btn-outline-secondary" type="button" id="load-sample-items">Load sample items</button><button class="btn btn-sm btn-outline-primary" type="button" id="add-bill-item">Add item</button></div></div>
        <div class="table-responsive"><table class="table align-middle mb-0" id="bill-items"><thead><tr><th style="min-width:220px">Item Description</th><th style="min-width:110px">Quantity</th><th style="min-width:110px">Unit</th><th style="min-width:130px">Rate (₹)</th><th style="min-width:170px">Amount (₹)</th><th></th></tr></thead><tbody>
          <?php foreach (array_values($formItems) as $index => $item): ?>
            <?php $itemAmount = $item['amount'] ?? $item['line_total'] ?? ''; ?>
            <?php $calculatedAmount = !empty($item['quantity']) ? (float) $item['quantity'] * (float) ($item['rate'] ?? 0) : 0; ?>
            <?php $isManualAmount = empty($item['quantity']) || strtoupper((string) ($item['unit'] ?? '')) === 'L.S.' || abs((float) $itemAmount - $calculatedAmount) > 0.005; ?>
            <tr class="bill-item-row" data-manual="<?= $isManualAmount ? 'true' : 'false' ?>">
              <td><input class="form-control item-description" name="items[<?= $index ?>][description]" maxlength="255" value="<?= esc($item['description'] ?? '') ?>" placeholder="e.g. Doors &amp; Windows" required></td>
              <td><input class="form-control item-quantity" name="items[<?= $index ?>][quantity]" type="number" min="0.001" step="0.001" value="<?= esc($item['quantity'] ?? '') ?>" placeholder="—"></td>
              <td><input class="form-control item-unit" name="items[<?= $index ?>][unit]" list="bill-units" value="<?= esc($item['unit'] ?? '') ?>" placeholder="L.S. / SFT"></td>
              <td><input class="form-control item-rate" name="items[<?= $index ?>][rate]" type="number" min="0" step="0.01" value="<?= esc($item['rate'] ?? '') ?>" placeholder="0.00"></td>
              <td><div class="input-group"><span class="input-group-text">₹</span><input class="form-control item-amount" name="items[<?= $index ?>][amount]" type="number" min="0.01" step="0.01" value="<?= esc($itemAmount) ?>" required><button class="btn btn-outline-secondary item-auto" type="button" title="Calculate quantity × rate">Auto</button></div></td>
              <td><button class="btn btn-outline-danger remove-bill-item" type="button" aria-label="Remove item">&times;</button></td>
            </tr>
          <?php endforeach ?>
        </tbody></table></div>
        <datalist id="bill-units"><?php foreach (['SFT', 'RFT', 'NOS', 'KG', 'SQM', 'CUM', 'L.S.'] as $unit): ?><option value="<?= $unit ?>"><?php endforeach ?></datalist>
      </div>

      <div class="row g-3">
        <div class="col-lg-7">
          <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Notes and payment terms</h2></div><div class="card-body">
            <div class="mb-3"><label class="form-label" for="billNotes">Notes / Remarks</label><textarea id="billNotes" name="notes" class="form-control" rows="3" maxlength="5000"><?= esc(old('notes', $bill['notes'] ?? '')) ?></textarea></div>
            <div><label class="form-label" for="billTerms">Payment Terms</label><textarea id="billTerms" name="payment_terms" class="form-control" rows="2" maxlength="2000"><?= esc(old('payment_terms', $bill['payment_terms'] ?? '')) ?></textarea></div>
          </div></div>
        </div>
        <div class="col-lg-5">
          <div class="card mb-3"><div class="card-header"><h2 class="h5 mb-0">Bill summary</h2></div><div class="card-body">
            <div class="row g-2 align-items-center mb-2"><label class="col-7" for="discountValue">Discount</label><div class="col-5 input-group"><input id="discountValue" name="discount_value" type="number" min="0" step="0.01" class="form-control" value="<?= esc(old('discount_value', $bill['discount_value'] ?? $bill['discount'] ?? '0')) ?>"><select id="discountType" name="discount_type" class="form-select" aria-label="Discount type"><option value="fixed" <?= $discountType === 'fixed' ? 'selected' : '' ?>>₹</option><option value="percentage" <?= $discountType === 'percentage' ? 'selected' : '' ?>>%</option></select></div></div>
            <div class="row g-2 align-items-center mb-2"><label class="col-7" for="additionalCharges">Additional charges</label><div class="col-5 input-group"><span class="input-group-text">₹</span><input id="additionalCharges" name="additional_charges" type="number" min="0" step="0.01" class="form-control" value="<?= esc(old('additional_charges', $bill['additional_charges'] ?? $bill['other_charges'] ?? '0')) ?>"></div></div>
            <div class="form-check mb-2"><input id="gstEnabled" name="gst_enabled" type="checkbox" value="1" class="form-check-input" <?= old('gst_enabled', $bill['gst_enabled'] ?? '0') ? 'checked' : '' ?>><label class="form-check-label" for="gstEnabled">Apply GST</label></div>
            <div class="row g-2 align-items-center mb-2"><label class="col-7" for="gstMode">GST calculation</label><div class="col-5"><select id="gstMode" name="gst_mode" class="form-select"><option value="percentage" <?= $gstMode === 'percentage' ? 'selected' : '' ?>>Rate</option><option value="fixed" <?= $gstMode === 'fixed' ? 'selected' : '' ?>>Fixed</option></select></div></div>
            <div id="gst-rate-wrap" class="row g-2 align-items-center mb-2"><label class="col-7" for="gstRate">GST rate</label><div class="col-5 input-group"><input id="gstRate" name="gst_rate" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= esc(old('gst_rate', $bill['gst_rate'] ?? '0')) ?>"><span class="input-group-text">%</span></div></div>
            <div id="gst-amount-wrap" class="row g-2 align-items-center mb-3"><label class="col-7" for="gstAmount">GST amount</label><div class="col-5 input-group"><span class="input-group-text">₹</span><input id="gstAmount" name="gst_amount" type="number" min="0" step="0.01" class="form-control" value="<?= esc(old('gst_amount', $bill['gst_amount'] ?? '0')) ?>"></div></div>
            <hr>
            <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong>₹<span id="subtotal-preview">0.00</span></strong></div>
            <div class="d-flex justify-content-between mb-2"><span>Discount</span><strong>− ₹<span id="discount-preview">0.00</span></strong></div>
            <div class="d-flex justify-content-between mb-2"><span>Additional charges</span><strong>₹<span id="charges-preview">0.00</span></strong></div>
            <div class="d-flex justify-content-between mb-2"><span>GST</span><strong>₹<span id="gst-preview">0.00</span></strong></div>
            <div class="d-flex justify-content-between fs-5 border-top pt-2"><span>Grand Total</span><strong>₹<span id="total-preview">0.00</span></strong></div>
            <?php if ($editing && (float) ($bill['paid_amount'] ?? 0) > 0): ?><div class="d-flex justify-content-between mt-2"><span>Previously paid</span><strong>₹<?= number_format((float) $bill['paid_amount'], 2) ?></strong></div><?php endif ?>
          </div></div>
        </div>
      </div>
      <div class="d-flex gap-2 mb-4"><button class="btn btn-primary" type="submit"><?= $editing ? 'Save Changes' : 'Save Bill' ?></button><a class="btn btn-outline-secondary" href="<?= site_url($editing ? 'bills/' . $bill['id'] : 'bills') ?>">Cancel</a></div>
    </form>
  </div></div>
</main>
<script>
(() => {
  const form = document.getElementById('bill-form');
  const rows = document.querySelector('#bill-items tbody');
  const money = value => (Number.isFinite(value) ? value : 0).toFixed(2);
  const number = input => Number.parseFloat(input.value) || 0;
  const isLumpSum = row => row.querySelector('.item-unit').value.trim().toUpperCase() === 'L.S.';
  const updateRow = row => {
    const quantity = number(row.querySelector('.item-quantity'));
    const rate = number(row.querySelector('.item-rate'));
    const amount = row.querySelector('.item-amount');
    if (!isLumpSum(row) && quantity > 0 && rate >= 0 && row.dataset.manual !== 'true') {
      amount.value = money(quantity * rate);
    }
    updateSummary();
  };
  const updateSummary = () => {
    const subtotal = [...rows.querySelectorAll('.item-amount')].reduce((sum, input) => sum + number(input), 0);
    const discountValue = number(document.getElementById('discountValue'));
    const discount = document.getElementById('discountType').value === 'percentage' ? subtotal * discountValue / 100 : discountValue;
    const charges = number(document.getElementById('additionalCharges'));
    const gstEnabled = document.getElementById('gstEnabled').checked;
    const gstMode = document.getElementById('gstMode').value;
    const gstRate = gstEnabled && gstMode === 'percentage' ? number(document.getElementById('gstRate')) : 0;
    const gst = !gstEnabled ? 0 : (gstMode === 'fixed' ? number(document.getElementById('gstAmount')) : Math.max(0, subtotal - discount + charges) * gstRate / 100);
    document.getElementById('subtotal-preview').textContent = money(subtotal);
    document.getElementById('discount-preview').textContent = money(discount);
    document.getElementById('charges-preview').textContent = money(charges);
    document.getElementById('gst-preview').textContent = money(gst);
    document.getElementById('total-preview').textContent = money(subtotal - discount + charges + gst);
  };
  const bindRow = row => {
    row.querySelectorAll('.item-quantity, .item-rate, .item-unit').forEach(input => input.addEventListener('input', () => updateRow(row)));
    row.querySelector('.item-amount').addEventListener('input', event => {
      if (!isLumpSum(row)) row.dataset.manual = 'true';
      updateSummary();
    });
    row.querySelector('.item-auto').addEventListener('click', () => {
      row.dataset.manual = 'false';
      updateRow(row);
    });
    row.querySelector('.remove-bill-item').addEventListener('click', () => {
      row.remove();
      renumberRows();
      updateSummary();
    });
  };
  const renumberRows = () => rows.querySelectorAll('.bill-item-row').forEach((row, index) => {
    row.querySelectorAll('[name]').forEach(input => input.name = input.name.replace(/items\[\d+\]/, `items[${index}]`));
  });
  const appendRow = (item = {}, index = rows.querySelectorAll('.bill-item-row').length, manual = false) => {
    const row = document.createElement('tr');
    row.className = 'bill-item-row';
    row.dataset.manual = manual ? 'true' : 'false';
    row.innerHTML = `<td><input class="form-control item-description" name="items[${index}][description]" maxlength="255" placeholder="Item description" value="${item.description || ''}" required></td><td><input class="form-control item-quantity" name="items[${index}][quantity]" type="number" min="0.001" step="0.001" placeholder="—" value="${item.quantity || ''}"></td><td><input class="form-control item-unit" name="items[${index}][unit]" list="bill-units" placeholder="L.S. / SFT" value="${item.unit || ''}"></td><td><input class="form-control item-rate" name="items[${index}][rate]" type="number" min="0" step="0.01" placeholder="0.00" value="${item.rate || ''}"></td><td><div class="input-group"><span class="input-group-text">₹</span><input class="form-control item-amount" name="items[${index}][amount]" type="number" min="0.01" step="0.01" value="${item.amount || ''}" required><button class="btn btn-outline-secondary item-auto" type="button" title="Calculate quantity × rate">Auto</button></div></td><td><button class="btn btn-outline-danger remove-bill-item" type="button" aria-label="Remove item">&times;</button></td>`;
    rows.appendChild(row);
    bindRow(row);
    updateSummary();
    return row;
  };
  document.getElementById('add-bill-item').addEventListener('click', () => {
    appendRow().querySelector('.item-description').focus();
  });
  document.getElementById('load-sample-items').addEventListener('click', () => {
    const hasItemData = [...rows.querySelectorAll('input')].some(input => input.value.trim() !== '');
    if (hasItemData && !confirm('Replace the current items with the sample bill?')) return;
    const sample = [
      {description: 'Doors & Windows and Ventilation', quantity: '88', unit: 'SFT', rate: '210', amount: '25700'},
      {description: 'Elevation & Parapet', unit: 'L.S.', amount: '35000'},
      {description: 'Flooring Sparket Tiles with strutting', quantity: '770', unit: 'SFT', rate: '90', amount: '110000'},
      {description: 'Kitchen Granite & Marble', quantity: '130', unit: 'SFT', amount: '55500'},
      {description: 'Electrical Point with Main Line', unit: 'L.S.', amount: '12500'},
      {description: 'Plumbing Sanitary with Glazed Tiles', unit: 'L.S.', amount: '11500'},
      {description: 'Colour with Putty – G.F.', unit: 'L.S.', amount: '15400'}
    ];
    rows.replaceChildren();
    sample.forEach((item, index) => appendRow(item, index, true));
    updateSummary();
  });
  document.getElementById('billProject').addEventListener('change', event => {
    const selectedProject = event.target.value;
    [...document.getElementById('billSite').options].forEach(option => {
      if (option.value) option.hidden = option.dataset.project !== selectedProject;
    });
    if (document.getElementById('billSite').selectedOptions[0]?.hidden) document.getElementById('billSite').value = '';
  });
  document.getElementById('billClient').addEventListener('change', event => {
    const clientId = event.target.value;
    const projectSelect = document.getElementById('billProject');
    [...projectSelect.options].forEach(option => {
      option.hidden = Boolean(option.value && option.dataset.client !== '0' && option.dataset.client !== clientId);
    });
    if (projectSelect.selectedOptions[0]?.hidden) {
      projectSelect.value = '';
      projectSelect.dispatchEvent(new Event('change'));
    }
  });
  const updateGstFields = () => {
    const fixed = document.getElementById('gstMode').value === 'fixed';
    document.getElementById('gst-rate-wrap').hidden = fixed;
    document.getElementById('gst-amount-wrap').hidden = !fixed;
  };
  document.getElementById('gstMode').addEventListener('change', () => {
    updateGstFields();
    updateSummary();
  });
  rows.querySelectorAll('.bill-item-row').forEach(bindRow);
  document.getElementById('billProject').dispatchEvent(new Event('change'));
  document.getElementById('billClient').dispatchEvent(new Event('change'));
  ['discountValue', 'discountType', 'additionalCharges', 'gstEnabled', 'gstRate', 'gstAmount'].forEach(id => document.getElementById(id).addEventListener('input', updateSummary));
  document.getElementById('gstEnabled').addEventListener('change', updateSummary);
  updateGstFields();
  updateSummary();
})();
</script>
