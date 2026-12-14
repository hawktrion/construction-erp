<?php
$editing = !empty($client);
$errors = session()->getFlashdata('errors') ?? [];
$value = static function (string $field) use ($editing, $client): string {
    $oldValue = old($field);
    if ($editing && $field !== 'name' && ($oldValue === null || trim((string) $oldValue) === '')) {
        return (string) ($client[$field] ?? '');
    }

    return (string) ($oldValue ?? $client[$field] ?? '');
};
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0"><?= $editing ? 'Edit' : 'Add' ?> Client</h1>
      <a class="btn btn-outline-secondary" href="<?= site_url($editing ? 'clients/' . $client['id'] : 'clients') ?>">Back to <?= $editing ? 'client' : 'clients' ?></a>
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
          <form method="post" action="<?= site_url($editing ? 'clients/' . $client['id'] . '/edit' : 'clients/create') ?>" class="js-client-form">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="clientName" class="form-label">Client name <span class="text-danger" aria-hidden="true">*</span></label>
                <input id="clientName" name="name" class="form-control<?= $invalid('name') ?>" value="<?= esc($value('name')) ?>" maxlength="150" placeholder="Enter client or company name" required aria-required="true" aria-describedby="<?= isset($errors['name']) ? 'nameError' : 'nameHelp' ?>">
                <?php if (isset($errors['name'])): ?><div id="nameError" class="invalid-feedback"><?= esc($errors['name']) ?></div><?php else: ?><div id="nameHelp" class="form-text">Required</div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="contactPerson" class="form-label">Contact person</label>
                <input id="contactPerson" name="contact_person" class="form-control<?= $invalid('contact_person') ?>" value="<?= esc($value('contact_person')) ?>" maxlength="150" placeholder="Primary contact name">
                <?php if (isset($errors['contact_person'])): ?><div class="invalid-feedback"><?= esc($errors['contact_person']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="clientPhone" class="form-label">Phone <span class="text-danger" aria-hidden="true">*</span></label>
                <input id="clientPhone" name="phone" type="tel" class="form-control<?= $invalid('phone') ?>" value="<?= esc($value('phone')) ?>" maxlength="30" placeholder="+1 555 123 4567" autocomplete="tel" aria-describedby="<?= isset($errors['phone']) ? 'phoneError' : 'phoneHelp' ?>">
                <?php if (isset($errors['phone'])): ?><div id="phoneError" class="invalid-feedback"><?= esc($errors['phone']) ?></div><?php else: ?><div id="phoneHelp" class="form-text">Provide a phone number or email address.</div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="clientEmail" class="form-label">Email <span class="text-danger" aria-hidden="true">*</span></label>
                <input id="clientEmail" name="email" type="email" class="form-control<?= $invalid('email') ?>" value="<?= esc($value('email')) ?>" maxlength="150" placeholder="name@example.com" autocomplete="email" aria-describedby="<?= isset($errors['email']) ? 'emailError' : 'emailHelp' ?>">
                <?php if (isset($errors['email'])): ?><div id="emailError" class="invalid-feedback"><?= esc($errors['email']) ?></div><?php else: ?><div id="emailHelp" class="form-text">Provide an email address or phone number.</div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="gstNumber" class="form-label">GST number</label>
                <input id="gstNumber" name="gst_number" class="form-control<?= $invalid('gst_number') ?>" value="<?= esc($value('gst_number')) ?>" maxlength="50" placeholder="GST registration number">
                <?php if (isset($errors['gst_number'])): ?><div class="invalid-feedback"><?= esc($errors['gst_number']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="billingAddress" class="form-label">Billing address</label>
                <textarea id="billingAddress" name="billing_address" class="form-control<?= $invalid('billing_address') ?>" rows="3" placeholder="Billing address"><?= esc($value('billing_address')) ?></textarea>
                <?php if (isset($errors['billing_address'])): ?><div class="invalid-feedback"><?= esc($errors['billing_address']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="siteAddress" class="form-label">Site address</label>
                <textarea id="siteAddress" name="site_address" class="form-control<?= $invalid('site_address') ?>" rows="3" placeholder="Default project or site address"><?= esc($value('site_address')) ?></textarea>
                <?php if (isset($errors['site_address'])): ?><div class="invalid-feedback"><?= esc($errors['site_address']) ?></div><?php endif ?>
              </div>
              <div class="col-12">
                <label for="clientNotes" class="form-label">Notes</label>
                <textarea id="clientNotes" name="notes" class="form-control<?= $invalid('notes') ?>" rows="3" placeholder="Additional client information"><?= esc($value('notes')) ?></textarea>
                <?php if (isset($errors['notes'])): ?><div class="invalid-feedback"><?= esc($errors['notes']) ?></div><?php endif ?>
              </div>
            </div>
            <div class="mt-4 d-flex flex-wrap gap-2">
              <button class="btn btn-primary js-client-submit" type="submit">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                <span class="js-client-submit-label"><?= $editing ? 'Save changes' : 'Create client' ?></span>
              </button>
              <a class="btn btn-outline-secondary" href="<?= site_url($editing ? 'clients/' . $client['id'] : 'clients') ?>">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
  const clientPhone = document.getElementById('clientPhone');
  const clientEmail = document.getElementById('clientEmail');
  const syncClientContactValidity = () => {
    clientPhone.setCustomValidity(
      clientPhone.value.trim() === '' && clientEmail.value.trim() === ''
        ? 'Provide a phone number or email address.'
        : ''
    );
  };
  clientPhone.addEventListener('input', syncClientContactValidity);
  clientEmail.addEventListener('input', syncClientContactValidity);
  syncClientContactValidity();

  document.querySelector('.js-client-form')?.addEventListener('submit', function () {
    const button = this.querySelector('.js-client-submit');
    if (!button) return;
    button.disabled = true;
    button.querySelector('.spinner-border')?.classList.remove('d-none');
    button.querySelector('.js-client-submit-label').textContent = 'Saving...';
  });
</script>
