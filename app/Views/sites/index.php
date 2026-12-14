<main class="app-main"><div class="app-content-header"><div class="container-fluid d-flex justify-content-between"><h1 class="fs-3 mb-0">Sites</h1><a href="<?= site_url('sites/create') ?>" class="btn btn-primary">Add Site</a></div></div>
<div class="app-content"><div class="container-fluid">
  <?php if(session()->getFlashdata('success')):?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif ?>
  <?php if(session()->getFlashdata('error')):?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif ?>
  <div class="card mb-3"><div class="card-body"><form method="get" class="row g-2">
    <div class="col-md-3"><select name="project_id" class="form-select"><option value="">All projects</option><?php foreach($projects as $project): ?><option value="<?= $project['id'] ?>" <?= $filters['projectId']==$project['id']?'selected':'' ?>><?= esc($project['name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><input name="name" class="form-control" placeholder="Site name" value="<?= esc($filters['name']) ?>"></div>
    <div class="col-md-2"><input name="code" class="form-control" placeholder="Code" value="<?= esc($filters['code']) ?>"></div>
    <div class="col-md-2"><select name="status" class="form-select"><option value="">All</option><?php foreach(['planned','active','on_hold','completed','inactive'] as $status): ?><option <?= $filters['status']===$status?'selected':'' ?>><?= esc($status) ?></option><?php endforeach ?></select></div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filter</button></div>
  </form></div></div>
  <div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Code</th><th>Site</th><th>Project</th><th>Location</th><th>Status</th><th></th></tr></thead><tbody>
    <?php $projectNames=[]; foreach($projects as $project){$projectNames[(int)$project['id']]=$project['name'];} ?>
    <?php foreach($sites as $site): ?><tr><td><?= esc($site['code']) ?></td><td><a href="<?= site_url('sites/'.$site['id']) ?>"><?= esc($site['name']) ?></a></td><td><?= esc($projectNames[(int)$site['project_id']] ?? '—') ?></td><td><?= esc($site['location'] ?: $site['address'] ?: '—') ?></td><td><?= esc(ucwords(str_replace('_',' ', $site['status']))) ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('sites/'.$site['id']) ?>">View</a><a class="btn btn-sm btn-outline-secondary" href="<?= site_url('sites/'.$site['id'].'/edit') ?>">Edit</a><?php if (session()->get('role') === 'Admin'): ?><form method="post" action="<?= site_url('sites/'.$site['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Archive this site? Site data will be retained.');"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php endif ?></td></tr><?php endforeach ?>
    <?php if(!$sites): ?><tr><td colspan="6" class="text-center py-4">No sites found.</td></tr><?php endif ?>
  </tbody></table></div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="text-body-secondary small">Showing <?= count($sites) ?> site(s) on this page</span>
      <?= $pager->links('sites', 'bootstrap5') ?>
    </div>
  </div>
</div></div></main>
