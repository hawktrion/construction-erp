<?php

namespace App\Controllers;

use App\Models\BillModel;
use App\Models\ProjectModel;
use App\Models\SiteModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Dompdf\Dompdf;
use Dompdf\Options;

class Bills extends BaseController
{
    private const PER_PAGE = 15;
    private const ACTIVE_PAID_SQL = "(SELECT COALESCE(SUM(bp.amount), 0) FROM payments bp WHERE bp.bill_id = b.id AND bp.payment_type = 'bill' AND bp.status = 'active')";

    private function canManageFinance(): bool
    {
        return in_array((string) session()->get('role'), ['Admin', 'Accountant'], true);
    }

    private function render(string $view, array $data): string
    {
        return view('layout/header', $data)
            . view('layout/sidebar', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }

    private function formData(): array
    {
        $db = db_connect();

        return [
            'clients' => $db->table('clients')->orderBy('name')->get()->getResultArray(),
            'projects' => (new ProjectModel())->where('deleted_at', null)->orderBy('name')->findAll(),
            'sites' => (new SiteModel())->where('deleted_at', null)->orderBy('name')->findAll(),
        ];
    }

    private function validateBill(?int $billId = null): array
    {
        $errors = [];
        $fields = [
            'client_id', 'project_id', 'site_id', 'bill_date', 'due_date', 'description',
            'notes', 'payment_terms', 'discount_type', 'discount_value', 'additional_charges',
            'gst_enabled', 'gst_mode', 'gst_rate', 'gst_amount', 'status',
        ];
        foreach ($fields as $field) {
            $value = $this->request->getPost($field);
            if ($value !== null && !is_scalar($value)) {
                $errors[$field] = 'Enter a single valid value.';
            }
        }
        if ($errors !== []) {
            return [$errors, [], []];
        }

        $clientId = (int) $this->request->getPost('client_id');
        $projectId = (int) $this->request->getPost('project_id');
        $siteId = (int) $this->request->getPost('site_id');
        $client = db_connect()->table('clients')->where('id', $clientId)->get()->getRowArray();
        $project = (new ProjectModel())->find($projectId);
        $status = (string) $this->request->getPost('status');
        $billDate = trim((string) $this->request->getPost('bill_date'));
        $dueDate = trim((string) $this->request->getPost('due_date'));

        if (!$client) {
            $errors['client_id'] = 'Select an existing client.';
        }
        if (!$project) {
            $errors['project_id'] = 'Select an existing project.';
        } elseif (!empty($project['client_id']) && (int) $project['client_id'] !== $clientId) {
            $errors['client_id'] = 'Select the client assigned to this project.';
        }
        if ($siteId > 0 && !(new SiteModel())->where(['id' => $siteId, 'project_id' => $projectId])->first()) {
            $errors['site_id'] = 'Select a site that belongs to the selected project.';
        }
        if (!in_array($status, ['draft', 'unpaid'], true)) {
            $errors['status'] = 'Select Draft or Unpaid.';
        }
        if (!$this->isValidDate($billDate)) {
            $errors['bill_date'] = 'Enter a valid bill date.';
        }
        if ($dueDate !== '' && (!$this->isValidDate($dueDate) || ($billDate !== '' && $dueDate < $billDate))) {
            $errors['due_date'] = 'Enter a valid due date on or after the bill date.';
        }
        if (mb_strlen((string) $this->request->getPost('description')) > 5000
            || mb_strlen((string) $this->request->getPost('notes')) > 5000
            || mb_strlen((string) $this->request->getPost('payment_terms')) > 2000) {
            $errors['description'] = 'Description, notes, or payment terms exceed the allowed length.';
        }

        $discountType = (string) $this->request->getPost('discount_type');
        $discountValue = $this->numericPost('discount_value', 0);
        $charges = $this->numericPost('additional_charges', 0);
        $gstEnabled = $this->request->getPost('gst_enabled') === '1';
        $gstMode = (string) $this->request->getPost('gst_mode');
        $gstRate = $this->numericPost('gst_rate', 0);
        $gstFixedAmount = $this->numericPost('gst_amount', 0);
        if (!in_array($discountType, ['fixed', 'percentage'], true)) {
            $errors['discount_type'] = 'Select a valid discount type.';
        }
        if ($discountValue < 0 || $discountValue > 9999999999999 || ($discountType === 'percentage' && $discountValue > 100)) {
            $errors['discount_value'] = 'Enter a valid discount amount or percentage.';
        }
        if ($charges < 0 || $charges > 9999999999999) {
            $errors['additional_charges'] = 'Additional charges cannot be negative.';
        }
        if ($gstEnabled && $gstMode === 'percentage' && ($gstRate < 0 || $gstRate > 100)) {
            $errors['gst_rate'] = 'GST rate must be between 0 and 100 percent.';
        }
        if (!in_array($gstMode, ['percentage', 'fixed'], true)) {
            $errors['gst_mode'] = 'Select a valid GST calculation type.';
        }
        if ($gstEnabled && $gstMode === 'fixed' && ($gstFixedAmount < 0 || $gstFixedAmount > 9999999999999)) {
            $errors['gst_amount'] = 'GST amount cannot be negative.';
        }

        $postedItems = $this->request->getPost('items');
        if (!is_array($postedItems) || $postedItems === []) {
            $errors['items'] = 'Add at least one billing item.';
            $postedItems = [];
        }
        $items = [];
        $subtotal = 0.0;
        foreach ($postedItems as $index => $item) {
            if (!is_array($item)) {
                $errors['items'] = 'Each billing item must be valid.';
                continue;
            }
            $description = trim((string) ($item['description'] ?? ''));
            $quantityRaw = trim((string) ($item['quantity'] ?? ''));
            $unit = trim((string) ($item['unit'] ?? ''));
            $rateRaw = trim((string) ($item['rate'] ?? ''));
            $amountRaw = trim((string) ($item['amount'] ?? ''));
            $quantity = $quantityRaw === '' ? null : (is_numeric($quantityRaw) ? (float) $quantityRaw : -1);
            $rate = $rateRaw === '' ? 0.0 : (is_numeric($rateRaw) ? (float) $rateRaw : -1);
            $amount = is_numeric($amountRaw) ? round((float) $amountRaw, 2) : -1.0;

            if ($description === '' || mb_strlen($description) > 255) {
                $errors['items.' . $index . '.description'] = 'Enter an item description of up to 255 characters.';
            }
            if ($quantity !== null && ($quantity <= 0 || $quantity > 999999999)) {
                $errors['items.' . $index . '.quantity'] = 'Quantity must be greater than zero.';
            }
            if ($quantity !== null && $unit === '') {
                $errors['items.' . $index . '.unit'] = 'Select a unit when entering a quantity.';
            }
            if (mb_strlen($unit) > 30) {
                $errors['items.' . $index . '.unit'] = 'Unit cannot exceed 30 characters.';
            }
            if ($rate < 0 || $rate > 9999999999999) {
                $errors['items.' . $index . '.rate'] = 'Enter a valid non-negative rate.';
            }
            if ($amount <= 0 || $amount > 9999999999999) {
                $errors['items.' . $index . '.amount'] = 'Enter an item amount greater than zero.';
            }

            $amount = max(0, $amount);
            $subtotal += $amount;
            $items[] = [
                'description' => $description,
                'quantity' => $quantity,
                'unit' => $unit !== '' ? $unit : null,
                'rate' => round(max(0, $rate), 2),
                'amount' => $amount,
                'line_total' => $amount,
                'sort_order' => (int) $index,
            ];
        }
        $subtotal = round($subtotal, 2);
        $discountAmount = $discountType === 'percentage'
            ? round($subtotal * $discountValue / 100, 2)
            : round($discountValue, 2);
        if ($discountAmount > $subtotal) {
            $errors['discount_value'] = 'Discount cannot exceed the item subtotal.';
        }
        $gstAmount = $gstEnabled
            ? ($gstMode === 'fixed' ? round($gstFixedAmount, 2) : round(($subtotal - $discountAmount + $charges) * $gstRate / 100, 2))
            : 0.0;
        $grandTotal = round($subtotal - $discountAmount + $charges + $gstAmount, 2);
        if ($grandTotal <= 0) {
            $errors['discount_value'] = 'Grand total must be greater than zero.';
        }

        return [
            $errors,
            [
                'client_id' => $clientId,
                'project_id' => $projectId,
                'site_id' => $siteId > 0 ? $siteId : null,
                'bill_date' => $billDate,
                'due_date' => $dueDate !== '' ? $dueDate : null,
                'description' => trim((string) $this->request->getPost('description')) ?: null,
                'notes' => trim((string) $this->request->getPost('notes')) ?: null,
                'payment_terms' => trim((string) $this->request->getPost('payment_terms')) ?: null,
                'subtotal' => $subtotal,
                'amount' => $subtotal,
                'discount' => $discountAmount,
                'discount_type' => $discountType,
                'discount_value' => round($discountValue, 2),
                'other_charges' => round($charges, 2),
                'additional_charges' => round($charges, 2),
                'gst_enabled' => $gstEnabled ? 1 : 0,
                'gst_mode' => $gstMode,
                'gst_rate' => $gstEnabled && $gstMode === 'percentage' ? round($gstRate, 2) : 0,
                'gst_amount' => $gstAmount,
                'tax' => $gstAmount,
                'total' => $grandTotal,
                'status' => $status,
            ],
            $items,
        ];
    }

    private function numericPost(string $field, float $default): float
    {
        $value = trim((string) $this->request->getPost($field));

        return $value === '' ? $default : (is_numeric($value) ? (float) $value : -1.0);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function addItems(int $billId, array $items): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($items as &$item) {
            $item['bill_id'] = $billId;
            $item['created_at'] = $now;
            $item['updated_at'] = $now;
        }
        unset($item);
        db_connect()->table('bill_items')->insertBatch($items);
    }

    private function paidAmount(int $billId): float
    {
        $row = db_connect()->table('payments')
            ->selectSum('amount')
            ->where('bill_id', $billId)
            ->where('payment_type', 'bill')
            ->where('status', 'active')
            ->get()->getRow();

        return round((float) ($row->amount ?? 0), 2);
    }

    private function billStatus(array $bill, float $paid): string
    {
        if (($bill['status'] ?? '') === 'cancelled') {
            return 'cancelled';
        }
        if (($bill['status'] ?? '') === 'draft') {
            return 'draft';
        }
        if ($paid >= (float) $bill['total'] && (float) $bill['total'] > 0) {
            return 'paid';
        }
        if (!empty($bill['due_date']) && $bill['due_date'] < date('Y-m-d')) {
            return 'overdue';
        }
        if ($paid > 0) {
            return 'partially_paid';
        }

        return 'unpaid';
    }

    private function syncPaidAndStatus(int $billId): void
    {
        $bill = db_connect()->table('bills')->where('id', $billId)->get()->getRowArray();
        if (!$bill) {
            return;
        }
        $paid = $this->paidAmount($billId);
        (new BillModel())->update($billId, [
            'paid_amount' => $paid,
            'status' => $this->billStatus($bill, $paid),
        ]);
    }

    private function generateBillNumber(): string
    {
        $model = new BillModel();
        do {
            $number = 'BILL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        } while ($model->where('bill_number', $number)->first());

        return $number;
    }

    public function index(): string
    {
        $status = trim((string) $this->request->getGet('status'));
        $search = trim((string) $this->request->getGet('q'));
        $projectId = max(0, (int) $this->request->getGet('project_id'));
        $builder = db_connect()->table('bills b')
            ->select(
                "b.*, p.name project_name, s.name site_name, c.name client_name, "
                . self::ACTIVE_PAID_SQL . " AS ledger_paid_amount,
                CASE WHEN b.status = 'cancelled' THEN 'cancelled'
                     WHEN b.status = 'draft' THEN 'draft'
                     WHEN " . self::ACTIVE_PAID_SQL . " >= b.total AND b.total > 0 THEN 'paid'
                     WHEN b.due_date IS NOT NULL AND b.due_date < '" . date('Y-m-d') . "' AND " . self::ACTIVE_PAID_SQL . " < b.total THEN 'overdue'
                     WHEN " . self::ACTIVE_PAID_SQL . " > 0 THEN 'partially_paid'
                     ELSE 'unpaid' END AS display_status",
                false
            )
            ->join('projects p', 'p.id = b.project_id')
            ->join('sites s', 's.id = b.site_id', 'left')
            ->join('clients c', 'c.id = b.client_id', 'left');
        if (in_array($status, ['draft', 'unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'], true)) {
            if ($status === 'draft' || $status === 'cancelled') {
                $builder->where('b.status', $status);
            } elseif ($status === 'paid') {
                $builder->where(self::ACTIVE_PAID_SQL . ' >= b.total AND b.total > 0', null, false);
            } elseif ($status === 'overdue') {
                $builder->where('b.status !=', 'cancelled')
                    ->where('b.status !=', 'draft')
                    ->where(self::ACTIVE_PAID_SQL . ' < b.total', null, false)
                    ->where('b.due_date <', date('Y-m-d'));
            } elseif ($status === 'partially_paid') {
                $builder->where(self::ACTIVE_PAID_SQL . ' > 0 AND ' . self::ACTIVE_PAID_SQL . ' < b.total', null, false)
                    ->where('(b.due_date IS NULL OR b.due_date >= ' . db_connect()->escape(date('Y-m-d')) . ')', null, false);
            } else {
                $builder->where(self::ACTIVE_PAID_SQL . ' = 0', null, false)
                    ->where('b.status !=', 'cancelled')
                    ->where('b.status !=', 'draft')
                    ->where('(b.due_date IS NULL OR b.due_date >= ' . db_connect()->escape(date('Y-m-d')) . ')', null, false);
            }
        }
        if ($projectId > 0) {
            $builder->where('b.project_id', $projectId);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('b.bill_number', $search)
                ->orLike('p.name', $search)
                ->orLike('c.name', $search)
                ->orLike('b.description', $search)
                ->groupEnd();
        }
        $total = (int) (clone $builder)->countAllResults();
        $totalPages = (int) ceil($total / self::PER_PAGE);
        $page = max(1, (int) $this->request->getGet('page'));
        $page = $totalPages > 0 ? min($page, $totalPages) : 1;
        $bills = $builder->orderBy('b.created_at', 'DESC')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)
            ->get()->getResultArray();

        return $this->render('bills/index', [
            'bills' => $bills,
            'projects' => (new ProjectModel())->orderBy('name')->findAll(),
            'status' => $status,
            'search' => $search,
            'projectId' => $projectId,
            'total' => $total,
            'totalPages' => $totalPages,
            'currentPage' => $page,
            'queryParams' => array_filter(['q' => $search, 'status' => $status, 'project_id' => $projectId]),
        ]);
    }

    public function show(int $billId): string
    {
        $bill = $this->findBill($billId);
        $bill['items'] = db_connect()->table('bill_items')->where('bill_id', $billId)->orderBy('sort_order')->orderBy('id')->get()->getResultArray();
        $payments = db_connect()->table('payments')
            ->where('bill_id', $billId)
            ->where('payment_type', 'bill')
            ->orderBy('payment_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
        $paid = $this->paidAmount($billId);
        $bill['status'] = $this->billStatus($bill, $paid);

        return $this->render('bills/show', [
            'bill' => $bill,
            'items' => $bill['items'],
            'payments' => $payments,
            'paid' => $paid,
            'balance' => max(0, round((float) $bill['total'] - $paid, 2)),
        ]);
    }

    public function create()
    {
        if (!$this->canManageFinance()) {
            return redirect()->to(site_url('bills'))->with('error', 'Permission denied.');
        }
        if ($this->request->is('POST')) {
            [$errors, $data, $items] = $this->validateBill();
            if ($errors !== []) {
                return redirect()->back()->withInput()->with('errors', $errors);
            }
            $data['bill_number'] = $this->generateBillNumber();
            $data['created_by'] = (int) session()->get('user_id');
            $db = db_connect();
            $db->transStart();
            $model = new BillModel();
            $model->insert($data);
            $billId = (int) $model->getInsertID();
            if ($billId > 0) {
                $this->addItems($billId, $items);
                $this->syncPaidAndStatus($billId);
            }
            $db->transComplete();
            if ($billId === 0 || $db->transStatus() === false) {
                log_message('error', 'Bill create failed: {error}', ['error' => json_encode($db->error())]);
                return redirect()->back()->withInput()->with('error', 'Could not save bill. Please retry.');
            }

            return redirect()->to(site_url('bills/' . $billId))->with('success', 'Bill created successfully.');
        }

        return $this->render('bills/form', array_merge($this->formData(), ['bill' => null, 'items' => []]));
    }

    public function edit(int $billId)
    {
        if (!$this->canManageFinance()) {
            return redirect()->to(site_url('bills'))->with('error', 'Permission denied.');
        }
        $bill = $this->findBill($billId);
        $bill['status'] = $this->billStatus($bill, $this->paidAmount($billId));
        if ($bill['status'] === 'paid' || $bill['status'] === 'cancelled') {
            return redirect()->back()->with('error', 'Paid or cancelled bills cannot be edited.');
        }
        $items = db_connect()->table('bill_items')->where('bill_id', $billId)->orderBy('sort_order')->orderBy('id')->get()->getResultArray();
        if ($this->request->is('POST')) {
            [$errors, $data, $newItems] = $this->validateBill($billId);
            if ($errors !== []) {
                return redirect()->back()->withInput()->with('errors', $errors);
            }
            $db = db_connect();
            $db->transBegin();
            $db->query('SELECT id FROM bills WHERE id = ? FOR UPDATE', [$billId]);
            $paid = $this->paidAmount($billId);
            if ($data['total'] < $paid) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('errors', ['total' => 'The grand total cannot be less than payments already recorded.']);
            }
            $data['paid_amount'] = $paid;
            $data['status'] = $this->billStatus(array_merge($bill, $data), $paid);
            (new BillModel())->update($billId, $data);
            $db->table('bill_items')->where('bill_id', $billId)->delete();
            $this->addItems($billId, $newItems);
            if (!$db->transStatus()) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Could not update bill. Please retry.');
            }
            if (!$db->transCommit()) {
                return redirect()->back()->withInput()->with('error', 'Could not update bill. Please retry.');
            }

            return redirect()->to(site_url('bills/' . $billId))->with('success', 'Bill updated successfully.');
        }

        return $this->render('bills/form', array_merge($this->formData(), ['bill' => $bill, 'items' => $items]));
    }

