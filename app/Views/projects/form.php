<?php $editing = !empty($project); ?>
<main class="app-main">
  <div class="app-content-header"><div class="container-fluid"><h1 class="fs-3 mb-0"><?= $editing?'Edit':'Create' ?> Project</h1></div></div>
  <div class="app-content"><div class="container-fluid"><div class="card"><div class="card-body">
    <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif ?>
    <?php if (session()->getFlashdata('errors')): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach(session()->getFlashdata('errors') as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <form method="post" action="<?= $editing ? site_url('projects/'.$project['id'].'/edit') : site_url('projects/create') ?>" enctype="multipart/form-data" id="projectForm">
      <?= csrf_field() ?><div class="row g-3">
        <div class="col-md-3"><label class="form-label">Project Code</label><input name="project_code" class="form-control" value="<?= esc(old('project_code',$project['project_code'] ?? '')) ?>" maxlength="30" placeholder="Auto-generated"></div>
        <div class="col-md-5"><label class="form-label">Project Name *</label><input name="name" class="form-control" required value="<?= esc(old('name',$project['name'] ?? '')) ?>"></div>
        <div class="col-md-4"><label class="form-label">Client</label><select name="client_id" class="form-select" id="projectClient"><option value="">No client</option><?php foreach($clients as $client): ?><option value="<?= $client['id'] ?>" <?= (($project['client_id'] ?? '')==$client['id'])?'selected':'' ?> data-name="<?= esc($client['name']) ?>"><?= esc($client['name']) ?></option><?php endforeach ?></select><input type="hidden" name="client" id="projectClientName" value="<?= esc($project['client'] ?? '') ?>"></div>
        <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= esc($project['description'] ?? '') ?></textarea></div>
        <div class="col-md-3"><label class="form-label">Contact Person</label><input name="contact_person" class="form-control" value="<?= esc($project['contact_person'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Contact Number</label><input name="contact_number" class="form-control" value="<?= esc($project['contact_number'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= esc($project['email'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Project Manager</label><select name="project_manager_id" class="form-select"><option value="">Select manager</option><?php foreach($users as $user): ?><option value="<?= $user['id'] ?>" <?= (($project['project_manager_id'] ?? '')==$user['id'])?'selected':'' ?>><?= esc($user['name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-4"><label class="form-label">Location / Address</label><input name="address" class="form-control" value="<?= esc($project['address'] ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">City</label><input name="city" class="form-control" value="<?= esc($project['city'] ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">State</label><input name="state" class="form-control" value="<?= esc($project['state'] ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">PIN Code</label><input name="pin_code" class="form-control" value="<?= esc($project['pin_code'] ?? '') ?>"></div>
        <div class="col-md-2"><label class="form-label">Location Label</label><input name="location" class="form-control" value="<?= esc($project['location'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Start Date *</label><input type="date" name="start_date" class="form-control" required value="<?= esc($project['start_date'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Expected Completion</label><input type="date" name="expected_completion_date" class="form-control" value="<?= esc($project['expected_completion_date'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Actual Completion</label><input type="date" name="actual_completion_date" class="form-control" value="<?= esc($project['actual_completion_date'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['planned','active','on_hold','completed','cancelled'] as $status): ?><option value="<?= $status ?>" <?= (($project['status'] ?? 'planned')==$status)?'selected':'' ?>><?= esc(ucwords(str_replace('_',' ', $status))) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label">Priority</label><select name="priority" class="form-select"><?php foreach(['low','medium','high','critical'] as $priority): ?><option value="<?= $priority ?>" <?= (($project['priority'] ?? 'medium')==$priority)?'selected':'' ?>><?= esc(ucwords($priority)) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label">Budget</label><input type="number" min="0" step="0.01" name="budget" class="form-control" value="<?= esc($project['budget'] ?? 0) ?>"></div>
        <div class="col-md-3"><label class="form-label">Contract Amount</label><input type="number" min="0" step="0.01" name="contract_amount" class="form-control" value="<?= esc($project['contract_amount'] ?? 0) ?>"></div>
        <div class="col-md-3"><label class="form-label">Estimated Cost</label><input type="number" min="0" step="0.01" name="estimated_cost" class="form-control" value="<?= esc($project['estimated_cost'] ?? 0) ?>"></div>
        <div class="col-md-3"><label class="form-label">Progress (%)</label><input type="number" min="0" max="100" name="progress" class="form-control" value="<?= esc($project['progress'] ?? 0) ?>"></div>
        <div class="col-md-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="3"><?= esc($project['notes'] ?? '') ?></textarea></div>
        <?php if (!$editing): ?>
          <div class="col-md-12"><hr><h2 class="h5">Project Attachment</h2></div>
          <div class="col-md-3"><label class="form-label">Document Category</label><select name="document_category" class="form-select"><option>Drawings</option><option>Agreements</option><option>Approvals</option><option>Contracts</option><option>Photographs</option><option>Other</option></select></div>
          <div class="col-md-3"><label class="form-label">Document Name</label><input name="document_name" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">Attachment</label><input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.dwg,.txt"></div>
          <div class="col-md-12"><label class="form-label">Attachment Description</label><input name="document_description" class="form-control"></div>
        <?php endif ?>
      </div><div class="mt-4"><button class="btn btn-primary">Save Project</button><a class="btn btn-outline-secondary" href="<?= site_url($editing?'projects/'.$project['id']:'projects') ?>">Cancel</a></div>
    </form>
  </div></div></div></div>
</main>
<script>
document.getElementById('projectClient')?.addEventListener('change',function(){document.getElementById('projectClientName').value=this.options[this.selectedIndex]?.dataset.name||'';});
document.getElementById('projectForm')?.addEventListener('submit',function(event){
  const start=this.elements.start_date?.value;
  const end=this.elements.expected_completion_date?.value;
  const actual=this.elements.actual_completion_date?.value;
  if(start && end && end < start){event.preventDefault();alert('The end date cannot be earlier than the start date.');this.elements.expected_completion_date.focus();return;}
  if(start && actual && actual < start){event.preventDefault();alert('The actual completion date cannot be earlier than the start date.');this.elements.actual_completion_date.focus();}
});
</script>
