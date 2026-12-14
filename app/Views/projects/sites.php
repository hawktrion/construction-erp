<main class="app-main">
  <div class="app-content-header"><div class="container-fluid d-flex justify-content-between"><h1 class="fs-3 mb-0">Sites: <?= esc($project['name']) ?></h1><a href="<?= site_url('projects/'.$project['id']) ?>" class="btn btn-outline-secondary">Back to Project</a></div></div>
  <div class="app-content"><div class="container-fluid">
    <?php if ($message = session()->getFlashdata('success')): ?><div class="alert alert-success" role="alert"><?= esc($message) ?></div><?php endif ?>
    <?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger" role="alert"><?= esc($message) ?></div><?php endif ?>
    <div class="row g-3">
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Code</th><th>Site</th><th>Location</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach($sites as $site): ?><tr><td><?= esc($site['code']) ?></td><td><?= esc($site['name']) ?></td><td><?= esc($site['location'] ?: $site['address']) ?></td><td><?= esc(ucwords(str_replace('_',' ', $site['status']))) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= site_url('sites/'.$site['id']) ?>">View</a></td></tr><?php endforeach ?>
      <?php if(!$sites): ?><tr><td colspan="5" class="text-center py-4">No sites added.</td></tr><?php endif ?>
    </tbody></table></div></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-body"><h2 class="fs-5">Add Site</h2><form method="post" action="<?= site_url('projects/'.$project['id'].'/sites/create') ?>"><?= csrf_field() ?>
      <div class="mb-2"><label class="form-label">Code</label><input name="code" class="form-control" placeholder="Auto-generated"></div>
      <div class="mb-2"><label class="form-label">Name *</label><input name="name" class="form-control" required></div>
      <div class="mb-2"><label class="form-label">Address</label><input name="address" class="form-control"></div>
      <div class="row g-2 mb-2"><div class="col-6"><input name="city" class="form-control" placeholder="City"></div><div class="col-6"><input name="state" class="form-control" placeholder="State"></div></div>
      <div class="mb-2"><label class="form-label">Engineer</label><select name="site_engineer_id" class="form-select"><option value="">Select</option><?php foreach($users as $user): ?><option value="<?= $user['id'] ?>"><?= esc($user['name']) ?></option><?php endforeach ?></select></div>
      <div class="mb-2"><label class="form-label">Supervisor</label><select name="site_supervisor_id" class="form-select"><option value="">Select</option><?php foreach($users as $user): ?><option value="<?= $user['id'] ?>"><?= esc($user['name']) ?></option><?php endforeach ?></select></div>
      <div class="mb-2"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control"></div>
      <div class="mb-3"><label class="form-label">Status</label><select name="status" class="form-select"><option>planned</option><option>active</option><option>on_hold</option><option>completed</option><option>inactive</option></select></div>
      <button class="btn btn-primary w-100">Add Site</button>
    </form></div></div></div>
  </div></div></div>
</main>
