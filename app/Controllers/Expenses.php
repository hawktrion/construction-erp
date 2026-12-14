<?php

namespace App\Controllers;

use App\Models\ExpenseModel;
use App\Models\ProjectModel;
use App\Models\SiteModel;
use App\Models\VendorModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;

class Expenses extends BaseController
{
    private const PER_PAGE = 15;
    private const MAX_AMOUNT_CENTS = 999999999999999;
    private const RECEIPT_MAX_SIZE_KB = 5120;
    private const RECEIPT_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
    private const RECEIPT_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    public function index(): string
    {
        $filters = [
            'search' => $this->queryString('search'),
            'date_from' => $this->queryString('date_from'),
            'date_to' => $this->queryString('date_to'),
            'project_id' => $this->queryString('project_id'),
            'site_id' => $this->queryString('site_id'),
            'vendor_id' => $this->queryString('vendor_id'),
            'category_id' => $this->queryString('category_id'),
            'payment_status' => $this->queryString('payment_status'),
            'approval_status' => $this->queryString('approval_status'),
        ];
        $filterErrors = [];

        if (strlen($filters['search']) > 200) {
            $filterErrors['search'] = 'Search text cannot exceed 200 characters.';
        }

        foreach (['date_from', 'date_to'] as $dateField) {
            if ($filters[$dateField] !== '' && !$this->isValidDate($filters[$dateField])) {
                $filterErrors[$dateField] = 'Enter a valid date.';
            }
        }

        if ($filters['date_from'] !== '' && $filters['date_to'] !== ''
            && $this->isValidDate($filters['date_from'])
            && $this->isValidDate($filters['date_to'])
            && $filters['date_from'] > $filters['date_to']) {
            $filterErrors['date_to'] = 'The end date must be on or after the start date.';
        }

        foreach (['project_id', 'site_id', 'vendor_id', 'category_id'] as $idField) {
            if ($filters[$idField] !== '' && (!ctype_digit($filters[$idField]) || (int) $filters[$idField] < 1)) {
                $filterErrors[$idField] = 'Select a valid option.';
            }
        }

        if ($filters['payment_status'] !== '' && !in_array($filters['payment_status'], ['paid', 'unpaid'], true)) {
            $filterErrors['payment_status'] = 'Select a valid payment status.';
        }
        if ($filters['approval_status'] !== '' && !in_array($filters['approval_status'], ['pending', 'approved', 'rejected'], true)) {
            $filterErrors['approval_status'] = 'Select a valid approval status.';
        }

        $db = db_connect();
        $applyFilters = function (BaseBuilder $builder) use ($filters, $filterErrors): void {
            $this->applyFilters($builder, $filters, $filterErrors);
        };

        $countBuilder = $db->table('expenses e')
            ->join('projects p', 'p.id = e.project_id')
            ->join('sites s', 's.id = e.site_id', 'left')
            ->join('vendors v', 'v.id = e.vendor_id', 'left');
        $applyFilters($countBuilder);
        $total = (int) $countBuilder->countAllResults();

        $summaryBuilder = $db->table('expenses e')
            ->select('COALESCE(SUM(e.total_amount), 0) AS filtered_total', false)
            ->join('projects p', 'p.id = e.project_id')
            ->join('sites s', 's.id = e.site_id', 'left')
            ->join('vendors v', 'v.id = e.vendor_id', 'left');
        $applyFilters($summaryBuilder);
        $filteredTotal = (float) $summaryBuilder->get()->getRow()->filtered_total;

        $expenseSummaries = [];
        $summaryGroups = [
            'projects' => ['e.project_id', 'p.name'],
            'sites' => ['e.site_id', "COALESCE(s.name, 'No site')", 's.name'],
            'categories' => ['e.category_id', 'c.name'],
        ];
        foreach ($summaryGroups as $key => $group) {
            $groupBuilder = $db->table('expenses e')
                ->select(
                    $group[0] . ' AS group_id, ' . $group[1] . ' AS group_label, COUNT(e.id) AS expense_count, COALESCE(SUM(e.total_amount), 0) AS total',
                    false
                )
                ->join('projects p', 'p.id = e.project_id')
                ->join('sites s', 's.id = e.site_id', 'left')
                ->join('expense_categories c', 'c.id = e.category_id')
                ->join('vendors v', 'v.id = e.vendor_id', 'left')
                ->groupBy($group[0]);
            if (isset($group[2])) {
                $groupBuilder->groupBy($group[2]);
            } elseif ($key === 'projects') {
                $groupBuilder->groupBy('p.name');
            } else {
                $groupBuilder->groupBy('c.name');
            }
            $applyFilters($groupBuilder);
            $expenseSummaries[$key] = $groupBuilder->orderBy('total', 'DESC')->get()->getResultArray();
        }

        $page = max(1, (int) $this->queryString('page'));
        $totalPages = (int) ceil($total / self::PER_PAGE);
        if ($totalPages > 0) {
            $page = min($page, $totalPages);
        }

        $listBuilder = $db->table('expenses e')
            ->select(
                "e.*, COALESCE(NULLIF(e.reference_number, ''), NULLIF(e.transaction_reference, ''), CONCAT('EXP-', e.id)) AS expense_number,
                p.name AS project_name, s.name AS site_name, c.name AS category_name, v.name AS vendor_label",
                false
            )
            ->join('projects p', 'p.id = e.project_id')
            ->join('sites s', 's.id = e.site_id', 'left')
            ->join('expense_categories c', 'c.id = e.category_id')
            ->join('vendors v', 'v.id = e.vendor_id', 'left');
        $applyFilters($listBuilder);
        $expenses = $listBuilder
            ->orderBy('e.expense_date', 'DESC')
            ->orderBy('e.id', 'DESC')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)
            ->get()->getResultArray();