    public function delete(int $billId)
    {
        if (!$this->canManageFinance()) {
            return redirect()->to(site_url('bills'))->with('error', 'Permission denied.');
        }
        $db = db_connect();
        $db->transBegin();
        $db->query('SELECT id FROM bills WHERE id = ? FOR UPDATE', [$billId]);
        $this->findBill($billId);
        $hasPaymentHistory = $db->table('payments')->where('bill_id', $billId)->where('payment_type', 'bill')->countAllResults() > 0;
        if ($hasPaymentHistory) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Bills with payment history cannot be deleted.');
        }
        $db->table('bill_items')->where('bill_id', $billId)->delete();
        $deleted = (new BillModel())->delete($billId);
        if (!$deleted || !$db->transStatus()) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Could not delete bill.');
        }
        if (!$db->transCommit()) {
            return redirect()->back()->with('error', 'Could not delete bill.');
        }

        return redirect()->to(site_url('bills'))->with('success', 'Bill deleted successfully.');
    }

    public function pay(int $billId)
    {
        if (!$this->canManageFinance()) {
            return redirect()->to(site_url('bills'))->with('error', 'Permission denied.');
        }
        $bill = $this->findBill($billId);
        if (in_array($bill['status'], ['draft', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'Payments cannot be recorded for this bill.');
        }
        foreach (['amount', 'payment_date', 'payment_method', 'reference', 'notes'] as $field) {
            $value = $this->request->getPost($field);
            if ($value !== null && !is_scalar($value)) {
                return redirect()->back()->with('errors', [$field => 'Enter a single valid value.']);
            }
        }
        $amountRaw = trim((string) $this->request->getPost('amount'));
        $amount = is_numeric($amountRaw) ? round((float) $amountRaw, 2) : -1;
        $paymentDate = trim((string) $this->request->getPost('payment_date'));
        $method = trim((string) $this->request->getPost('payment_method'));
        $db = db_connect();
        $db->transBegin();
        $db->query('SELECT id FROM bills WHERE id = ? FOR UPDATE', [$billId]);
        $paid = $this->paidAmount($billId);
        $balance = round((float) $bill['total'] - $paid, 2);
        $errors = [];
        if ($amount <= 0) {
            $errors['amount'] = 'Payment amount must be greater than zero.';
        } elseif ($amount > $balance) {
            $errors['amount'] = 'Payment amount cannot exceed the remaining balance.';
        }
        if (!$this->isValidDate($paymentDate)) {
            $errors['payment_date'] = 'Enter a valid payment date.';
        }
        if ($method === '' || mb_strlen($method) > 50) {
            $errors['payment_method'] = 'Enter a payment method of up to 50 characters.';
        }
        $reference = trim((string) $this->request->getPost('reference'));
        $notes = trim((string) $this->request->getPost('notes'));
        if (mb_strlen($reference) > 100 || mb_strlen($notes) > 1000) {
            $errors['reference'] = 'Reference or notes exceed the allowed length.';
        }
        if ($errors !== []) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db->table('payments')->insert([
            'payment_reference' => 'BILLPAY-' . $billId . '-' . strtoupper(bin2hex(random_bytes(4))),
            'payment_type' => 'bill',
            'payment_date' => $paymentDate,
            'bill_id' => $billId,
            'project_id' => $bill['project_id'],
            'site_id' => $bill['site_id'],
            'payee' => $bill['client_name'] ?? null,
            'amount' => $amount,
            'payment_method' => $method,
            'transaction_reference' => $reference ?: null,
            'remarks' => $notes ?: null,
            'status' => 'active',
            'created_by' => (int) session()->get('user_id'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if ($db->affectedRows() === 0) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Could not record the payment.');
        }
        $this->syncPaidAndStatus($billId);
        if (!$db->transStatus()) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Could not record the payment.');
        }
        if (!$db->transCommit()) {
            return redirect()->back()->withInput()->with('error', 'Could not record the payment.');
        }

        return redirect()->to(site_url('bills/' . $billId))->with('success', 'Payment recorded successfully.');
    }

    public function pdf(int $billId)
    {
        $bill = $this->findBill($billId);
        $bill['items'] = db_connect()->table('bill_items')->where('bill_id', $billId)->orderBy('sort_order')->orderBy('id')->get()->getResultArray();
        $bill['paid_amount'] = $this->paidAmount($billId);
        $bill['status'] = $this->billStatus($bill, (float) $bill['paid_amount']);
        $bill['outstanding'] = max(0, round((float) $bill['total'] - (float) $bill['paid_amount'], 2));
        $bill['amount_words'] = $this->amountInWords((float) $bill['total']);

        $settings = [];
        foreach (db_connect()->table('settings')->get()->getResultArray() as $setting) {
            $settings[$setting['setting_key']] = $setting['setting_value'];
        }
        $logoPath = '';
        if (!empty($settings['company_logo'])) {
            $candidate = realpath(WRITEPATH . $settings['company_logo']);
            $writePath = realpath(WRITEPATH);
            if ($candidate !== false && $writePath !== false && str_starts_with($candidate, $writePath . DIRECTORY_SEPARATOR) && is_file($candidate)) {
                $mime = mime_content_type($candidate) ?: 'image/png';
                $logoPath = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($candidate));
            }
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('bills/pdf', [
            'bill' => $bill,
            'settings' => $settings,
            'logoPath' => $logoPath,
        ]));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $download = $this->request->getGet('download') === '1';

        return $dompdf->stream($bill['bill_number'] . '.pdf', ['Attachment' => $download]);
    }

    private function findBill(int $billId): array
    {
        $bill = db_connect()->table('bills b')
            ->select('b.*, p.name project_name, p.location project_location, p.address project_address, s.name site_name, s.address site_address, c.name client_name, c.contact_person client_contact_person, c.phone client_phone, c.email client_email, c.billing_address client_address, c.gst_number client_gst_number')
            ->join('projects p', 'p.id = b.project_id')
            ->join('sites s', 's.id = b.site_id', 'left')
            ->join('clients c', 'c.id = b.client_id', 'left')
            ->where('b.id', $billId)
            ->get()->getRowArray();
        if (!$bill) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $bill;
    }

    private function amountInWords(float $amount): string
    {
        $paise = (int) round($amount * 100);
        $rupees = intdiv($paise, 100);
        $fraction = $paise % 100;
        $words = $this->integerToWords($rupees) . ' rupees';
        if ($fraction > 0) {
            $words .= ' and ' . $this->integerToWords($fraction) . ' paise';
        }

        return ucfirst($words) . ' only';
    }

    private function integerToWords(int $number): string
    {
        $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
        if ($number < 20) {
            return $ones[$number] ?: 'zero';
        }
        if ($number < 100) {
            return $tens[intdiv($number, 10)] . ($number % 10 ? ' ' . $ones[$number % 10] : '');
        }
        foreach ([10000000 => 'crore', 100000 => 'lakh', 1000 => 'thousand', 100 => 'hundred'] as $value => $label) {
            if ($number >= $value) {
                $whole = intdiv($number, $value);
                $remainder = $number % $value;
                return $this->integerToWords($whole) . ' ' . $label . ($remainder ? ' ' . $this->integerToWords($remainder) : '');
            }
        }

        return 'zero';
    }
}
