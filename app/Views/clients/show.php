<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0"><?= esc($client['name']) ?></h1>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="<?= site_url('clients') ?>">Back to clients</a>
        <a class="btn btn-primary" href="<?= site_url('clients/' . $client['id'] . '/edit') ?>">Edit client</a>
      </div>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('success')): ?><div class="alert alert-success" role="alert"><?= esc($message) ?></div><?php endif ?>
      <?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger" role="alert"><?= esc($message) ?></div><?php endif ?>

      <div class="card mb-4">
        <div class="card-header"><h2 class="h5 mb-0">Client information</h2></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-3">Client name</dt><dd class="col-sm-9"><?= esc($client['name'] ?: '—') ?></dd>
            <dt class="col-sm-3">Contact person</dt><dd class="col-sm-9"><?= esc($client['contact_person'] ?: '—') ?></dd>
            <dt class="col-sm-3">Phone</dt><dd class="col-sm-9"><?= esc($client['phone'] ?: '—') ?></dd>
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9 text-break"><?= esc($client['email'] ?: '—') ?></dd>
            <dt class="col-sm-3">GST number</dt><dd class="col-sm-9"><?= esc($client['gst_number'] ?: '—') ?></dd>
            <dt class="col-sm-3">Billing address</dt><dd class="col-sm-9"><?= $client['billing_address'] ? nl2br(esc($client['billing_address'])) : '—' ?></dd>
            <dt class="col-sm-3">Site address</dt><dd class="col-sm-9"><?= $client['site_address'] ? nl2br(esc($client['site_address'])) : '—' ?></dd>
            <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= $client['notes'] ? nl2br(esc($client['notes'])) : '—' ?></dd>
          </dl>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">Linked projects</h2></div>
        <?php if ($projects): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead><tr><th>Project</th><th>Code</th><th>Status</th><th>Location</th></tr></thead>
              <tbody>
                <?php foreach ($projects as $project): ?>
                  <tr>
                    <td><a href="<?= site_url('projects/' . $project['id']) ?>"><?= esc($project['name']) ?></a></td>
                    <td><?= esc($project['project_code'] ?: '—') ?></td>
                    <td><span class="badge text-bg-secondary"><?= esc(ucwords(str_replace('_', ' ', $project['status'] ?? ''))) ?></span></td>
                    <td><?= esc($project['location'] ?: '—') ?></td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="card-body text-body-secondary">No projects are linked to this client.</div>
        <?php endif ?>
      </div>
    </div>
  </div>
</main>
