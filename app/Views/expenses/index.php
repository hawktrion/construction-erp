<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0">Expenses</h1>
      <a href="<?= site_url('expenses/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Expense</a>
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
      <?php if ($filterErrors !== []): ?>
        <div class="alert alert-warning" role="alert">Some filters are invalid and were not applied.</div>
      <?php endif ?>

      <div class="card mb-3">
        <div class="card-body">
          <form method="get" action="<?= site_url('expenses') ?>" class="row g-3 align-items-end">
            <div class="col-12 col-md-6 col-xl-4">
              <label for="expense-search" class="form-label">Search</label>
              <input id="expense-search" name="search" maxlength="200" class="form-control" value="<?= esc($filters['search']) ?>" placeholder="Expense number, title, project, site, vendor">
            </div>
            <div class="col-6 col-md-3 col-xl-2">
              <label for="date-from" class="form-label">From date</label>
              <input id="date-from" type="date" name="date_from" class="form-control" value="<?= esc($filters['date_from']) ?>">
              <?php if (isset($filterErrors['date_from'])): ?><div class="text-danger small"><?= esc($filterErrors['date_from']) ?></div><?php endif ?>
            </div>
            <div class="col-6 col-md-3 col-xl-2">
              <label for="date-to" class="form-label">To date</label>
              <input id="date-to" type="date" name="date_to" class="form-control" value="<?= esc($filters['date_to']) ?>">
              <?php if (isset($filterErrors['date_to'])): ?><div class="text-danger small"><?= esc($filterErrors['date_to']) ?></div><?php endif ?>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
              <label for="expense-project" class="form-label">Project</label>
              <select id="expense-project" name="project_id" class="form-select">
                <option value="">All projects</option>
                <?php foreach ($projects as $project): ?>
                  <option value="<?= (int) $project['id'] ?>" <?= $filters['project_id'] === (string) $project['id'] ? 'selected' : '' ?>><?= esc($project['name']) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
              <label for="expense-site" class="form-label">Site</label>
              <select id="expense-site" name="site_id" class="form-select">
                <option value="">All sites</option>
                <?php foreach ($sites as $site): ?>
                  <option value="<?= (int) $site['id'] ?>" <?= $filters['site_id'] === (string) $site['id'] ? 'selected' : '' ?>><?= esc($site['project_name'] . ' — ' . $site['name']) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
              <label for="expense-vendor" class="form-label">Vendor</label>
              <select id="expense-vendor" name="vendor_id" class="form-select">
                <option value="">All vendors</option>
                <?php foreach ($vendors as $vendor): ?>
                  <option value="<?= (int) $vendor['id'] ?>" <?= $filters['vendor_id'] === (string) $vendor['id'] ? 'selected' : '' ?>><?= esc($vendor['name']) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
              <label for="expense-category" class="form-label">Category</label>
              <select id="expense-category" name="category_id" class="form-select">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?= (int) $category['id'] ?>" <?= $filters['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
              <label for="expense-payment-status" class="form-label">Payment status</label>
              <select id="expense-payment-status" name="payment_status" class="form-select">
                <option value="">All payment statuses</option>
                <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
              </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
              <label for="expense-approval-status" class="form-label">Approval status</label>
              <select id="expense-approval-status" name="approval_status" class="form-select">
                <option value="">All approval statuses</option>
                <option value="pending" <?= $filters['approval_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $filters['approval_status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $filters['approval_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
              </select>
            </div>
            <div class="col-12 d-flex gap-2">
              <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
              <a class="btn btn-outline-secondary" href="<?= site_url('expenses') ?>">Clear filters</a>
            </div>
          </form>
        </div>
      </div>

      <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <div class="text-secondary"><?= number_format($total) ?> expense<?= $total === 1 ? '' : 's' ?> found</div>
        <div class="fw-semibold">Filtered total: <?= number_format($filteredTotal, 2) ?></div>
      </div>
      <div class="row g-3 mb-3">
        <?php foreach (['projects' => ['title' => 'Project totals', 'label' => 'Project'], 'sites' => ['title' => 'Site totals', 'label' => 'Site'], 'categories' => ['title' => 'Category totals', 'label' => 'Category']] as $summaryKey => $summaryInfo): ?>
          <div class="col-12 col-md-4">
            <details class="card">
              <summary class="card-header fw-semibold"><?= esc($summaryInfo['title']) ?></summary>
              <div class="table-responsive" style="max-height: 16rem">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead><tr><th><?= esc($summaryInfo['label']) ?></th><th class="text-end">Expenses</th><th class="text-end">Total</th></tr></thead>
                  <tbody>
                    <?php foreach ($expenseSummaries[$summaryKey] as $summary): ?>
                      <tr><td><?= esc($summary['group_label']) ?></td><td class="text-end"><?= number_format((int) $summary['expense_count']) ?></td><td class="text-end text-nowrap"><?= number_format((float) $summary['total'], 2) ?></td></tr>
                    <?php endforeach ?>
                    <?php if ($expenseSummaries[$summaryKey] === []): ?><tr><td colspan="3" class="text-center text-secondary py-3">No matching expenses.</td></tr><?php endif ?>
                  </tbody>
                </table>
              </div>
            </details>
          </div>
        <?php endforeach ?>
      </div>
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr><th>Expense #</th><th>Title</th><th>Category</th><th>Date</th><th>Project / Site</th><th>Vendor</th><th class="text-end">Total</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($expenses as $expense): ?>
                <?php
                  $approvalClass = ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'warning'][$expense['approval_status']] ?? 'secondary';
                  $paymentClass = $expense['payment_status'] === 'paid' ? 'success' : 'secondary';
                ?>
                <tr>
                  <td><a href="<?= site_url('expenses/' . $expense['id']) ?>" class="text-decoration-none"><?= esc($expense['expense_number']) ?></a></td>
                  <td><?= esc($expense['title']) ?></td>
                  <td><?= esc($expense['category_name']) ?></td>
                  <td><?= esc($expense['expense_date']) ?></td>
                  <td>
                    <a href="<?= site_url('projects/' . $expense['project_id']) ?>"><?= esc($expense['project_name']) ?></a>
                    <?php if ($expense['site_id']): ?><div class="small text-secondary"><?= esc($expense['site_name']) ?></div><?php endif ?>
                  </td>
                  <td>
                    <?php if ($expense['vendor_id']): ?><a href="<?= site_url('vendors/' . $expense['vendor_id']) ?>"><?= esc($expense['vendor_label']) ?></a><?php else: ?>—<?php endif ?>
                  </td>
                  <td class="text-end text-nowrap"><?= number_format((float) $expense['total_amount'], 2) ?></td>
                  <td class="text-nowrap">
                    <span class="badge text-bg-<?= esc($approvalClass) ?>"><?= esc(ucfirst($expense['approval_status'])) ?></span>
                    <span class="badge text-bg-<?= esc($paymentClass) ?>"><?= esc(ucfirst($expense['payment_status'])) ?></span>
                  </td>
                  <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('expenses/' . $expense['id']) ?>" aria-label="View expense"><i class="bi bi-eye"></i></a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('expenses/' . $expense['id'] . '/edit') ?>" aria-label="Edit expense"><i class="bi bi-pencil"></i></a>
                    <form class="d-inline" method="post" action="<?= site_url('expenses/' . $expense['id'] . '/delete') ?>" onsubmit="return confirm('Delete this expense? Expenses with payment records cannot be deleted.');">
                      <?= csrf_field() ?>
                      <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete expense"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach ?>
              <?php if ($expenses === []): ?>
                <tr><td colspan="9" class="text-center py-5"><i class="bi bi-receipt fs-2 text-secondary d-block mb-2"></i><strong>No expenses found</strong><div class="text-secondary">Adjust your filters or add an expense to get started.</div></td></tr>
              <?php endif ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if ($totalPages > 1): ?>
        <?php
          $firstPage = max(1, $currentPage - 2);
          $lastPage = min($totalPages, $currentPage + 2);
        ?>
        <nav class="mt-3" aria-label="Expense pages">
          <ul class="pagination justify-content-end flex-wrap">
            <?php if ($currentPage > 1): ?>
              <?php $pageQuery = $queryParams; $pageQuery['page'] = $currentPage - 1; ?>
              <li class="page-item"><a class="page-link" href="<?= site_url('expenses') ?>?<?= esc(http_build_query($pageQuery)) ?>">Previous</a></li>
            <?php endif ?>
            <?php for ($pageNumber = $firstPage; $pageNumber <= $lastPage; $pageNumber++): ?>
              <?php $pageQuery = $queryParams; $pageQuery['page'] = $pageNumber; ?>
              <li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>">
                <a class="page-link" href="<?= site_url('expenses') ?>?<?= esc(http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a>
              </li>
            <?php endfor ?>
            <?php if ($currentPage < $totalPages): ?>
              <?php $pageQuery = $queryParams; $pageQuery['page'] = $currentPage + 1; ?>
              <li class="page-item"><a class="page-link" href="<?= site_url('expenses') ?>?<?= esc(http_build_query($pageQuery)) ?>">Next</a></li>
            <?php endif ?>
          </ul>
        </nav>
      <?php endif ?>
    </div>
  </div>
</main>
