<main class="app-main">
  <div class="app-content-header"><div class="container-fluid"><div class="d-flex justify-content-between align-items-center"><h1 class="mb-0 fs-3">Dashboard</h1><span class="text-secondary"><?= esc(session()->get('user_name')) ?></span></div></div></div>
  <div class="app-content"><div class="container-fluid">
    <div class="row g-3">
      <div class="col-sm-6 col-xl-3"><div class="card border-start border-primary border-4"><div class="card-body"><div class="text-secondary">Active Projects</div><div class="fs-3 fw-semibold"><?= (int) $totalProjects ?></div></div></div></div>
      <div class="col-sm-6 col-xl-3"><div class="card border-start border-success border-4"><div class="card-body"><div class="text-secondary">Active Sites</div><div class="fs-3 fw-semibold"><?= (int) $activeSites ?></div></div></div></div>
      <div class="col-sm-6 col-xl-3"><div class="card border-start border-warning border-4"><div class="card-body"><div class="text-secondary">Pending Bills</div><div class="fs-3 fw-semibold"><?= number_format((float) $pendingBills, 2) ?></div></div></div></div>
      <div class="col-sm-6 col-xl-3"><div class="card border-start border-danger border-4"><div class="card-body"><div class="text-secondary">Pending Expenses</div><div class="fs-3 fw-semibold"><?= number_format((float) $pendingExpenses, 2) ?></div></div></div></div>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-lg-7"><div class="card h-100"><div class="card-header"><h2 class="card-title fs-5 mb-0">Recent Bills</h2></div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Bill</th><th>Vendor</th><th>Total</th><th>Status</th></tr></thead>      <tbody>
        <?php foreach ($recentBills as $bill): ?><tr><td><?= esc($bill['bill_number']) ?></td><td><?= esc($bill['vendor_name']) ?></td><td><?= number_format((float) $bill['total'], 2) ?></td><td><?= esc(str_replace('_', ' ', $bill['status'])) ?></td></tr><?php endforeach ?>
        <?php if ($recentBills === []): ?><tr><td colspan="4" class="text-center text-secondary py-4">No bills recorded yet.</td></tr><?php endif ?>
      </tbody></table></div></div></div>
      <div class="col-lg-5"><div class="card h-100"><div class="card-header"><h2 class="card-title fs-5 mb-0">Project Budget vs Actual</h2></div><div class="card-body"><?php foreach ($projectTotals as $project): ?><div class="mb-3"><div class="d-flex justify-content-between"><span><?= esc($project['name']) ?></span><small><?= number_format((float) $project['actual_cost'], 2) ?> / <?= number_format((float) $project['budget'], 2) ?></small></div><div class="progress"><div class="progress-bar" style="width:<?= min(100, (float) $project['budget'] > 0 ? ((float) $project['actual_cost'] / (float) $project['budget']) * 100 : 0) ?>%"></div></div></div><?php endforeach ?></div></div></div>
    </div>

    <div class="card mt-3"><div class="card-header"><h2 class="card-title fs-5 mb-0">Recent Expenses</h2></div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Date</th><th>Project</th><th>Amount</th><th>Approval</th></tr></thead><tbody><?php foreach ($recentExpenses as $expense): ?><tr><td><?= esc($expense['expense_date']) ?></td><td><?= esc($expense['project_name']) ?></td><td><?= number_format((float) $expense['total_amount'], 2) ?></td><td><?= esc($expense['approval_status']) ?></td></tr><?php endforeach ?><?php if ($recentExpenses === []): ?><tr><td colspan="4" class="text-center text-secondary py-4">No expenses recorded yet.</td></tr><?php endif ?></tbody></table></div></div>
  </div></div>
</main>