<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <a href="<?= site_url('expenses') ?>" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Expenses</a>
        <h1 class="fs-3 mb-0 mt-1"><?= esc($expense['title']) ?></h1>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('expenses/' . $expense['id'] . '/edit') ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="post" action="<?= site_url('expenses/' . $expense['id'] . '/delete') ?>" onsubmit="return confirm('Delete this expense? Expenses with payment records cannot be deleted.');">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline-danger" <?= $hasPayments ? 'disabled title="Payment records prevent deletion"' : '' ?>><i class="bi bi-trash me-1"></i>Delete</button>
        </form>
      </div>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      <?php endif ?>
      <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      <?php endif ?>

      <div class="row g-3">
        <div class="col-12 col-lg-8">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h2 class="card-title fs-5 mb-0">Expense details</h2>
              <span class="text-secondary"><?= esc($expense['expense_number']) ?></span>
            </div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= esc($expense['category_name']) ?></dd>
                <dt class="col-sm-4">Date</dt><dd class="col-sm-8"><?= esc($expense['expense_date']) ?></dd>
                <dt class="col-sm-4">Project</dt><dd class="col-sm-8"><a href="<?= site_url('projects/' . $expense['project_id']) ?>"><?= esc($expense['project_name']) ?></a></dd>
                <dt class="col-sm-4">Site</dt><dd class="col-sm-8"><?php if ($expense['site_id']): ?><a href="<?= site_url('sites/' . $expense['site_id']) ?>"><?= esc($expense['site_name']) ?></a><?php else: ?>—<?php endif ?></dd>
                <dt class="col-sm-4">Vendor</dt><dd class="col-sm-8"><?php if ($expense['vendor_id']): ?><a href="<?= site_url('vendors/' . $expense['vendor_id']) ?>"><?= esc($expense['vendor_label']) ?></a><?php else: ?><?= esc($expense['vendor_name'] ?: '—') ?><?php endif ?></dd>
                <dt class="col-sm-4">Description</dt><dd class="col-sm-8"><?= nl2br(esc($expense['description'] ?: '—')) ?></dd>
                <dt class="col-sm-4">Payment method</dt><dd class="col-sm-8"><?= esc($expense['payment_method'] ?: '—') ?></dd>
                <dt class="col-sm-4">Payment reference</dt><dd class="col-sm-8"><?= esc($expense['reference_number'] ?: $expense['transaction_reference'] ?: '—') ?></dd>
                <dt class="col-sm-4">Payment status</dt><dd class="col-sm-8"><span class="badge text-bg-<?= $expense['payment_status'] === 'paid' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($expense['payment_status'])) ?></span></dd>
                <dt class="col-sm-4">Approval status</dt><dd class="col-sm-8"><span class="badge text-bg-<?= ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'][$expense['approval_status']] ?? 'secondary' ?>"><?= esc(ucfirst($expense['approval_status'])) ?></span></dd>
                <dt class="col-sm-4">Created by</dt><dd class="col-sm-8"><?= esc($expense['created_by_name'] ?: '—') ?></dd>
                <?php if ($expense['approved_by_name']): ?><dt class="col-sm-4">Reviewed by</dt><dd class="col-sm-8"><?= esc($expense['approved_by_name']) ?></dd><?php endif ?>
              </dl>
            </div>
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="card">
            <div class="card-header"><h2 class="card-title fs-5 mb-0">Amount summary</h2></div>
            <div class="card-body">
              <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span><?= number_format((float) $expense['subtotal'], 2) ?></span></div>
              <div class="d-flex justify-content-between mb-2"><span>Tax</span><span><?= number_format((float) $expense['tax'], 2) ?></span></div>
              <div class="d-flex justify-content-between mb-2"><span>Discount</span><span>−<?= number_format((float) $expense['discount'], 2) ?></span></div>
              <hr>
              <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span><?= number_format((float) $expense['total_amount'], 2) ?></span></div>
            </div>
          </div>
          <?php if ($expense['approval_status'] === 'pending'): ?>
            <div class="card mt-3">
              <div class="card-header"><h2 class="card-title fs-5 mb-0">Approval</h2></div>
              <div class="card-body d-flex gap-2">
                <form method="post" action="<?= site_url('expenses/' . $expense['id'] . '/approval') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="approved"><button class="btn btn-success" type="submit">Approve</button></form>
                <form method="post" action="<?= site_url('expenses/' . $expense['id'] . '/approval') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="rejected"><button class="btn btn-outline-danger" type="submit">Reject</button></form>
              </div>
            </div>
          <?php endif ?>
        </div>
        <?php if ($payments !== []): ?>
          <div class="col-12">
            <div class="card">
              <div class="card-header"><h2 class="card-title fs-5 mb-0">Payment records</h2></div>
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead><tr><th>Reference</th><th>Date</th><th>Method</th><th>Transaction reference</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($payments as $payment): ?>
                      <tr>
                        <td><?= esc($payment['payment_reference']) ?></td>
                        <td><?= esc($payment['payment_date']) ?></td>
                        <td><?= esc($payment['payment_method']) ?></td>
                        <td><?= esc($payment['transaction_reference'] ?: '—') ?></td>
                        <td class="text-end"><?= number_format((float) $payment['amount'], 2) ?></td>
                        <td><?= esc(ucfirst($payment['status'])) ?></td>
                      </tr>
                    <?php endforeach ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endif ?>
        <div class="col-12">
          <div class="card">
            <div class="card-header"><h2 class="card-title fs-5 mb-0">Attachments</h2></div>
            <div class="card-body">
              <?php if ($attachments === []): ?>
                <p class="text-secondary mb-0">No supporting documents have been uploaded.</p>
              <?php else: ?>
                <div class="list-group">
                  <?php foreach ($attachments as $attachment): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= site_url('expenses/attachments/' . $attachment['id'] . '/download') ?>">
                      <span><i class="bi bi-paperclip me-2"></i><?= esc($attachment['original_name']) ?></span>
                      <span class="small text-secondary"><?= number_format(((int) $attachment['file_size']) / 1024, 1) ?> KB</span>
                    </a>
                  <?php endforeach ?>
                </div>
              <?php endif ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
