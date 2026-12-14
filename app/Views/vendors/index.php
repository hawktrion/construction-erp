<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0">Vendors</h1>
      <a class="btn btn-primary" href="<?= site_url('vendors/create') ?>">Add Vendor</a>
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
          <form method="get" action="<?= site_url('vendors') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
              <label for="vendorSearch" class="form-label">Search vendors</label>
              <input id="vendorSearch" name="q" type="search" class="form-control" value="<?= esc($query) ?>" placeholder="Name, contact, phone, email or GSTIN">
            </div>
            <div class="col-6 col-md-3">
              <label for="vendorSort" class="form-label">Sort by</label>
              <select id="vendorSort" name="sort" class="form-select">
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                <option value="category" <?= $sort === 'category' ? 'selected' : '' ?>>Category</option>
                <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Date added</option>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label for="vendorDirection" class="form-label">Order</label>
              <select id="vendorDirection" name="direction" class="form-select">
                <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Descending</option>
              </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
              <button class="btn btn-outline-primary flex-fill" type="submit">Search</button>
              <?php if ($query !== ''): ?><a class="btn btn-outline-secondary" href="<?= site_url('vendors') ?>">Clear</a><?php endif ?>
            </div>
          </form>
        </div>
        <?php if ($vendors): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr><th>Vendor</th><th>Contact person</th><th>Phone</th><th>Email</th><th>Category</th><th>GSTIN</th><th class="text-end">Actions</th></tr>
              </thead>
              <tbody>
                <?php foreach ($vendors as $vendor): ?>
                  <tr>
                    <td class="fw-semibold"><?= esc($vendor['name']) ?></td>
                    <td><?= esc($vendor['contact_name'] ?: '—') ?></td>
                    <td><?= esc($vendor['phone'] ?: '—') ?></td>
                    <td class="text-break"><?= esc($vendor['email'] ?: '—') ?></td>
                    <td>
                      <?php if (!empty($vendor['category'])): ?>
                        <span class="badge text-bg-secondary"><?= esc($vendor['category']) ?></span>
                      <?php else: ?>—<?php endif ?>
                    </td>
                    <td><?= esc($vendor['gst_number'] ?: '—') ?></td>
                    <td class="text-end text-nowrap">
                      <a class="btn btn-sm btn-outline-primary" href="<?= site_url('vendors/' . $vendor['id']) ?>">View</a>
                      <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('vendors/' . $vendor['id'] . '/edit') ?>">Edit</a>
                      <form method="post" action="<?= site_url('vendors/' . $vendor['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Delete this vendor? Vendors linked to bills, expenses or advances cannot be deleted.');">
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
            <span class="text-body-secondary small">Showing <?= count($vendors) ?> vendor(s) on this page</span>
            <?= $pager->links('vendors', 'bootstrap5') ?>
          </div>
        <?php else: ?>
          <div class="text-center py-5 px-3">
            <h2 class="h5"><?= $query !== '' ? 'No matching vendors' : 'No vendors yet' ?></h2>
            <p class="text-body-secondary mb-3"><?= $query !== '' ? 'Try another search or clear the current filter.' : 'Add a vendor to get started.' ?></p>
            <?php if ($query !== ''): ?>
              <a class="btn btn-outline-secondary" href="<?= site_url('vendors') ?>">Clear search</a>
            <?php else: ?>
              <a class="btn btn-primary" href="<?= site_url('vendors/create') ?>">Add Vendor</a>
            <?php endif ?>
          </div>
        <?php endif ?>
      </div>
    </div>
  </div>
</main>
