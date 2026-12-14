<?php
$isEdit = $expense !== null;
$errors = session()->getFlashdata('errors') ?? [];
$selectedProject = old('project_id', $expense['project_id'] ?? '');
$selectedSite = old('site_id', $expense['site_id'] ?? '');
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0"><?= $isEdit ? 'Edit Expense' : 'Create Expense' ?></h1>
      <a class="btn btn-outline-secondary" href="<?= $isEdit ? site_url('expenses/' . $expense['id']) : site_url('expenses') ?>"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      <?php endif ?>
      <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
          <p class="mb-1">Please correct the following issues and submit the form again:</p>
          <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
              <li><?= esc($error) ?></li>
            <?php endforeach ?>
          </ul>
        </div>
      <?php endif ?>
      <div class="card">
        <div class="card-body">
          <form id="expense-form" method="post" enctype="multipart/form-data" action="<?= $isEdit ? site_url('expenses/' . $expense['id'] . '/edit') : site_url('expenses/create') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="expense-title" class="form-label">Expense title <span class="text-danger">*</span></label>
                <input id="expense-title" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" maxlength="150" value="<?= esc(old('title', $expense['title'] ?? '')) ?>" placeholder="e.g. Cement delivery" required>
                <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= esc($errors['title']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-3">
                <label for="expense-reference" class="form-label">Expense reference</label>
                <input id="expense-reference" name="reference_number" class="form-control <?= isset($errors['reference_number']) ? 'is-invalid' : '' ?>" maxlength="50" value="<?= esc(old('reference_number', $expense['reference_number'] ?? $expense['transaction_reference'] ?? '')) ?>" placeholder="Optional reference">
                <?php if (isset($errors['reference_number'])): ?><div class="invalid-feedback"><?= esc($errors['reference_number']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-3">
                <label for="expense-date" class="form-label">Expense date <span class="text-danger">*</span></label>
                <input id="expense-date" type="date" name="expense_date" class="form-control <?= isset($errors['expense_date']) ? 'is-invalid' : '' ?>" value="<?= esc(old('expense_date', $expense['expense_date'] ?? date('Y-m-d'))) ?>" required>
                <?php if (isset($errors['expense_date'])): ?><div class="invalid-feedback"><?= esc($errors['expense_date']) ?></div><?php endif ?>
              </div>

              <div class="col-12 col-md-4">
                <label for="expense-project" class="form-label">Project <span class="text-danger">*</span></label>
                <select id="expense-project" name="project_id" class="form-select <?= isset($errors['project_id']) ? 'is-invalid' : '' ?>" required>
                  <option value="">Select project</option>
                  <?php foreach ($projects as $project): ?>
                    <option value="<?= (int) $project['id'] ?>" <?= (string) $selectedProject === (string) $project['id'] ? 'selected' : '' ?>><?= esc($project['project_code'] . ' — ' . $project['name']) ?></option>
                  <?php endforeach ?>
                </select>
                <?php if (isset($errors['project_id'])): ?><div class="invalid-feedback"><?= esc($errors['project_id']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-4">
                <label for="expense-site" class="form-label">Site <span class="text-secondary">(optional)</span></label>
                <select id="expense-site" name="site_id" class="form-select <?= isset($errors['site_id']) ? 'is-invalid' : '' ?>" data-site-lookup="<?= esc($siteLookupUrl, 'attr') ?>" data-selected-site="<?= esc((string) $selectedSite, 'attr') ?>" <?= $selectedProject === '' ? 'disabled' : '' ?>>
                  <option value="">No site</option>
                  <?php foreach ($sites as $site): ?>
                    <option value="<?= (int) $site['id'] ?>" <?= (string) $selectedSite === (string) $site['id'] ? 'selected' : '' ?>><?= esc($site['name']) ?></option>
                  <?php endforeach ?>
                </select>
                <div id="site-feedback" class="form-text" role="status" aria-live="polite"></div>
                <?php if (isset($errors['site_id'])): ?><div class="invalid-feedback d-block"><?= esc($errors['site_id']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-4">
                <label for="expense-vendor" class="form-label">Vendor <span class="text-secondary">(optional)</span></label>
                <select id="expense-vendor" name="vendor_id" class="form-select <?= isset($errors['vendor_id']) ? 'is-invalid' : '' ?>">
                  <option value="">No vendor</option>
                  <?php foreach ($vendors as $vendor): ?>
                    <option value="<?= (int) $vendor['id'] ?>" <?= (string) old('vendor_id', $expense['vendor_id'] ?? '') === (string) $vendor['id'] ? 'selected' : '' ?>><?= esc($vendor['name']) ?></option>
                  <?php endforeach ?>
                </select>
                <?php if (isset($errors['vendor_id'])): ?><div class="invalid-feedback"><?= esc($errors['vendor_id']) ?></div><?php endif ?>
              </div>

              <div class="col-12 col-md-4">
                <label for="expense-category" class="form-label">Category <span class="text-danger">*</span></label>
                <select id="expense-category" name="category_id" class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                  <option value="">Select category</option>
                  <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (string) old('category_id', $expense['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                  <?php endforeach ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= esc($errors['category_id']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-4">
                <label for="expense-amount" class="form-label">Amount <span class="text-danger">*</span></label>
                <input id="expense-amount" type="number" min="0.01" max="9999999999999" step="0.01" name="amount" class="form-control <?= isset($errors['amount']) ? 'is-invalid' : '' ?>" value="<?= esc(old('amount', $expense['amount'] ?? '')) ?>" placeholder="0.00" required>
                <?php if (isset($errors['amount'])): ?><div class="invalid-feedback"><?= esc($errors['amount']) ?></div><?php endif ?>
              </div>
              <div class="col-6 col-md-2">
                <label for="expense-tax" class="form-label">Tax</label>
                <input id="expense-tax" type="number" min="0" max="9999999999999" step="0.01" name="tax" class="form-control <?= isset($errors['tax']) ? 'is-invalid' : '' ?>" value="<?= esc(old('tax', $expense['tax'] ?? '0.00')) ?>">
                <?php if (isset($errors['tax'])): ?><div class="invalid-feedback"><?= esc($errors['tax']) ?></div><?php endif ?>
              </div>
              <div class="col-6 col-md-2">
                <label for="expense-discount" class="form-label">Discount</label>
                <input id="expense-discount" type="number" min="0" max="9999999999999" step="0.01" name="discount" class="form-control <?= isset($errors['discount']) ? 'is-invalid' : '' ?>" value="<?= esc(old('discount', $expense['discount'] ?? '0.00')) ?>">
                <?php if (isset($errors['discount'])): ?><div class="invalid-feedback"><?= esc($errors['discount']) ?></div><?php endif ?>
              </div>
              <div class="col-12">
                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0">
                  <span class="fw-semibold">Calculated total</span>
                  <output id="expense-total" class="fw-bold fs-5" for="expense-amount expense-tax expense-discount">0.00</output>
                </div>
              </div>
              <div class="col-12 col-md-4">
                <label for="expense-payment-status" class="form-label">Payment status <span class="text-danger">*</span></label>
                <select id="expense-payment-status" name="payment_status" class="form-select <?= isset($errors['payment_status']) ? 'is-invalid' : '' ?>" required>
                  <option value="unpaid" <?= old('payment_status', $expense['payment_status'] ?? 'unpaid') === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                  <option value="paid" <?= old('payment_status', $expense['payment_status'] ?? 'unpaid') === 'paid' ? 'selected' : '' ?>>Paid</option>
                </select>
                <?php if (isset($errors['payment_status'])): ?><div class="invalid-feedback"><?= esc($errors['payment_status']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-4">
                <label for="expense-payment-method" class="form-label">Payment method</label>
                <input id="expense-payment-method" name="payment_method" maxlength="50" class="form-control <?= isset($errors['payment_method']) ? 'is-invalid' : '' ?>" value="<?= esc(old('payment_method', $expense['payment_method'] ?? '')) ?>" placeholder="Cash, bank transfer, cheque...">
                <?php if (isset($errors['payment_method'])): ?><div class="invalid-feedback"><?= esc($errors['payment_method']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-4">
                <label for="expense-receipt" class="form-label">Receipt or supporting document</label>
                <input id="expense-receipt" type="file" name="receipt" class="form-control <?= isset($errors['receipt']) ? 'is-invalid' : '' ?>" accept=".pdf,.jpg,.jpeg,.png,.webp">
                <div class="form-text">PDF or image, up to 5 MB.</div>
                <?php if (isset($errors['receipt'])): ?><div class="invalid-feedback"><?= esc($errors['receipt']) ?></div><?php endif ?>
              </div>
              <div class="col-12">
                <label for="expense-description" class="form-label">Description</label>
                <textarea id="expense-description" name="description" rows="3" maxlength="5000" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" placeholder="Additional details about this expense"><?= esc(old('description', $expense['description'] ?? '')) ?></textarea>
                <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= esc($errors['description']) ?></div><?php endif ?>
              </div>

              <?php if ($isEdit && $attachments !== []): ?>
                <div class="col-12">
                  <fieldset>
                    <legend class="fs-6">Current attachments</legend>
                    <div class="list-group">
                      <?php foreach ($attachments as $attachment): ?>
                        <label class="list-group-item d-flex justify-content-between align-items-center gap-3">
                          <a href="<?= site_url('expenses/attachments/' . $attachment['id'] . '/download') ?>"><?= esc($attachment['original_name']) ?></a>
                          <span class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_attachments[]" value="<?= (int) $attachment['id'] ?>" id="remove-attachment-<?= (int) $attachment['id'] ?>">
                            <span class="form-check-label">Remove</span>
                          </span>
                        </label>
                      <?php endforeach ?>
                    </div>
                    <?php if (isset($errors['remove_attachments'])): ?><div class="text-danger small mt-1"><?= esc($errors['remove_attachments']) ?></div><?php endif ?>
                  </fieldset>
                </div>
              <?php endif ?>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
              <button id="expense-submit" type="submit" class="btn btn-primary"><span class="submit-label"><?= $isEdit ? 'Save changes' : 'Submit expense' ?></span></button>
              <a class="btn btn-outline-secondary" href="<?= $isEdit ? site_url('expenses/' . $expense['id']) : site_url('expenses') ?>">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
  (() => {
    const form = document.getElementById('expense-form');
    const projectSelect = document.getElementById('expense-project');
    const siteSelect = document.getElementById('expense-site');
    const feedback = document.getElementById('site-feedback');
    const submitButton = document.getElementById('expense-submit');
    const lookupBase = siteSelect.dataset.siteLookup;
    const amountInput = document.getElementById('expense-amount');
    const taxInput = document.getElementById('expense-tax');
    const discountInput = document.getElementById('expense-discount');
    const totalOutput = document.getElementById('expense-total');

    const moneyValue = (input) => {
      const value = Number(input.value);
      return Number.isFinite(value) ? value : 0;
    };

    const updateTotal = () => {
      const amount = moneyValue(amountInput);
      const tax = moneyValue(taxInput);
      const discount = moneyValue(discountInput);
      const total = amount + tax - discount;
      totalOutput.textContent = total.toFixed(2);

      if (amount > 0 && discount > amount + tax) {
        discountInput.setCustomValidity('Discount cannot exceed the amount plus tax.');
      } else if (amount > 0 && total <= 0) {
        discountInput.setCustomValidity('Discount cannot make the expense total zero or negative.');
      } else {
        discountInput.setCustomValidity('');
      }
    };

    [amountInput, taxInput, discountInput].forEach((input) => input.addEventListener('input', updateTotal));
    updateTotal();

    const loadSites = async (projectId, preferredSite = '') => {
      siteSelect.replaceChildren(new Option('No site', ''));
      siteSelect.dataset.selectedSite = '';
      if (!projectId) {
        siteSelect.disabled = true;
        feedback.textContent = '';
        return;
      }

      siteSelect.disabled = true;
      feedback.textContent = 'Loading sites...';
      try {
        const response = await fetch(`${lookupBase}/${encodeURIComponent(projectId)}/sites`, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) {
          throw new Error('Unable to load sites.');
        }
        const result = await response.json();
        for (const site of result.sites) {
          const option = new Option(site.name + (site.code ? ` (${site.code})` : ''), site.id);
          option.selected = String(site.id) === String(preferredSite);
          siteSelect.add(option);
        }
        feedback.textContent = '';
      } catch {
        feedback.textContent = 'Sites could not be loaded. Please try selecting the project again.';
      } finally {
        siteSelect.disabled = false;
      }
    };

    projectSelect.addEventListener('change', () => loadSites(projectSelect.value));
    if (projectSelect.value) {
      loadSites(projectSelect.value, siteSelect.dataset.selectedSite);
    } else {
      siteSelect.disabled = true;
    }

    form.addEventListener('submit', () => {
      submitButton.disabled = true;
      submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving...';
    });
  })();
</script>
