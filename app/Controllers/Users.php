<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Users extends BaseController
{
    private const ROLES = ['Admin', 'Project Manager', 'Site Engineer', 'Accountant', 'Staff'];
    private const PER_PAGE = 20;

    private function render(string $view, array $data = []): string
    {
        return view('layout/header', $data)
            . view('layout/sidebar', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }

    public function index(): string
    {
        $search = $this->queryString('search');
        $status = $this->queryString('status');
        $role = $this->queryString('role');
        $filters = ['search' => $search, 'status' => $status, 'role' => $role];
        $filterErrors = [];

        if ($status !== '' && !in_array($status, ['active', 'inactive'], true)) {
            $filterErrors['status'] = 'Select a valid status.';
        }
        if ($role !== '' && !in_array($role, self::ROLES, true)) {
            $filterErrors['role'] = 'Select a valid role.';
        }

        $model = new UserModel();
        $applyFilters = static function (UserModel $query) use ($filters, $filterErrors): void {
            if ($filters['search'] !== '') {
                $query->groupStart()
                    ->like('name', $filters['search'])
                    ->orLike('email', $filters['search'])
                    ->groupEnd();
            }
            if ($filters['status'] !== '' && !isset($filterErrors['status'])) {
                $query->where('status', $filters['status']);
            }
            if ($filters['role'] !== '' && !isset($filterErrors['role'])) {
                $query->where('role', $filters['role']);
            }
        };

        $countQuery = new UserModel();
        $applyFilters($countQuery);
        $total = $countQuery->countAllResults();

        $page = max(1, (int) $this->queryString('page'));
        $totalPages = (int) ceil($total / self::PER_PAGE);
        if ($totalPages > 0) {
            $page = min($page, $totalPages);
        }

        $applyFilters($model);
        $users = $model->orderBy('name', 'ASC')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)
            ->find();

        return $this->render('users/index', [
            'users' => $users,
            'filters' => $filters,
            'filterErrors' => $filterErrors,
            'roles' => self::ROLES,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'queryParams' => array_filter($filters, static fn (string $value): bool => $value !== ''),
        ]);
    }

    public function create()
    {
        return $this->render('users/form', [
            'user' => null,
            'roles' => self::ROLES,
            'errors' => [],
        ]);
    }

    public function show(int $userId): string
    {
        $user = (new UserModel())->find($userId);
        if (!$user) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->render('users/show', ['user' => $user]);
    }

    public function edit(int $userId)
    {
        return $this->save($userId);
    }

    public function save(?int $userId = null)
    {
        $model = new UserModel();
        $user = $userId === null ? null : $model->find($userId);
        if ($userId !== null && !$user) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($this->request->is('GET')) {
            return $this->render('users/form', [
                'user' => $user,
                'roles' => self::ROLES,
                'errors' => [],
            ]);
        }
        if (!$this->request->is('POST')) {
            return $this->response->setStatusCode(405);
        }

        foreach (['name', 'email', 'password', 'password_confirm', 'role', 'status'] as $field) {
            $value = $this->request->getPost($field);
            if ($value !== null && !is_scalar($value)) {
                return redirect()->back()->withInput()->with('errors', [
                    $field => 'Enter a single valid value.',
                ]);
            }
        }

        $name = trim((string) $this->request->getPost('name'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $role = trim((string) $this->request->getPost('role'));
        $status = trim((string) $this->request->getPost('status'));
        $rules = [
            'name' => 'required|max_length[150]',
            'email' => 'required|valid_email|max_length[150]',
            'role' => 'required|in_list[' . implode(',', self::ROLES) . ']',
            'status' => 'required|in_list[active,inactive]',
        ];
        $errors = [];
        if ($user === null || $password !== '') {
            $rules['password'] = 'required|min_length[8]|max_length[72]';
            $rules['password_confirm'] = 'required|matches[password]';
        } elseif ((string) $this->request->getPost('password_confirm') !== '') {
            $errors['password_confirm'] = 'Enter a new password before confirming it.';
        }

        if (!$this->validate($rules)) {
            $errors = array_merge($errors, $this->validator->getErrors());
        }

        $existing = $model->where('email', $email)->first();
        if ($existing && (int) $existing['id'] !== (int) ($user['id'] ?? 0)) {
            $errors['email'] = 'This email address is already in use.';
        }

        $actorId = (int) session()->get('user_id');
        if ($user !== null && (int) $user['id'] === $actorId
            && ($role !== $user['role'] || $status !== $user['status'])) {
            $errors['status'] = 'You cannot change your own account role or status.';
        }

        if ($user !== null && $user['role'] === 'Admin' && $user['status'] === 'active'
            && ($role !== 'Admin' || $status !== 'active')
            && $this->activeAdminCount() <= 1) {
            $errors['role'] = 'The last active administrator cannot be deactivated or demoted.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data = [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => $status,
        ];
        if ($password !== '') {
            if (strlen($password) > 72) {
                return redirect()->back()->withInput()->with('errors', [
                    'password' => 'Password must be no more than 72 bytes.',
                ]);
            }
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($passwordHash === false) {
                log_message('error', 'Password hashing failed while saving user account.');
                return redirect()->back()->withInput()->with('error', 'Could not securely save the password.');
            }
            $data['password_hash'] = $passwordHash;
        }

        if ($user === null) {
            $insertSql = 'INSERT INTO users (' . implode(', ', array_keys($data)) . ') VALUES ('
                . implode(', ', array_fill(0, count($data), '?')) . ')';
            log_message('debug', 'Creating user with SQL template: ' . $insertSql);

            $saved = $model->insert($data);
            if (!$saved) {
                log_message('debug', 'User insert failed: ' . json_encode([
                    'model_errors' => $model->errors(),
                    'database_error' => db_connect()->error(),
                ]));
            } else {
                log_message('debug', 'User insert succeeded with ID ' . $model->getInsertID() . '.');
            }
        } else {
            $saved = $model->update((int) $user['id'], $data);
        }

        if (!$saved) {
            $modelErrors = $model->errors();
            if ($modelErrors !== []) {
                return redirect()->back()->withInput()->with('errors', $modelErrors);
            }
            log_message('error', 'User save failed: ' . json_encode($modelErrors));
            return redirect()->back()->withInput()->with('error', 'Could not save the user. Please try again.');
        }

        return redirect()->to(site_url('users'))->with('success', $user === null
            ? 'User created successfully.'
            : 'User updated successfully.');
    }

    public function status(int $userId)
    {
        $model = new UserModel();
        $user = $model->find($userId);
        if (!$user) {
            throw PageNotFoundException::forPageNotFound();
        }

        $status = $this->request->getPost('status');
        if (!is_scalar($status) || !in_array((string) $status, ['active', 'inactive'], true)) {
            return redirect()->to(site_url('users'))->with('error', 'Select a valid account status.');
        }
        $status = (string) $status;
        if ($status === $user['status']) {
            return redirect()->to(site_url('users'))->with('error', 'The account already has that status.');
        }
        if ((int) $user['id'] === (int) session()->get('user_id')) {
            return redirect()->to(site_url('users'))->with('error', 'You cannot change your own account status.');
        }
        if ($user['role'] === 'Admin' && $user['status'] === 'active' && $status === 'inactive'
            && $this->activeAdminCount() <= 1) {
            return redirect()->to(site_url('users'))->with('error', 'The last active administrator cannot be deactivated.');
        }
        if (!$model->update($userId, ['status' => $status])) {
            return redirect()->to(site_url('users'))->with('error', 'Could not update the account status.');
        }

        return redirect()->to(site_url('users'))->with('success', 'User account status updated.');
    }

    public function delete(int $userId)
    {
        $model = new UserModel();
        $user = $model->find($userId);
        if (!$user) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($userId === (int) session()->get('user_id')) {
            return redirect()->to(site_url('users'))->with('error', 'You cannot delete your own account.');
        }
        if ($user['role'] === 'Admin' && $user['status'] === 'active' && $this->activeAdminCount() <= 1) {
            return redirect()->to(site_url('users'))->with('error', 'The last active administrator cannot be deleted.');
        }

        $references = [
            'project_assignments' => ['user_id'],
            'user_roles' => ['user_id'],
            'user_project_assignments' => ['user_id'],
            'project_users' => ['user_id', 'created_by'],
            'site_users' => ['user_id', 'created_by'],
            'projects' => ['project_manager_id', 'created_by', 'updated_by'],
            'sites' => ['site_engineer_id', 'site_supervisor_id', 'created_by', 'updated_by'],
            'bills' => ['created_by'],
            'bill_payments' => ['created_by'],
            'expenses' => ['created_by', 'approved_by'],
            'payments' => ['created_by'],
            'advances' => ['created_by'],
            'attachments' => ['uploaded_by'],
            'audit_logs' => ['user_id'],
            'project_documents' => ['uploaded_by'],
            'site_documents' => ['uploaded_by'],
            'site_photos' => ['uploaded_by'],
            'project_activities' => ['performed_by'],
            'site_activities' => ['performed_by'],
            'project_status_history' => ['changed_by'],
            'site_status_history' => ['changed_by'],
            'project_milestones' => ['responsible_user_id', 'created_by'],
            'site_milestones' => ['responsible_user_id', 'created_by'],
            'notifications' => ['user_id'],
        ];
        $db = db_connect();
        foreach ($references as $table => $columns) {
            if (!$db->tableExists($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if ($db->fieldExists($column, $table)
                    && $db->table($table)->where($column, $userId)->countAllResults() > 0) {
                    return redirect()->to(site_url('users'))->with(
                        'error',
                        'This user is referenced by existing records and cannot be deleted. Deactivate the account instead.'
                    );
                }
            }
        }

        if (!$model->delete($userId)) {
            log_message('error', 'User deletion failed for user ID ' . $userId . '.');
            return redirect()->to(site_url('users'))->with('error', 'Could not delete the user.');
        }

        return redirect()->to(site_url('users'))->with('success', 'User deleted successfully.');
    }

    private function activeAdminCount(): int
    {
        return (new UserModel())->where(['role' => 'Admin', 'status' => 'active'])->countAllResults();
    }

    private function queryString(string $field): string
    {
        $value = $this->request->getGet($field);
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
