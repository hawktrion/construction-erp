<main class="app-main">
  <div class="app-content-header"><div class="container-fluid"><div class="d-flex justify-content-between align-items-center"><h1 class="fs-3 mb-0">Bills</h1><a href="<?= site_url('bills/create') ?>" class="btn btn-primary">New Bill</a></div></div></div>
  <div class="app-content"><div class="container-fluid">
    <?php if ($message = session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc($message) ?></div><?php endif ?>
    <?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($message) ?></div><?php endif ?>
    <div class="card mb-3"><div class="card-body"><form method="get" action="<?= site_url('bills') ?>" class="row g-2">
      <div class="col-md-4"><label class="form-label" for="billSearch">Search</label><input id="billSearch" name="q" class="form-control" value="<?= esc($search) ?>" placeholder="Bill, client or project"></div>
      <div class="col-md-3"><label class="form-label" for="billStatus">Status</label><select id="billStatus" name="status" class="form-select"><option value="">All statuses</option><?php foreach (['draft', 'unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'] as $option): ?><option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $option))) ?></option><?php endforeach ?></select></div>
      <div class="col-md-3"><label class="form-label" for="billProject">Project</label><select id="billProject" name="project_id" class="form-select"><option value="">All projects</option><?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= $projectId === (int) $project['id'] ? 'selected' : '' ?>><?= esc($project['name']) ?></option><?php endforeach ?></select></div>
      <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100">Filter</button></div>
      <div class="col-md-1 d-flex align-items-end"><a class="btn btn-outline-secondary w-100" href="<?= site_url('bills') ?>">Clear</a></div>
    </form></div></div>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Bill</th><th>Client</th><th>Project</th><th class="text-end">Total</th><th class="text-end">Outstanding</th><th>Status</th><th>Due</th><th class="text-end">Actions</th></tr></thead><tbody>
      <?php foreach ($bills as $bill): ?>
        <?php $billStatus = $bill['display_status']; ?>
        <tr><td><a href="<?= site_url('bills/' . $bill['id']) ?>"><?= esc($bill['bill_number']) ?></a></td><td><?= esc($bill['client_name'] ?: '—') ?></td><td><?= esc($bill['project_name']) ?></td><td class="text-end">₹<?= number_format((float) $bill['total'], 2) ?></td><td class="text-end">₹<?= number_format(max(0, (float) $bill['total'] - (float) $bill['ledger_paid_amount']), 2) ?></td><td><span class="badge text-bg-<?= in_array($billStatus, ['paid'], true) ? 'success' : (in_array($billStatus, ['overdue', 'cancelled'], true) ? 'danger' : ($billStatus === 'draft' ? 'secondary' : 'warning')) ?>"><?= esc(ucwords(str_replace('_', ' ', $billStatus))) ?></span></td><td><?= esc($bill['due_date'] ?: '—') ?></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('bills/' . $bill['id']) ?>">View</a><?php if (!in_array($billStatus, ['paid', 'cancelled'], true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('bills/' . $bill['id'] . '/edit') ?>">Edit</a><?php endif ?><form class="d-inline" method="post" action="<?= site_url('bills/' . $bill['id'] . '/delete') ?>" onsubmit="return confirm('Delete this bill? This cannot be undone.');"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
      <?php endforeach ?>
      <?php if (!$bills): ?><tr><td colspan="8" class="text-center py-4">No bills found.</td></tr><?php endif ?>
    </tbody></table></div>
      <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="text-body-secondary small">Showing <?= count($bills) ?> of <?= number_format($total) ?> bill(s)</span>
        <?php if ($totalPages > 1): ?>
          <?php $firstPage = max(1, $currentPage - 2); $lastPage = min($totalPages, $currentPage + 2); ?>
          <nav aria-label="Bill pages"><ul class="pagination mb-0">
            <?php if ($currentPage > 1): ?><?php $pageQuery = $queryParams; $pageQuery['page'] = $currentPage - 1; ?><li class="page-item"><a class="page-link" href="<?= site_url('bills') ?>?<?= esc(http_build_query($pageQuery)) ?>">Previous</a></li><?php endif ?>
            <?php for ($pageNumber = $firstPage; $pageNumber <= $lastPage; $pageNumber++): ?><?php $pageQuery = $queryParams; $pageQuery['page'] = $pageNumber; ?><li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>"><a class="page-link" href="<?= site_url('bills') ?>?<?= esc(http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a></li><?php endfor ?>
            <?php if ($currentPage < $totalPages): ?><?php $pageQuery = $queryParams; $pageQuery['page'] = $currentPage + 1; ?><li class="page-item"><a class="page-link" href="<?= site_url('bills') ?>?<?= esc(http_build_query($pageQuery)) ?>">Next</a></li><?php endif ?>
          </ul></nav>
        <?php endif ?>
      </div>
    </div>
  </div></div>
</main>
