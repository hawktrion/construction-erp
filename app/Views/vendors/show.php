<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h1 class="fs-3 mb-0"><?= esc($vendor['name']) ?></h1>
        <div class="text-body-secondary">Vendor details</div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= site_url('vendors') ?>">Back to vendors</a>
        <a class="btn btn-primary" href="<?= site_url('vendors/' . $vendor['id'] . '/edit') ?>">Edit vendor</a>
      </div>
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
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif ?>

      <div class="row g-3">
        <div class="col-12 col-lg-6">
          <section class="card h-100">
            <div class="card-header"><h2 class="h5 mb-0">Contact information</h2></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Vendor name</dt><dd class="col-sm-8"><?= esc($vendor['name']) ?></dd>
                <dt class="col-sm-4">Contact person</dt><dd class="col-sm-8"><?= esc($vendor['contact_name'] ?: '—') ?></dd>
                <dt class="col-sm-4">Phone</dt><dd class="col-sm-8"><?= esc($vendor['phone'] ?: '—') ?></dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8 text-break"><?= esc($vendor['email'] ?: '—') ?></dd>
                <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= nl2br(esc($vendor['address'] ?: '—')) ?></dd>
              </dl>
            </div>
          </section>
        </div>
        <div class="col-12 col-lg-6">
          <section class="card h-100">
            <div class="card-header"><h2 class="h5 mb-0">Business information</h2></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= esc($vendor['category'] ?: '—') ?></dd>
                <dt class="col-sm-4">GSTIN / tax ID</dt><dd class="col-sm-8"><?= esc($vendor['gst_number'] ?: '—') ?></dd>
                <dt class="col-sm-4">Bank details</dt><dd class="col-sm-8"><?= nl2br(esc($vendor['bank_details'] ?: '—')) ?></dd>
                <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?= nl2br(esc($vendor['notes'] ?: '—')) ?></dd>
              </dl>
            </div>
          </section>
        </div>
        <div class="col-12">
          <section class="card">
            <div class="card-header"><h2 class="h5 mb-0">Related expenses</h2></div>
            <?php if ($expenses): ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead><tr><th>Expense</th><th>Date</th><th>Project</th><th>Site</th><th class="text-end">Total</th><th>Approval</th><th>Payment</th></tr></thead>
                  <tbody>
                    <?php foreach ($expenses as $expense): ?>
                      <tr>
                        <td><a href="<?= site_url('expenses/' . $expense['id']) ?>"><?= esc($expense['title']) ?></a></td>
                        <td><?= esc($expense['expense_date']) ?></td>
                        <td><?= esc($expense['project_name']) ?></td>
                        <td><?= esc($expense['site_name'] ?: '—') ?></td>
                        <td class="text-end"><?= esc(number_format((float) $expense['total_amount'], 2)) ?></td>
                        <td><?= esc(ucfirst($expense['approval_status'])) ?></td>
                        <td><?= esc(ucfirst($expense['payment_status'])) ?></td>
                      </tr>
                    <?php endforeach ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="card-body text-body-secondary">No expenses are linked to this vendor.</div>
            <?php endif ?>
          </section>
        </div>
        <div class="col-12">
          <section class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h2 class="h5 mb-0">Related bills</h2>
              <a class="btn btn-sm btn-outline-primary" href="<?= site_url('bills') ?>">View all bills</a>
            </div>
            <?php if ($bills): ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead><tr><th>Bill number</th><th>Date</th><th>Project</th><th>Site</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($bills as $bill): ?>
                      <tr>
                        <td><?= esc($bill['bill_number']) ?></td>
                        <td><?= esc($bill['bill_date'] ?: '—') ?></td>
                        <td><?= esc($bill['project_name'] ?: '—') ?></td>
                        <td><?= esc($bill['site_name'] ?: '—') ?></td>
                        <td class="text-end"><?= esc(number_format((float) $bill['total'], 2)) ?></td>
                        <td><span class="badge text-bg-secondary"><?= esc(ucwords(str_replace('_', ' ', (string) $bill['status']))) ?></span></td>
                      </tr>
                    <?php endforeach ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="card-body text-body-secondary">No bills are linked to this vendor.</div>
            <?php endif ?>
          </section>
        </div>
        <div class="col-12">
          <section class="card">
            <div class="card-header"><h2 class="h5 mb-0">Vendor advances</h2></div>
            <?php if ($advances): ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead><tr><th>Reference</th><th>Date</th><th>Payment method</th><th class="text-end">Amount</th><th class="text-end">Remaining</th></tr></thead>
                  <tbody>
                    <?php foreach ($advances as $advance): ?>
                      <tr>
                        <td><?= esc($advance['advance_reference']) ?></td>
                        <td><?= esc($advance['advance_date'] ?: '—') ?></td>
                        <td><?= esc($advance['payment_method'] ?: '—') ?></td>
                        <td class="text-end"><?= esc(number_format((float) $advance['amount'], 2)) ?></td>
                        <td class="text-end"><?= esc(number_format((float) $advance['remaining_amount'], 2)) ?></td>
                      </tr>
                    <?php endforeach ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="card-body text-body-secondary">No advances are linked to this vendor.</div>
            <?php endif ?>
          </section>
        </div>
      </div>
    </div>
  </div>
</main>
