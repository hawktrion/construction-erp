<main class="app-main">
  <div class="app-content-header"><div class="container-fluid"><h1 class="fs-3 mb-0">My Profile</h1></div></div>
  <div class="app-content"><div class="container-fluid">
    <?php if ($message = session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc($message) ?></div><?php endif ?>
    <?php if ($message = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($message) ?></div><?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <div class="card"><div class="card-body">
      <form method="post" action="<?= site_url('profile') ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label" for="profileName">Name *</label><input id="profileName" name="name" maxlength="150" class="form-control" value="<?= esc(old('name', $user['name'])) ?>" required></div>
          <div class="col-md-6"><label class="form-label" for="profileEmail">Email *</label><input id="profileEmail" name="email" type="email" maxlength="150" class="form-control" value="<?= esc(old('email', $user['email'])) ?>" required></div>
          <div class="col-md-6"><label class="form-label" for="profilePassword">New password</label><input id="profilePassword" name="password" type="password" minlength="8" maxlength="72" class="form-control" autocomplete="new-password" placeholder="Leave blank to keep current password"></div>
          <div class="col-md-6"><label class="form-label" for="profilePasswordConfirm">Confirm new password</label><input id="profilePasswordConfirm" name="password_confirm" type="password" maxlength="72" class="form-control" autocomplete="new-password"></div>
        </div>
        <div class="mt-4"><button class="btn btn-primary" type="submit">Save Profile</button></div>
      </form>
    </div></div>
  </div></div>
</main>
