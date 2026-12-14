<main class="app-main">
  <div class="app-content-header"><div class="container-fluid d-flex justify-content-between align-items-center">
    <div><h1 class="fs-3 mb-1"><?= esc($project['name']) ?> <small class="text-secondary"><?= esc($project['project_code']) ?></small></h1>
      <span class="badge text-bg-secondary"><?= esc(ucwords(str_replace('_',' ', $project['status']))) ?></span></div>
    <div><a class="btn btn-outline-primary" href="<?= site_url('projects/'.$project['id'].'/edit') ?>">Edit</a><a class="btn btn-primary" href="<?= site_url('projects/'.$project['id'].'/sites') ?>">Add Site</a></div>
  </div></div>
  <div class="app-content"><div class="container-fluid">
    <?php if(session()->getFlashdata('success')):?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif ?>
    <?php if(session()->getFlashdata('error')):?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif ?>
    <?php
      $active=0;$completed=0;$hold=0;
      foreach($sites as $site){if($site['status']==='active')$active++;if($site['status']==='completed')$completed++;if($site['status']==='on_hold')$hold++;}
      $manager='Unassigned';foreach($users as $user){if((int)$user['id']===(int)$project['project_manager_id']){$manager=$user['name'];break;}}
    ?>
    <div class="row g-3 mb-3">
      <div class="col-md-2"><div class="card text-center"><div class="card-body"><div class="fs-4"><?= count($sites) ?></div><div>Total Sites</div></div></div></div>
      <div class="col-md-2"><div class="card text-center"><div class="card-body"><div class="fs-4"><?= $active ?></div><div>Active Sites</div></div></div></div>
      <div class="col-md-2"><div class="card text-center"><div class="card-body"><div class="fs-4"><?= $completed ?></div><div>Completed</div></div></div></div>
      <div class="col-md-2"><div class="card text-center"><div class="card-body"><div class="fs-4"><?= $hold ?></div><div>On Hold</div></div></div></div>
      <div class="col-md-2"><div class="card text-center"><div class="card-body"><div class="fs-4"><?= count($team) ?></div><div>Team Members</div></div></div></div>
      <div class="col-md-2"><div class="card text-center"><div class="card-body"><div class="fs-5"><?= number_format((float)$project['budget'],2) ?></div><div>Budget</div></div></div></div>
    </div>
    <div class="card"><div class="card-header"><ul class="nav nav-tabs card-header-tabs" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#overview">Overview</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#sites">Sites</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#team">Team</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#documents">Documents</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#expenses">Expenses</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#activities">Activities</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#notes">Notes & History</button></li>
    </ul></div><div class="card-body"><div class="tab-content">
      <div class="tab-pane fade show active" id="overview">
        <div class="row g-3"><div class="col-md-6"><dl class="row">
          <dt class="col-5">Client</dt><dd class="col-7"><?= esc($project['client'] ?: '-') ?></dd>
          <dt class="col-5">Project Manager</dt><dd class="col-7"><?= esc($manager) ?></dd>
          <dt class="col-5">Start Date</dt><dd class="col-7"><?= esc($project['start_date']) ?></dd>
          <dt class="col-5">Expected Completion</dt><dd class="col-7"><?= esc($project['expected_completion_date'] ?: '-') ?></dd>
        </dl></div><div class="col-md-6"><dl class="row">
          <dt class="col-5">Budget</dt><dd class="col-7"><?= number_format((float)$project['budget'],2) ?></dd>
          <dt class="col-5">Contract Amount</dt><dd class="col-7"><?= number_format((float)$project['contract_amount'],2) ?></dd>
          <dt class="col-5">Progress</dt><dd class="col-7"><div class="progress"><div class="progress-bar" style="width:<?= (int)$project['progress'] ?>%"><?= (int)$project['progress'] ?>%</div></div></dd>
        </dl></div></div>
        <form method="post" action="<?= site_url('projects/'.$project['id'].'/status') ?>" class="row g-2 mt-2"><?= csrf_field() ?>
          <div class="col-md-3"><select name="status" class="form-select"><?php foreach(['planned','active','on_hold','completed','cancelled'] as $status): ?><option value="<?= $status ?>" <?= $project['status']===$status?'selected':'' ?>><?= esc(ucwords(str_replace('_',' ', $status))) ?></option><?php endforeach ?></select></div>
          <div class="col-md-5"><input name="remarks" class="form-control" placeholder="Status remarks"></div><div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Change Status</button></div>
        </form>
      </div>
      <div class="tab-pane fade" id="sites"><div class="d-flex justify-content-end mb-3"><a class="btn btn-primary" href="<?= site_url('projects/'.$project['id'].'/sites') ?>">Manage Sites</a></div><div class="table-responsive"><table class="table"><thead><tr><th>Code</th><th>Name</th><th>Engineer</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($sites as $site): ?><tr><td><?= esc($site['code']) ?></td><td><?= esc($site['name']) ?></td><td>-</td><td><?= esc(ucwords(str_replace('_',' ', $site['status']))) ?></td><td><a href="<?= site_url('sites/'.$site['id']) ?>" class="btn btn-sm btn-outline-primary">View</a></td></tr><?php endforeach ?></tbody></table></div></div>
      <div class="tab-pane fade" id="team">
        <form method="post" action="<?= site_url('projects/'.$project['id'].'/team') ?>" class="row g-2 mb-3"><?= csrf_field() ?>
          <div class="col-md-3"><select name="user_id" class="form-select" required><option value="">Select user</option><?php foreach($users as $user): ?><option value="<?= $user['id'] ?>"><?= esc($user['name']) ?></option><?php endforeach ?></select></div>
          <div class="col-md-2"><input name="project_role" class="form-control" placeholder="Role"></div><div class="col-md-2"><input type="date" name="assignment_date" class="form-control" value="<?= date('Y-m-d') ?>"></div><div class="col-md-3"><input name="notes" class="form-control" placeholder="Notes"></div><div class="col-md-2 d-grid"><button class="btn btn-primary">Assign</button></div>
        </form>
        <div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Role</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($team as $member): ?><tr><td><?= esc($member['name']) ?></td><td><?= esc($member['project_role']) ?></td><td><?= esc($member['assignment_date']) ?></td><td><?= esc($member['assignment_status']) ?></td><td><?php if($member['assignment_status']==='active'): ?><form method="post" action="<?= site_url('projects/'.$project['id'].'/team/'.$member['id'].'/deactivate') ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Deactivate</button></form><?php endif ?></td></tr><?php endforeach ?></tbody></table></div>
      </div>
      <div class="tab-pane fade" id="documents">
        <form method="post" action="<?= site_url('projects/'.$project['id'].'/documents') ?>" enctype="multipart/form-data" class="row g-2 mb-3"><?= csrf_field() ?>
          <div class="col-md-3"><select name="document_category" class="form-select"><option>Drawings</option><option>Agreements</option><option>Approvals</option><option>Contracts</option><option>Photographs</option><option>Other</option></select></div>
          <div class="col-md-3"><input name="document_name" class="form-control" placeholder="Document name"></div><div class="col-md-4"><input type="file" name="document" class="form-control" required></div><div class="col-md-2 d-grid"><button class="btn btn-primary">Upload</button></div>
        </form>
        <div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Category</th><th>Uploaded</th><th></th></tr></thead><tbody><?php foreach($documents as $doc): ?><tr><td><?= esc($doc['document_name']) ?></td><td><?= esc($doc['document_category']) ?></td><td><?= esc($doc['uploaded_at']) ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= site_url('projects/documents/'.$doc['id'].'/download') ?>">Download</a><form method="post" action="<?= site_url('projects/'.$project['id'].'/documents/'.$doc['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Remove this document?');"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr><?php endforeach ?></tbody></table></div>
      </div>
      <div class="tab-pane fade" id="expenses">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div><strong><?= (int)$expenseSummary['count'] ?></strong> expense(s) · <strong><?= number_format((float)$expenseSummary['total'],2) ?></strong> total</div>
          <a class="btn btn-primary" href="<?= site_url('expenses/create') ?>?project_id=<?= $project['id'] ?>">Add Expense</a>
        </div>
        <div class="table-responsive"><table class="table"><thead><tr><th>Expense</th><th>Date</th><th>Status</th><th class="text-end">Amount</th></tr></thead><tbody>
          <?php foreach($expenses as $expense): ?><tr><td><a href="<?= site_url('expenses/'.$expense['id']) ?>"><?= esc($expense['expense_number']) ?></a></td><td><?= esc($expense['expense_date']) ?></td><td><?= esc(ucwords(str_replace('_',' ', $expense['approval_status']))) ?></td><td class="text-end"><?= number_format((float)$expense['total_amount'],2) ?></td></tr><?php endforeach ?>
          <?php if(!$expenses): ?><tr><td colspan="4" class="text-center text-secondary py-4">No expenses recorded.</td></tr><?php endif ?>
        </tbody></table></div>
      </div>
      <div class="tab-pane fade" id="activities"><div class="list-group"><?php foreach($activities as $activity): ?><div class="list-group-item"><strong><?= esc($activity['activity_type']) ?></strong><div><?= esc($activity['description']) ?></div><small class="text-secondary"><?= esc($activity['created_at']) ?></small></div><?php endforeach ?></div>
        <form method="post" action="<?= site_url('projects/'.$project['id'].'/milestones') ?>" class="row g-2 mt-3"><?= csrf_field() ?><div class="col-md-3"><input name="title" class="form-control" placeholder="Milestone title" required></div><div class="col-md-2"><input type="date" name="start_date" class="form-control" required></div><div class="col-md-2"><input type="date" name="end_date" class="form-control"></div><div class="col-md-2"><select name="priority" class="form-select"><?php foreach(['low','medium','high','critical'] as $priority): ?><option value="<?= $priority ?>" <?= $priority==='medium'?'selected':'' ?>><?= esc(ucwords($priority)) ?></option><?php endforeach ?></select></div><div class="col-md-3 d-grid"><button class="btn btn-outline-primary">Add Milestone</button></div></form>
        <div class="table-responsive mt-3"><table class="table"><thead><tr><th>Milestone</th><th>Dates</th><th>Status</th><th></th></tr></thead><tbody>
          <?php foreach($milestones as $milestone): ?>
            <tr><td><?= esc($milestone['title']) ?></td><td><?= esc($milestone['start_date']) ?><?= $milestone['end_date'] ? ' → '.esc($milestone['end_date']) : '' ?></td><td>
              <form method="post" action="<?= site_url('projects/'.$project['id'].'/milestones/'.$milestone['id'].'/status') ?>" class="d-flex gap-1"><?= csrf_field() ?><select name="status" class="form-select form-select-sm"><?php foreach(['pending','in_progress','completed','delayed'] as $status): ?><option value="<?= $status ?>" <?= $milestone['status']===$status?'selected':'' ?>><?= esc(ucwords(str_replace('_',' ', $status))) ?></option><?php endforeach ?></select><button class="btn btn-sm btn-outline-primary">Update</button></form>
            </td><td><form method="post" action="<?= site_url('projects/'.$project['id'].'/milestones/'.$milestone['id'].'/delete') ?>" class="d-inline" onsubmit="return confirm('Delete this milestone?');"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
          <?php endforeach ?>
          <?php if(!$milestones): ?><tr><td colspan="4" class="text-center text-secondary py-3">No milestones added.</td></tr><?php endif ?>
        </tbody></table></div>
      </div>
      <div class="tab-pane fade" id="notes"><h2 class="fs-5">Notes</h2><p><?= nl2br(esc($project['notes'] ?: 'No notes')) ?></p><h2 class="fs-5 mt-4">Status History</h2><div class="list-group"><?php foreach($statusHistory as $history): ?><div class="list-group-item"><?= esc($history['old_status'] ?: 'None') ?> → <?= esc($history['new_status']) ?> <small><?= esc($history['changed_at']) ?></small></div><?php endforeach ?></div></div>
    </div></div></div>
  </div></div>
</main>
