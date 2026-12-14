<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0">Projects</h1>
      <a href="<?= site_url('projects/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Project</a>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif ?>
      <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif ?>

      <div class="card mb-3">
        <div class="card-body">
          <form method="get" action="<?= site_url('projects') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
              <label class="form-label" for="projectSearch">Search</label>
              <input id="projectSearch" name="q" type="search" class="form-control" value="<?= esc($filters['q']) ?>" placeholder="Name, code, client or location">
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label" for="projectStatus">Status</label>
              <select id="projectStatus" name="status" class="form-select">
                <option value="">All statuses</option>
                <?php foreach (['planned','active','on_hold','completed','cancelled'] as $status): ?>
                  <option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_',' ', $status))) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label" for="projectClient">Client</label>
              <select id="projectClient" name="client_id" class="form-select">
                <option value="">All clients</option>
                <?php foreach ($clients as $client): ?>
                  <option value="<?= $client['id'] ?>" <?= (string)$filters['client_id'] === (string)$client['id'] ? 'selected' : '' ?>><?= esc($client['name']) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-2"><label class="form-label">Start from</label><input type="date" name="start_from" class="form-control" value="<?= esc($filters['start_from']) ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label">Start to</label><input type="date" name="start_to" class="form-control" value="<?= esc($filters['start_to']) ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label">End from</label><input type="date" name="end_from" class="form-control" value="<?= esc($filters['end_from']) ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label">End to</label><input type="date" name="end_to" class="form-control" value="<?= esc($filters['end_to']) ?>"></div>
            <div class="col-6 col-md-2">
              <label class="form-label" for="projectSort">Sort</label>
              <select id="projectSort" name="sort" class="form-select">
                <?php foreach (['created_at'=>'Date added','project_code'=>'Code','name'=>'Name','client'=>'Client','location'=>'Location','start_date'=>'Start date','expected_completion_date'=>'End date','budget'=>'Budget','status'=>'Status'] as $value=>$label): ?>
                  <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label" for="projectDirection">Order</label>
              <select id="projectDirection" name="direction" class="form-select">
                <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Descending</option>
              </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
              <button class="btn btn-outline-primary flex-fill" type="submit">Apply</button>
              <?php if (array_filter($filters)): ?><a class="btn btn-outline-secondary" href="<?= site_url('projects') ?>">Clear</a><?php endif ?>
            </div>
          </form>
        </div>
      </div>

      <div class="card">
        <?php if ($projects): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead><tr><th>Code</th><th>Project</th><th>Client</th><th>Project Manager</th><th>Location</th><th>Start</th><th>End</th><th>Budget</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
                <?php foreach ($projects as $project): ?>
                  <?php $manager = '—'; foreach ($users as $user) { if ((int)$user['id'] === (int)$project['project_manager_id']) { $manager = $user['name']; break; } } ?>
                  <tr>
                    <td class="fw-semibold"><?= esc($project['project_code']) ?></td>
                    <td><a href="<?= site_url('projects/'.$project['id']) ?>"><?= esc($project['name']) ?></a></td>
                    <td><?= esc($project['client'] ?: '—') ?></td>
                    <td><?= esc($manager) ?></td>
                    <td><?= esc($project['location'] ?: $project['city'] ?: '—') ?></td>
                    <td><?= esc($project['start_date']) ?></td>
                    <td><?= esc($project['expected_completion_date'] ?: '—') ?></td>
                    <td><?= number_format((float)$project['budget'],2) ?></td>
                    <td><span class="badge text-bg-<?= $project['status']==='completed'?'success':($project['status']==='cancelled'?'danger':($project['status']==='active'?'primary':'secondary')) ?>"><?= esc(ucwords(str_replace('_',' ', $project['status']))) ?></span></td>
                    <td class="text-end text-nowrap">
                      <a class="btn btn-sm btn-outline-primary" href="<?= site_url('projects/'.$project['id']) ?>">View</a>
                      <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('projects/'.$project['id'].'/edit') ?>">Edit</a>
                      <?php if (session()->get('role') === 'Admin'): ?>
                        <form method="post" action="<?= site_url('projects/'.$project['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Archive this project? Project data will be retained.');"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Archive</button></form>
                      <?php endif ?>
                    </td>
                  </tr>
                <?php endforeach ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-body-secondary small">Showing <?= count($projects) ?> project(s) on this page</span>
            <?= $pager->links('projects','bootstrap5') ?>
          </div>
        <?php else: ?>
          <div class="text-center py-5 px-3">
            <h2 class="h5"><?= array_filter($filters) ? 'No matching projects' : 'No projects yet' ?></h2>
            <p class="text-body-secondary mb-3"><?= array_filter($filters) ? 'Try changing or clearing the current filters.' : 'Create a project to get started.' ?></p>
            <?php if (array_filter($filters)): ?><a class="btn btn-outline-secondary" href="<?= site_url('projects') ?>">Clear filters</a><?php else: ?><a class="btn btn-primary" href="<?= site_url('projects/create') ?>">Create Project</a><?php endif ?>
          </div>
        <?php endif ?>
      </div>
    </div>
  </div>
</main>
