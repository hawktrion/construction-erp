<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0">Clients</h1>
      <a class="btn btn-primary" href="<?= site_url('clients/create') ?>">Add Client</a>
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

      <div class="card">
        <div class="card-body border-bottom">
          <form method="get" action="<?= site_url('clients') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
              <label for="clientSearch" class="form-label">Search clients</label>
              <input id="clientSearch" name="q" type="search" class="form-control" value="<?= esc($query) ?>" placeholder="Name, contact, phone, email or GST">
            </div>
            <div class="col-6 col-md-3">
              <label for="clientSort" class="form-label">Sort by</label>
              <select id="clientSort" name="sort" class="form-select">
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                <option value="email" <?= $sort === 'email' ? 'selected' : '' ?>>Email</option>
                <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Date added</option>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label for="clientDirection" class="form-label">Order</label>
              <select id="clientDirection" name="direction" class="form-select">
                <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Descending</option>
              </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
              <button class="btn btn-outline-primary flex-fill" type="submit">Search</button>
              <?php if ($query !== ''): ?><a class="btn btn-outline-secondary" href="<?= site_url('clients') ?>">Clear</a><?php endif ?>
            </div>
          </form>
        </div>
        <?php if ($clients): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr><th>Client</th><th>Contact person</th><th>Phone</th><th>Email</th><th>GST number</th><th class="text-end">Actions</th></tr>
              </thead>
              <tbody>
                <?php foreach ($clients as $client): ?>
                  <tr>
                    <td class="fw-semibold"><?= esc($client['name']) ?></td>
                    <td><?= esc($client['contact_person'] ?: '—') ?></td>
                    <td><?= esc($client['phone'] ?: '—') ?></td>
                    <td class="text-break"><?= esc($client['email'] ?: '—') ?></td>
                    <td><?= esc($client['gst_number'] ?: '—') ?></td>
                    <td class="text-end text-nowrap">
                      <a class="btn btn-sm btn-outline-primary" href="<?= site_url('clients/' . $client['id']) ?>">View</a>
                      <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('clients/' . $client['id'] . '/edit') ?>">Edit</a>
                      <form method="post" action="<?= site_url('clients/' . $client['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Delete this client? Clients linked to projects cannot be deleted.');">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary small">Showing <?= count($clients) ?> client(s) on this page</span>
            <?= $pager->links('clients', 'bootstrap5') ?>
          </div>
        <?php else: ?>
          <div class="text-center py-5 px-3">
            <h2 class="h5"><?= $query !== '' ? 'No matching clients' : 'No clients yet' ?></h2>
            <p class="text-body-secondary mb-3"><?= $query !== '' ? 'Try another search or clear the current filter.' : 'Add a client to get started.' ?></p>
            <?php if ($query !== ''): ?>
              <a class="btn btn-outline-secondary" href="<?= site_url('clients') ?>">Clear search</a>
            <?php else: ?>
              <a class="btn btn-primary" href="<?= site_url('clients/create') ?>">Add Client</a>
            <?php endif ?>
          </div>
        <?php endif ?>
      </div>
    </div>
  </div>
</main>
