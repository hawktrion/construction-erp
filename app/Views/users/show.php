<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0">User details</h1>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="<?= site_url('users') ?>"><i class="bi bi-arrow-left me-1"></i>Back to users</a>
        <a class="btn btn-primary" href="<?= site_url('users/' . $user['id'] . '/edit') ?>"><i class="bi bi-pencil me-1"></i>Edit user</a>
      </div>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <div class="card">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-3">Full name</dt>
            <dd class="col-sm-9"><?= esc($user['name']) ?></dd>
            <dt class="col-sm-3">Email</dt>
            <dd class="col-sm-9"><?= esc($user['email']) ?></dd>
            <dt class="col-sm-3">Role</dt>
            <dd class="col-sm-9"><?= esc($user['role']) ?></dd>
            <dt class="col-sm-3">Status</dt>
            <dd class="col-sm-9"><?= esc(ucfirst($user['status'])) ?></dd>
            <dt class="col-sm-3">Created</dt>
            <dd class="col-sm-9"><?= esc($user['created_at'] ?? '—') ?></dd>
            <dt class="col-sm-3">Last updated</dt>
            <dd class="col-sm-9"><?= esc($user['updated_at'] ?? '—') ?></dd>
          </dl>
        </div>
      </div>
    </div>
  </div>
</main>
