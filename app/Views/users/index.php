<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0">Users</h1>
      <a class="btn btn-primary" href="<?= site_url('users/create') ?>"><i class="bi bi-person-plus me-1"></i>Add User</a>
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
          <form method="get" action="<?= site_url('users') ?>" class="row g-3 align-items-end">
            <div class="col-12 col-md-6">
              <label for="user-search" class="form-label">Search</label>
              <input id="user-search" name="search" class="form-control" value="<?= esc($filters['search']) ?>" placeholder="Name or email">
            </div>
            <div class="col-6 col-md-3">
              <label for="user-role" class="form-label">Role</label>
              <select id="user-role" name="role" class="form-select">
                <option value="">All roles</option>
                <?php foreach ($roles as $role): ?>
                  <option value="<?= esc($role) ?>" <?= $filters['role'] === $role ? 'selected' : '' ?>><?= esc($role) ?></option>
                <?php endforeach ?>
              </select>
              <?php if (isset($filterErrors['role'])): ?><div class="text-danger small"><?= esc($filterErrors['role']) ?></div><?php endif ?>
            </div>
            <div class="col-6 col-md-3">
              <label for="user-status" class="form-label">Status</label>
              <select id="user-status" name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
              <?php if (isset($filterErrors['status'])): ?><div class="text-danger small"><?= esc($filterErrors['status']) ?></div><?php endif ?>
            </div>
            <div class="col-12 d-flex gap-2">
              <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
              <a class="btn btn-outline-secondary" href="<?= site_url('users') ?>">Clear filters</a>
            </div>
          </form>
        </div>
      </div>

      <div class="text-secondary mb-2"><?= number_format($total) ?> user<?= $total === 1 ? '' : 's' ?> found</div>
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td><?= esc($user['name']) ?></td>
                  <td><?= esc($user['email']) ?></td>
                  <td><?= esc($user['role']) ?></td>
                  <td><span class="badge text-bg-<?= $user['status'] === 'active' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($user['status'])) ?></span></td>
                  <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('users/' . $user['id']) ?>" aria-label="View <?= esc($user['name'], 'attr') ?>"><i class="bi bi-eye"></i><span class="d-none d-md-inline ms-1">View</span></a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('users/' . $user['id'] . '/edit') ?>" aria-label="Edit <?= esc($user['name'], 'attr') ?>"><i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1">Edit</span></a>
                    <?php if ((int) $user['id'] !== (int) session()->get('user_id')): ?>
                      <form class="d-inline" method="post" action="<?= site_url('users/' . $user['id'] . '/status') ?>" onsubmit="return confirm('<?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?> this user account?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $user['status'] === 'active' ? 'inactive' : 'active' ?>">
                        <button class="btn btn-sm btn-outline-<?= $user['status'] === 'active' ? 'danger' : 'success' ?>" type="submit"><?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                      </form>
                      <form class="d-inline" method="post" action="<?= site_url('users/' . $user['id'] . '/delete') ?>" onsubmit="return confirm('Permanently delete this user? Deletion is blocked if any records refer to this account.');">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= esc($user['name'], 'attr') ?>"><i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1">Delete</span></button>
                      </form>
                    <?php endif ?>
                  </td>
                </tr>
              <?php endforeach ?>
              <?php if ($users === []): ?>
                <tr><td colspan="5" class="text-center py-5"><i class="bi bi-people fs-2 text-secondary d-block mb-2"></i><strong>No users found</strong><div class="text-secondary">Adjust your filters or add a user to get started.</div></td></tr>
              <?php endif ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if ($totalPages > 1): ?>
        <?php $firstPage = max(1, $currentPage - 2); $lastPage = min($totalPages, $currentPage + 2); ?>
        <nav class="mt-3" aria-label="User pages">
          <ul class="pagination justify-content-end flex-wrap">
            <?php if ($currentPage > 1): ?>
              <?php $pageQuery = $queryParams; $pageQuery['page'] = $currentPage - 1; ?>
              <li class="page-item"><a class="page-link" href="<?= site_url('users') ?>?<?= esc(http_build_query($pageQuery)) ?>">Previous</a></li>
            <?php endif ?>
            <?php for ($pageNumber = $firstPage; $pageNumber <= $lastPage; $pageNumber++): ?>
              <?php $pageQuery = $queryParams; $pageQuery['page'] = $pageNumber; ?>
              <li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>"><a class="page-link" href="<?= site_url('users') ?>?<?= esc(http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a></li>
            <?php endfor ?>
            <?php if ($currentPage < $totalPages): ?>
              <?php $pageQuery = $queryParams; $pageQuery['page'] = $currentPage + 1; ?>
              <li class="page-item"><a class="page-link" href="<?= site_url('users') ?>?<?= esc(http_build_query($pageQuery)) ?>">Next</a></li>
            <?php endif ?>
          </ul>
        </nav>
      <?php endif ?>
    </div>
  </div>
</main>
