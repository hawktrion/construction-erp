<?php
$editing = !empty($site);
$errors = session()->getFlashdata('errors') ?? [];
$value = static fn (string $field, $default = '') => old($field, $site[$field] ?? $default);
?>
<main class="app-main"><div class="app-content-header"><div class="container-fluid"><h1 class="fs-3 mb-0"><?= $editing?'Edit':'Create' ?> Site</h1></div></div>
<div class="app-content"><div class="container-fluid"><div class="card"><div class="card-body">
  <?php if(session()->getFlashdata('error')):?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif ?>
  <?php if ($errors): ?><div class="alert alert-danger" role="alert"><p class="mb-1">Please correct the following issues:</p><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
  <form method="post" action="<?= $editing ? site_url('sites/'.$site['id'].'/edit') : site_url('sites/create') ?>"><?= csrf_field() ?><div class="row g-3">
    <div class="col-md-4"><label class="form-label">Parent Project *</label><select name="project_id" class="form-select" required><option value="">Select project</option><?php foreach($projects as $project): ?><option value="<?= $project['id'] ?>" <?= ((string)$value('project_id')===(string)$project['id'])?'selected':'' ?>><?= esc($project['name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><label class="form-label">Site Code</label><input name="code" class="form-control" value="<?= esc($value('code')) ?>" placeholder="Auto-generated"></div>
    <div class="col-md-5"><label class="form-label">Site Name *</label><input name="name" class="form-control" required value="<?= esc($value('name')) ?>"></div>
    <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" class="form-control"><?= esc($value('description')) ?></textarea></div>
    <div class="col-md-4"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= esc($value('address')) ?>"></div>
    <div class="col-md-2"><label class="form-label">City</label><input name="city" class="form-control" value="<?= esc($value('city')) ?>"></div>
    <div class="col-md-2"><label class="form-label">State</label><input name="state" class="form-control" value="<?= esc($value('state')) ?>"></div>
    <div class="col-md-2"><label class="form-label">PIN Code</label><input name="pin_code" class="form-control" value="<?= esc($value('pin_code')) ?>"></div>
    <div class="col-md-2"><label class="form-label">Location Label</label><input name="location" class="form-control" value="<?= esc($value('location')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Contact Person</label><input name="contact_person" class="form-control" value="<?= esc($value('contact_person')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Contact Number</label><input name="contact_number" class="form-control" value="<?= esc($value('contact_number')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Engineer</label><select name="site_engineer_id" class="form-select"><option value="">Select</option><?php foreach($users as $user): ?><option value="<?= $user['id'] ?>" <?= ((string)$value('site_engineer_id')===(string)$user['id'])?'selected':'' ?>><?= esc($user['name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><label class="form-label">Supervisor</label><select name="site_supervisor_id" class="form-select"><option value="">Select</option><?php foreach($users as $user): ?><option value="<?= $user['id'] ?>" <?= ((string)$value('site_supervisor_id')===(string)$user['id'])?'selected':'' ?>><?= esc($user['name']) ?></option><?php endforeach ?></select></div>
    <div class="col-md-3"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="<?= esc($value('start_date')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Expected Completion</label><input type="date" name="expected_completion_date" class="form-control" value="<?= esc($value('expected_completion_date')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Budget</label><input type="number" min="0" step="0.01" name="budget" class="form-control" value="<?= esc($value('budget', 0)) ?>"></div>
    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['planned','active','on_hold','completed','inactive'] as $status): ?><option value="<?= esc($status) ?>" <?= $value('status', 'planned')===$status?'selected':'' ?>><?= esc(ucwords(str_replace('_',' ', $status))) ?></option><?php endforeach ?></select></div>
    <div class="col-md-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control"><?= esc($value('notes')) ?></textarea></div>
  </div><div class="mt-4"><button class="btn btn-primary">Save Site</button><a class="btn btn-outline-secondary" href="<?= site_url($editing?'sites/'.$site['id']:'sites') ?>">Cancel</a></div></form>
</div></div></div></div></main>
