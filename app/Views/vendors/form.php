<?php
$editing = !empty($vendor);
$errors = session()->getFlashdata('errors') ?? [];
$value = static function (string $field) use ($editing, $vendor): string {
    $oldValue = old($field);
    if ($editing && ($oldValue === null || trim((string) $oldValue) === '')) {
        return (string) ($vendor[$field] ?? '');
    }

    return (string) ($oldValue ?? $vendor[$field] ?? '');
};
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0"><?= $editing ? 'Edit' : 'Add' ?> Vendor</h1>
      <a class="btn btn-outline-secondary" href="<?= site_url($editing ? 'vendors/' . $vendor['id'] : 'vendors') ?>">Back to <?= $editing ? 'vendor' : 'vendors' ?></a>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
      <?php endif ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">Please correct the highlighted fields and try again.</div>
      <?php endif ?>
      <div class="card">
        <div class="card-body">
          <form method="post" action="<?= site_url($editing ? 'vendors/' . $vendor['id'] . '/edit' : 'vendors/create') ?>" class="js-vendor-form">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="vendorName" class="form-label">Vendor name <span class="text-danger" aria-hidden="true">*</span></label>
                <input id="vendorName" name="name" class="form-control<?= $invalid('name') ?>" value="<?= esc($value('name')) ?>" maxlength="100" placeholder="Enter vendor or company name" required aria-required="true" <?= isset($errors['name']) ? 'aria-describedby="nameError"' : '' ?>>
                <?php if (isset($errors['name'])): ?><div id="nameError" class="invalid-feedback"><?= esc($errors['name']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="contactName" class="form-label">Contact person</label>
                <input id="contactName" name="contact_name" class="form-control<?= $invalid('contact_name') ?>" value="<?= esc($value('contact_name')) ?>" maxlength="150" placeholder="Primary contact name" autocomplete="name">
                <?php if (isset($errors['contact_name'])): ?><div class="invalid-feedback"><?= esc($errors['contact_name']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="vendorPhone" class="form-label">Phone</label>
                <input id="vendorPhone" name="phone" type="tel" class="form-control<?= $invalid('phone') ?>" value="<?= esc($value('phone')) ?>" maxlength="30" pattern="\+?[0-9](?:[\s\(\)\.\-]*[0-9]){6,14}" title="Enter a valid phone number." placeholder="+91 98765 43210" autocomplete="tel">
                <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= esc($errors['phone']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="vendorEmail" class="form-label">Email</label>
                <input id="vendorEmail" name="email" type="email" class="form-control<?= $invalid('email') ?>" value="<?= esc($value('email')) ?>" maxlength="150" placeholder="name@example.com" autocomplete="email">
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= esc($errors['email']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="vendorCategory" class="form-label">Category</label>
                <input id="vendorCategory" name="category" class="form-control<?= $invalid('category') ?>" value="<?= esc($value('category')) ?>" maxlength="100" placeholder="e.g. Materials, Equipment">
                <?php if (isset($errors['category'])): ?><div class="invalid-feedback"><?= esc($errors['category']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="vendorGst" class="form-label">GSTIN / tax identification</label>
                <input id="vendorGst" name="gst_number" class="form-control<?= $invalid('gst_number') ?>" value="<?= esc($value('gst_number')) ?>" maxlength="50" pattern="[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z][1-9A-Za-z]Z[0-9A-Za-z]" title="Enter a valid 15-character GSTIN." placeholder="15-character GSTIN" autocomplete="off">
                <?php if (isset($errors['gst_number'])): ?><div class="invalid-feedback"><?= esc($errors['gst_number']) ?></div><?php else: ?><div class="form-text">For GSTIN, enter the 15-character registration number.</div><?php endif ?>
              </div>
              <div class="col-12">
                <label for="vendorAddress" class="form-label">Address</label>
                <textarea id="vendorAddress" name="address" class="form-control<?= $invalid('address') ?>" rows="3" placeholder="Business address"><?= esc($value('address')) ?></textarea>
                <?php if (isset($errors['address'])): ?><div class="invalid-feedback"><?= esc($errors['address']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="vendorBankDetails" class="form-label">Bank details</label>
                <textarea id="vendorBankDetails" name="bank_details" class="form-control<?= $invalid('bank_details') ?>" rows="3" placeholder="Account and payment details"><?= esc($value('bank_details')) ?></textarea>
                <?php if (isset($errors['bank_details'])): ?><div class="invalid-feedback"><?= esc($errors['bank_details']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="vendorNotes" class="form-label">Notes</label>
                <textarea id="vendorNotes" name="notes" class="form-control<?= $invalid('notes') ?>" rows="3" placeholder="Additional vendor information"><?= esc($value('notes')) ?></textarea>
                <?php if (isset($errors['notes'])): ?><div class="invalid-feedback"><?= esc($errors['notes']) ?></div><?php endif ?>
              </div>
            </div>
            <div class="mt-4 d-flex flex-wrap gap-2">
              <button class="btn btn-primary js-vendor-submit" type="submit">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                <span class="js-vendor-submit-label"><?= $editing ? 'Save changes' : 'Create vendor' ?></span>
              </button>
              <a class="btn btn-outline-secondary" href="<?= site_url($editing ? 'vendors/' . $vendor['id'] : 'vendors') ?>">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
  document.querySelector('.js-vendor-form')?.addEventListener('submit', function () {
    const button = this.querySelector('.js-vendor-submit');
    if (!button) return;
    button.disabled = true;
    button.querySelector('.spinner-border')?.classList.remove('d-none');
    button.querySelector('.js-vendor-submit-label').textContent = 'Saving...';
  });
</script>
