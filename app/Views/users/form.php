<?php
$isEdit = $user !== null;
$errors = session()->getFlashdata('errors') ?? $errors ?? [];
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="fs-3 mb-0"><?= $isEdit ? 'Edit User' : 'Add User' ?></h1>
      <a class="btn btn-outline-secondary" href="<?= site_url('users') ?>"><i class="bi bi-arrow-left me-1"></i>Back to users</a>
    </div>
  </div>
  <div class="app-content">
    <div class="container-fluid">
      <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= esc($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      <?php endif ?>
      <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">Please correct the highlighted fields and submit the form again.</div>
      <?php endif ?>
      <div class="card">
        <div class="card-body">
          <form id="user-form" method="post" action="<?= $isEdit ? site_url('users/' . $user['id'] . '/edit') : site_url('users/create') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="user-name" class="form-label">Full name <span class="text-danger">*</span></label>
                <input id="user-name" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" maxlength="150" value="<?= esc(old('name', $user['name'] ?? '')) ?>" placeholder="Enter full name" required>
                <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= esc($errors['name']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="user-email" class="form-label">Email <span class="text-danger">*</span></label>
                <input id="user-email" name="email" type="email" autocomplete="email" maxlength="150" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= esc(old('email', $user['email'] ?? '')) ?>" placeholder="name@example.com" required>
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= esc($errors['email']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="user-password" class="form-label">Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
                <input id="user-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" <?= $isEdit ? '' : 'required' ?> placeholder="<?= $isEdit ? 'Leave blank to keep the current password' : 'At least 8 characters' ?>">
                <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= esc($errors['password']) ?></div><?php endif ?>
                <?php if ($isEdit): ?><div class="form-text">Leave blank to keep the current password.</div><?php endif ?>
              </div>
              <div class="col-12 col-md-6">
                <label for="user-password-confirm" class="form-label">Confirm password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
                <input id="user-password-confirm" name="password_confirm" type="password" autocomplete="new-password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" <?= $isEdit ? '' : 'required' ?> aria-describedby="user-password-confirm-error">
                <?php if (isset($errors['password_confirm'])): ?><div id="user-password-confirm-error" class="invalid-feedback"><?= esc($errors['password_confirm']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-3">
                <label for="user-role" class="form-label">Role <span class="text-danger">*</span></label>
                <select id="user-role" name="role" class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>" required>
                  <?php foreach ($roles as $role): ?>
                    <option value="<?= esc($role) ?>" <?= old('role', $user['role'] ?? 'Staff') === $role ? 'selected' : '' ?>><?= esc($role) ?></option>
                  <?php endforeach ?>
                </select>
                <?php if (isset($errors['role'])): ?><div class="invalid-feedback"><?= esc($errors['role']) ?></div><?php endif ?>
              </div>
              <div class="col-12 col-md-3">
                <label for="user-status" class="form-label">Status <span class="text-danger">*</span></label>
                <select id="user-status" name="status" class="form-select <?= isset($errors['status']) ? 'is-invalid' : '' ?>" required>
                  <option value="active" <?= old('status', $user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                  <option value="inactive" <?= old('status', $user['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <?php if (isset($errors['status'])): ?><div class="invalid-feedback"><?= esc($errors['status']) ?></div><?php endif ?>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
              <button id="user-submit" class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
              <a class="btn btn-outline-secondary" href="<?= site_url('users') ?>">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
<script>
  const passwordInput = document.getElementById('user-password');
  const passwordConfirmInput = document.getElementById('user-password-confirm');
  const confirmationAlwaysRequired = <?= $isEdit ? 'false' : 'true' ?>;
  const syncPasswordConfirmation = () => {
    passwordConfirmInput.required = confirmationAlwaysRequired || passwordInput.value !== '';
    passwordConfirmInput.setCustomValidity(
      passwordConfirmInput.value !== '' && passwordConfirmInput.value !== passwordInput.value
        ? 'Passwords do not match.'
        : ''
    );
  };
  passwordInput.addEventListener('input', syncPasswordConfirmation);
  passwordConfirmInput.addEventListener('input', syncPasswordConfirmation);
  syncPasswordConfirmation();

  document.getElementById('user-form').addEventListener('submit', () => {
    const button = document.getElementById('user-submit');
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving...';
  });
</script>
