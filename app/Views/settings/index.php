<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <h1 class="fs-3 mb-0">Company Settings</h1>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif ?>
      <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= esc($message) ?></div>
      <?php endif ?>
      <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger"><ul class="mb-0">
          <?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?>
        </ul></div>
      <?php endif ?>
      <div class="card">
        <div class="card-body">
          <form method="post" action="<?= site_url('settings') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="companyName">Company Name</label>
                <input id="companyName" name="setting_company_name" maxlength="150" class="form-control" value="<?= esc(old('setting_company_name', $settings['company_name'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="currency">Currency</label>
                <input id="currency" name="setting_currency" maxlength="10" class="form-control" value="<?= esc(old('setting_currency', $settings['currency'] ?? 'INR')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="companyPhone">Phone</label>
                <input id="companyPhone" name="setting_company_phone" maxlength="30" class="form-control" value="<?= esc(old('setting_company_phone', $settings['company_phone'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="companyEmail">Email</label>
                <input id="companyEmail" name="setting_company_email" type="email" maxlength="150" class="form-control" value="<?= esc(old('setting_company_email', $settings['company_email'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="gstDetails">GST Details</label>
                <textarea id="gstDetails" name="setting_gst_details" maxlength="1000" class="form-control"><?= esc(old('setting_gst_details', $settings['gst_details'] ?? '')) ?></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="companyAddress">Address</label>
                <textarea id="companyAddress" name="setting_company_address" maxlength="2000" class="form-control"><?= esc(old('setting_company_address', $settings['company_address'] ?? '')) ?></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="companyLogo">Company Logo (PNG or JPEG, up to 2 MB)</label>
                <input id="companyLogo" name="setting_company_logo" type="file" accept="image/png,image/jpeg" class="form-control">
                <?php if (!empty($settings['company_logo'])): ?><div class="form-text">A company logo is currently configured. Upload a new image to replace it.</div><?php endif ?>
              </div>
            </div>
            <div class="mt-4"><button class="btn btn-primary" type="submit">Save Settings</button></div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