        $siteQuery = db_connect()->table('sites s')
            ->select('s.id, s.name, p.name AS project_name')
            ->join('projects p', 'p.id = s.project_id')
            ->where('s.deleted_at', null)
            ->orderBy('p.name')->orderBy('s.name');

        return $this->render('expenses/index', [
            'expenses' => $expenses,
            'filters' => $filters,
            'filterErrors' => $filterErrors,
            'projects' => (new ProjectModel())->orderBy('name')->findAll(),
            'sites' => $siteQuery->get()->getResultArray(),
            'vendors' => (new VendorModel())->orderBy('name')->findAll(),
            'categories' => $db->table('expense_categories')->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'filteredTotal' => $filteredTotal,
            'expenseSummaries' => $expenseSummaries,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'queryParams' => array_filter($filters, static fn (string $value): bool => $value !== ''),
        ]);
    }

    public function create()
    {
        $expense = null;
        return $this->render('expenses/form', $this->formData($expense));
    }

    public function edit(int $expenseId)
    {
        $expense = (new ExpenseModel())->find($expenseId);
        if (!$expense) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->render('expenses/form', $this->formData($expense));
    }

    public function save(?int $expenseId = null)
    {
        $model = new ExpenseModel();
        $expense = $expenseId === null ? null : $model->find($expenseId);
        if ($expenseId !== null && !$expense) {
            throw PageNotFoundException::forPageNotFound();
        }

        

        foreach (['title', 'project_id', 'site_id', 'vendor_id', 'category_id', 'expense_date', 'amount', 'tax', 'discount', 'payment_status', 'payment_method', 'reference_number', 'description'] as $field) {
            $value = $this->request->getPost($field);
            if ($value !== null && !is_scalar($value)) {
                return redirect()->back()->withInput()->with('errors', [
                    $field => 'Enter a single valid value.',
                ]);
            }
        }

        $receipt = $this->request->getFile('receipt');
        if ($receipt !== null && !($receipt instanceof UploadedFile)) {
            return redirect()->back()->withInput()->with('error', 'Upload one receipt file at a time.');
        }
        $hasReceipt = $receipt !== null && $receipt->getError() !== UPLOAD_ERR_NO_FILE;
        $rules = [
            'title' => 'required|max_length[150]',
            'project_id' => 'required|is_natural_no_zero',
            'site_id' => 'permit_empty|is_natural_no_zero',
            'vendor_id' => 'permit_empty|is_natural_no_zero',
            'category_id' => 'required|is_natural_no_zero',
            'expense_date' => 'required|valid_date[Y-m-d]',
            'amount' => 'required|numeric|greater_than[0]|less_than_equal_to[9999999999999]',
            'tax' => 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[9999999999999]',
            'discount' => 'permit_empty|numeric|greater_than_equal_to[0]|less_than_equal_to[9999999999999]',
            'payment_status' => 'required|in_list[paid,unpaid]',
            'payment_method' => 'permit_empty|max_length[50]',
            'reference_number' => 'permit_empty|max_length[50]',
            'description' => 'permit_empty|max_length[5000]',
        ];
        if ($hasReceipt) {
            $rules['receipt'] = 'uploaded[receipt]|max_size[receipt,' . self::RECEIPT_MAX_SIZE_KB
                . ']|ext_in[receipt,' . implode(',', self::RECEIPT_EXTENSIONS) . ']'
                . '|mime_in[receipt,' . implode(',', self::RECEIPT_MIMES) . ']';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $post = [
            'title' => $this->postString('title'),
            'project_id' => $this->postString('project_id'),
            'site_id' => $this->postString('site_id'),
            'vendor_id' => $this->postString('vendor_id'),
            'category_id' => $this->postString('category_id'),
            'expense_date' => $this->postString('expense_date'),
            'amount' => $this->postString('amount'),
            'tax' => $this->postString('tax') ?: '0',
            'discount' => $this->postString('discount') ?: '0',
            'payment_status' => $this->postString('payment_status'),
            'payment_method' => $this->postString('payment_method'),
            'reference_number' => $this->postString('reference_number'),
            'description' => $this->postString('description'),
        ];
        $errors = [];
        $db = db_connect();
        $reference = $post['reference_number'] !== '' ? $post['reference_number'] : null;

        if ($post['title'] === '') {
            $errors['title'] = 'Expense title is required.';
        }
        if ($reference !== null) {
            $duplicateReference = $db->table('expenses')
                ->groupStart()
                ->where('reference_number', $reference)
                ->orWhere('transaction_reference', $reference)
                ->groupEnd();
            if ($expense !== null) {
                $duplicateReference->where('id !=', (int) $expense['id']);
            }
            if ($duplicateReference->countAllResults() > 0) {
                $errors['reference_number'] = 'This expense reference is already in use.';
            }
        }

        $project = (new ProjectModel())->find((int) $post['project_id']);
        if (!$project) {
            $errors['project_id'] = 'Select an existing project.';
        }
        $categoryExists = $db->table('expense_categories')
            ->where(['id' => (int) $post['category_id'], 'status' => 'active'])
            ->countAllResults();
        if (!$categoryExists) {
            $errors['category_id'] = 'Select an active expense category.';
        }

        $site = null;
        if ($post['site_id'] !== '') {
            $site = (new SiteModel())->where([
                'id' => (int) $post['site_id'],
                'project_id' => (int) $post['project_id'],
            ])->first();
            if (!$site) {
                $errors['site_id'] = 'Select a site that belongs to the selected project.';
            }
        }

        $vendor = null;
        if ($post['vendor_id'] !== '') {
            $vendor = (new VendorModel())->find((int) $post['vendor_id']);
            if (!$vendor) {
                $errors['vendor_id'] = 'Select an existing vendor.';
            }
        }

        $amountCents = $this->moneyToCents($post['amount']);
        $taxCents = $this->moneyToCents($post['tax']);
        $discountCents = $this->moneyToCents($post['discount']);
        if ($amountCents === null || $amountCents <= 0 || $amountCents > self::MAX_AMOUNT_CENTS) {
            $errors['amount'] = 'Enter an amount greater than zero with no more than two decimal places.';
        }
        if ($taxCents === null || $taxCents > self::MAX_AMOUNT_CENTS) {
            $errors['tax'] = 'Enter a valid tax amount with no more than two decimal places.';
        }
        if ($discountCents === null || $discountCents > self::MAX_AMOUNT_CENTS) {
            $errors['discount'] = 'Enter a valid discount with no more than two decimal places.';
        }
        if ($amountCents !== null && $taxCents !== null && $discountCents !== null
            && $discountCents > $amountCents + $taxCents) {
            $errors['discount'] = 'Discount cannot exceed the amount plus tax.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $totalCents = $amountCents + $taxCents - $discountCents;
        if ($totalCents > self::MAX_AMOUNT_CENTS) {
            return redirect()->back()->withInput()->with('errors', [
                'tax' => 'The calculated total exceeds the supported amount.',
            ]);
        }
        if ($totalCents <= 0) {
            return redirect()->back()->withInput()->with('errors', [
                'discount' => 'Discount cannot make the expense total zero or negative.',
            ]);
        }

        $data = [
            'title' => $post['title'],
            'project_id' => (int) $post['project_id'],
            'site_id' => $site ? (int) $site['id'] : null,
            'vendor_id' => $vendor ? (int) $vendor['id'] : null,
            'vendor_name' => $vendor['name'] ?? ($expense !== null && empty($expense['vendor_id']) ? ($expense['vendor_name'] ?? null) : null),
            'category_id' => (int) $post['category_id'],
            'expense_date' => $post['expense_date'],
            'amount' => $this->centsToMoney($amountCents),
            'subtotal' => $this->centsToMoney($amountCents),
            'tax' => $this->centsToMoney($taxCents),
            'discount' => $this->centsToMoney($discountCents),
            'total_amount' => $this->centsToMoney($totalCents),
            'reference_number' => $reference,
            'transaction_reference' => $reference,
            'description' => $post['description'] !== '' ? $post['description'] : null,
            'payment_status' => $post['payment_status'],
            'payment_method' => $post['payment_method'] !== '' ? $post['payment_method'] : null,
        ];
        if ($expense === null) {
            $data['approval_status'] = 'pending';
            $data['created_by'] = session()->get('user_id');
        }

        $removeIds = $expense === null ? [] : $this->requestedAttachmentRemovals((int) $expense['id'], $errors);
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $newAttachment = null;
        if ($hasReceipt) {
            $newAttachment = $this->storeReceipt($receipt);
            if ($newAttachment === null) {
                return redirect()->back()->withInput()->with('error', 'The receipt could not be uploaded. Please try again.');
            }
        }

        $oldAttachments = [];
        if ($removeIds !== []) {
            $oldAttachments = $db->table('attachments')
                ->where('entity_type', 'expense')->where('entity_id', (int) $expense['id'])
                ->whereIn('id', $removeIds)->get()->getResultArray();
        }

        if (!$db->transBegin()) {
            if ($newAttachment !== null) {
                $this->removeStoredFile($newAttachment['stored_name']);
            }
            return redirect()->back()->withInput()->with('error', 'Could not start the expense database transaction.');
        }
        try {
            $saved = $expense === null
                ? $model->insert($data)
                : $model->update((int) $expense['id'], $data);
            $savedExpenseId = $expense === null ? (int) $model->getInsertID() : (int) $expense['id'];

            if ($saved && $newAttachment !== null) {
                $saved = $db->table('attachments')->insert([
                    'entity_type' => 'expense',
                    'entity_id' => $savedExpenseId,
                    'original_name' => $newAttachment['original_name'],
                    'stored_name' => $newAttachment['stored_name'],
                    'mime_type' => $newAttachment['mime_type'],
                    'file_size' => $newAttachment['file_size'],
                    'uploaded_by' => session()->get('user_id'),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            if ($saved && $removeIds !== []) {
                $saved = $db->table('attachments')
                    ->where('entity_type', 'expense')->where('entity_id', $savedExpenseId)
                    ->whereIn('id', $removeIds)->delete();
            }
        } catch (DatabaseException $e) {
            $db->transRollback();
            if ($newAttachment !== null) {
                $this->removeStoredFile($newAttachment['stored_name']);
            }
            log_message('error', 'Expense database save failed: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Could not save the expense because of a database error. Please try again.');
        }

        if (!$saved) {
            $db->transRollback();
            if ($newAttachment !== null) {
                $this->removeStoredFile($newAttachment['stored_name']);
            }
            $saveErrors = $model->errors();
            log_message('error', 'Expense save failed for expense ID ' . $savedExpenseId . '.');
            return redirect()->back()->withInput()->with(
                'errors',
                $saveErrors !== [] ? $saveErrors : ['expense' => 'Could not save the expense. Please check the information and try again.']
            );
        }

        $committed = $db->transCommit();
        if (!$committed) {
            $db->transRollback();
        }
        if (!$committed || !$db->transStatus()) {
            if ($newAttachment !== null) {
                $this->removeStoredFile($newAttachment['stored_name']);
            }
            return redirect()->back()->withInput()->with('error', 'Could not save the expense because the database transaction failed.');
        }

        foreach ($oldAttachments as $attachment) {
            $this->removeStoredFile((string) $attachment['stored_name']);
        }

        $message = $expense === null ? 'Expense submitted for approval.' : 'Expense updated successfully.';
        return redirect()->to(site_url('expenses/' . $savedExpenseId))->with('success', $message);
    }

    public function show(int $expenseId): string
    {
        $expense = $this->findWithRelations($expenseId);
        if (!$expense) {
            throw PageNotFoundException::forPageNotFound();
        }

        $attachments = db_connect()->table('attachments')
            ->where(['entity_type' => 'expense', 'entity_id' => $expenseId])
            ->orderBy('created_at', 'DESC')->get()->getResultArray();
        $payments = db_connect()->table('payments')
            ->where('expense_id', $expenseId)->orderBy('payment_date', 'DESC')->get()->getResultArray();

        return $this->render('expenses/show', [
            'expense' => $expense,
            'attachments' => $attachments,
            'payments' => $payments,
            'hasPayments' => $payments !== [],
        ]);
    }

    public function delete(int $expenseId)
    {
        $model = new ExpenseModel();
        $expense = $model->find($expenseId);
        if (!$expense) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = db_connect();
        if ($db->table('payments')->where('expense_id', $expenseId)->countAllResults() > 0) {
            return redirect()->to(site_url('expenses/' . $expenseId))
                ->with('error', 'This expense has payment records and cannot be deleted.');
        }

        $attachments = $db->table('attachments')
            ->where(['entity_type' => 'expense', 'entity_id' => $expenseId])
            ->get()->getResultArray();

        if (!$db->transBegin()) {
            return redirect()->to(site_url('expenses/' . $expenseId))
                ->with('error', 'Could not start the expense database transaction.');
        }
        try {
            $deletedAttachments = $db->table('attachments')
                ->where(['entity_type' => 'expense', 'entity_id' => $expenseId])->delete();
            $deletedExpense = $deletedAttachments && $model->delete($expenseId);
        } catch (DatabaseException $e) {
            $db->transRollback();
            log_message('error', 'Expense deletion database error for expense ID ' . $expenseId . ': ' . $e->getMessage());
            return redirect()->to(site_url('expenses/' . $expenseId))
                ->with('error', 'Could not delete the expense because of a database error.');
        }

        if (!$deletedExpense) {
            $db->transRollback();
            log_message('error', 'Expense deletion failed for expense ID ' . $expenseId . '.');
            return redirect()->to(site_url('expenses/' . $expenseId))
                ->with('error', 'Could not delete the expense. Please try again.');
        }

        $committed = $db->transCommit();
        if (!$committed) {
            $db->transRollback();
        }
        if (!$committed || !$db->transStatus()) {
            return redirect()->to(site_url('expenses/' . $expenseId))
                ->with('error', 'Could not delete the expense because the database transaction failed.');
        }

        foreach ($attachments as $attachment) {
            $this->removeStoredFile((string) $attachment['stored_name']);
        }

        return redirect()->to(site_url('expenses'))->with('success', 'Expense deleted successfully.');
    }

    public function approval(int $expenseId)
    {
        if (!in_array((string) session()->get('role'), ['Admin', 'Accountant'], true)) {
            return redirect()->back()->with('error', 'Permission denied.');
        }
        $model = new ExpenseModel();
        $expense = $model->find($expenseId);
        if (!$expense) {
            throw PageNotFoundException::forPageNotFound();
        }

        $status = $this->postString('status');
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return redirect()->back()->with('error', 'Invalid approval status.');
        }
        if ($expense['approval_status'] !== 'pending') {
            return redirect()->to(site_url('expenses/' . $expenseId))
                ->with('error', 'Only pending expenses can be approved or rejected.');
        }
        $model->skipValidation(true);
        if (!$model->update($expenseId, [
            'approval_status' => $status,
            'approved_by' => session()->get('user_id'),
        ])) {
            return redirect()->back()->with('error', 'Could not update the expense approval status.');
        }

        return redirect()->to(site_url('expenses/' . $expenseId))->with('success', 'Expense status updated.');
    }

    public function sites(int $projectId)
    {
        if (!(new ProjectModel())->find($projectId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $sites = (new SiteModel())->select('id, name, code')
            ->where('project_id', $projectId)->orderBy('name')->findAll();

        return $this->response->setJSON(['sites' => $sites]);
    }

    public function attachmentDownload(int $attachmentId)
    {
        $attachment = db_connect()->table('attachments')
            ->where(['id' => $attachmentId, 'entity_type' => 'expense'])
            ->get()->getRowArray();
        if (!$attachment) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = $this->storedFilePath((string) $attachment['stored_name']);
        if ($path === null || !is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null)->setFileName($attachment['original_name']);
    }

    private function applyFilters(BaseBuilder $builder, array $filters, array $filterErrors): void
    {
        $search = $filters['search'];
        if ($search !== '' && !isset($filterErrors['search'])) {
            $builder->groupStart()
                ->like('e.title', $search)
                ->orLike('e.reference_number', $search)
                ->orLike('e.transaction_reference', $search)
                ->orLike('p.name', $search)
                ->orLike('s.name', $search)
                ->orLike('v.name', $search);
            if (preg_match('/^EXP-(\d+)$/i', $search, $matches) === 1) {
                $builder->orWhere('e.id', (int) $matches[1]);
            } elseif (ctype_digit($search)) {
                $builder->orWhere('e.id', (int) $search);
            }
            $builder->groupEnd();
        }

        $validDateRange = !isset($filterErrors['date_from']) && !isset($filterErrors['date_to']);
        if ($filters['date_from'] !== '' && $validDateRange) {
            $builder->where('e.expense_date >=', $filters['date_from']);
        }
        if ($filters['date_to'] !== '' && $validDateRange) {
            $builder->where('e.expense_date <=', $filters['date_to']);
        }
        foreach (['project_id', 'site_id', 'vendor_id', 'category_id'] as $idField) {
            if ($filters[$idField] !== '' && !isset($filterErrors[$idField])) {
                $builder->where('e.' . $idField, (int) $filters[$idField]);
            }
        }
        if ($filters['payment_status'] !== '' && !isset($filterErrors['payment_status'])) {
            $builder->where('e.payment_status', $filters['payment_status']);
        }
        if ($filters['approval_status'] !== '' && !isset($filterErrors['approval_status'])) {
            $builder->where('e.approval_status', $filters['approval_status']);
        }
    }

    private function formData(?array $expense): array
    {
        $categories = db_connect()->table('expense_categories')
            ->where('status', 'active')->orderBy('name')->get()->getResultArray();

        return [
            'expense' => $expense,
            'projects' => (new ProjectModel())->orderBy('name')->findAll(),
            'sites' => $expense
                ? (new SiteModel())->where('project_id', (int) $expense['project_id'])->orderBy('name')->findAll()
                : [],
            'vendors' => (new VendorModel())->orderBy('name')->findAll(),
            'categories' => $categories,
            'attachments' => $expense
                ? db_connect()->table('attachments')
                    ->where(['entity_type' => 'expense', 'entity_id' => (int) $expense['id']])
                    ->orderBy('created_at', 'DESC')->get()->getResultArray()
                : [],
            'siteLookupUrl' => site_url('expenses/projects'),
        ];
    }

    private function findWithRelations(int $expenseId): ?array
    {
        $expense = db_connect()->table('expenses e')
            ->select(
                "e.*, COALESCE(NULLIF(e.reference_number, ''), NULLIF(e.transaction_reference, ''), CONCAT('EXP-', e.id)) AS expense_number,
                p.name AS project_name, s.name AS site_name, c.name AS category_name, v.name AS vendor_label,
                creator.name AS created_by_name, approver.name AS approved_by_name",
                false
            )
            ->join('projects p', 'p.id = e.project_id')
            ->join('sites s', 's.id = e.site_id', 'left')
            ->join('expense_categories c', 'c.id = e.category_id')
            ->join('vendors v', 'v.id = e.vendor_id', 'left')
            ->join('users creator', 'creator.id = e.created_by', 'left')
            ->join('users approver', 'approver.id = e.approved_by', 'left')
            ->where('e.id', $expenseId)->get()->getRowArray();

        return $expense ?: null;
    }

    private function requestedAttachmentRemovals(int $expenseId, array &$errors): array
    {
        $requested = $this->request->getPost('remove_attachments');
        if ($requested === null || $requested === '') {
            return [];
        }
        if (!is_array($requested)) {
            $errors['remove_attachments'] = 'Invalid attachment selection.';
            return [];
        }

        $ids = [];
        foreach ($requested as $id) {
            if (!is_scalar($id) || !ctype_digit((string) $id)) {
                $errors['remove_attachments'] = 'Invalid attachment selection.';
                return [];
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        $ownedIds = db_connect()->table('attachments')
            ->select('id')->where('entity_type', 'expense')->where('entity_id', $expenseId)
            ->whereIn('id', $ids)->get()->getResultArray();
        $ownedIds = array_map(static fn (array $attachment): int => (int) $attachment['id'], $ownedIds);
        if (count($ownedIds) !== count($ids)) {
            $errors['remove_attachments'] = 'One or more selected attachments do not belong to this expense.';
            return [];
        }

        return $ownedIds;
    }

    private function storeReceipt(UploadedFile $file): ?array
    {
        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'expenses';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            log_message('error', 'Unable to create the expense upload directory.');
            return null;
        }

        $storedName = $file->getRandomName();
        if (!$file->move($directory, $storedName)) {
            log_message('error', 'Unable to move an uploaded expense receipt.');
            return null;
        }

        return [
            'original_name' => str_replace(["\r", "\n"], '', basename(str_replace('\\', '/', $file->getClientName()))),
            'stored_name' => $storedName,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ];
    }

    private function removeStoredFile(string $storedName): void
    {
        $path = $this->storedFilePath($storedName);
        if ($path !== null && is_file($path) && !unlink($path)) {
            log_message('error', 'Unable to remove expense attachment file ' . $storedName . '.');
        }
    }

    private function storedFilePath(string $storedName): ?string
    {
        if (basename($storedName) !== $storedName
            || preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9_.-]*\.[A-Za-z0-9]+\z/D', $storedName) !== 1) {
            return null;
        }

        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'expenses' . DIRECTORY_SEPARATOR . $storedName;
    }

    private function moneyToCents(string $value): ?int
    {
        if (preg_match('/\A\d+(?:\.\d{1,2})?\z/D', $value) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        $whole = ltrim($whole, '0') ?: '0';
        if (strlen($whole) > 13) {
            return null;
        }

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function centsToMoney(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function postString(string $field): string
    {
        $value = $this->request->getPost($field);
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function queryString(string $field): string
    {
        $value = $this->request->getGet($field);
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function render(string $view, array $data): string
    {
        return view('layout/header', $data)
            . view('layout/sidebar', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }
}
