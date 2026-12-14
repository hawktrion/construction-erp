<?php

namespace App\Controllers;

use App\Models\VendorModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Vendors extends BaseController
{
    private function render(string $view, array $data = []): string
    {
        return view('layout/header', $data)
            . view('layout/sidebar', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }

    public function index(): string
    {
        $query = trim((string) $this->request->getGet('q'));
        $sort = (string) $this->request->getGet('sort');
        $sort = in_array($sort, ['name', 'category', 'created_at'], true) ? $sort : 'name';
        $direction = strtoupper((string) $this->request->getGet('direction'));
        $direction = in_array($direction, ['ASC', 'DESC'], true) ? $direction : 'ASC';

        $model = new VendorModel();
        if ($query !== '') {
            $model->groupStart()
                ->like('name', $query)
                ->orLike('contact_name', $query)
                ->orLike('phone', $query)
                ->orLike('email', $query)
                ->orLike('gst_number', $query)
                ->groupEnd();
        }

        $vendors = $model->orderBy($sort, $direction)->paginate(15, 'vendors');
        $pager = $model->pager;
        $pager->only(['q', 'sort', 'direction']);

        return $this->render('vendors/index', compact('vendors', 'pager', 'query', 'sort', 'direction'));
    }

    public function create()
    {
        if (!$this->request->is('POST')) {
            return $this->render('vendors/form', ['vendor' => null]);
        }

        $data = $this->vendorInput();
        if (!$this->validateData($data, $this->vendorRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new VendorModel();
        if (!$model->insert($data)) {
            $this->logDatabaseError('create');
            return redirect()->back()->withInput()->with('error', 'Could not save vendor. Please review the information and try again.');
        }

        return redirect()->to(site_url('vendors'))->with('success', 'Vendor created successfully.');
    }

    public function show(int $id): string
    {
        $vendor = (new VendorModel())->find($id);
        if (!$vendor) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();
        $bills = $db->table('bills b')
            ->select('b.id, b.bill_number, b.bill_date, b.due_date, b.total, b.status, p.name AS project_name, s.name AS site_name')
            ->join('projects p', 'p.id = b.project_id')
            ->join('sites s', 's.id = b.site_id', 'left')
            ->where('b.vendor_id', $id)
            ->orderBy('b.bill_date', 'DESC')
            ->get()
            ->getResultArray();
        $expenses = $db->table('expenses e')
            ->select('e.id, e.title, e.expense_date, e.total_amount, e.approval_status, e.payment_status, p.name AS project_name, s.name AS site_name')
            ->join('projects p', 'p.id = e.project_id')
            ->join('sites s', 's.id = e.site_id', 'left')
            ->where('e.vendor_id', $id)
            ->orderBy('e.expense_date', 'DESC')
            ->orderBy('e.id', 'DESC')
            ->get()
            ->getResultArray();
        $advances = $db->table('advances')
            ->select('id, advance_reference, advance_date, amount, remaining_amount, payment_method')
            ->where('vendor_id', $id)
            ->where('advance_type', 'vendor')
            ->orderBy('advance_date', 'DESC')
            ->get()
            ->getResultArray();

        return $this->render('vendors/show', compact('vendor', 'bills', 'expenses', 'advances'));
    }

    public function edit(int $id)
    {
        $model = new VendorModel();
        $vendor = $model->find($id);
        if (!$vendor) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!$this->request->is('POST')) {
            return $this->render('vendors/form', compact('vendor'));
        }

        $data = $this->vendorInput($vendor);
        if (!$this->validateData($data, $this->vendorRules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (!$model->update($id, $data)) {
            $this->logDatabaseError('update');
            return redirect()->back()->withInput()->with('error', 'Could not update vendor. Please review the information and try again.');
        }

        return redirect()->to(site_url('vendors/' . $id))->with('success', 'Vendor updated successfully.');
    }

    public function delete(int $id)
    {
        $model = new VendorModel();
        if (!$model->find($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();
        $billCount = $db->table('bills')->where('vendor_id', $id)->countAllResults();
        $expenseCount = $db->table('expenses')->where('vendor_id', $id)->countAllResults();
        $advanceCount = $db->table('advances')
            ->where('vendor_id', $id)
            ->where('advance_type', 'vendor')
            ->countAllResults();
        if ($billCount > 0 || $expenseCount > 0 || $advanceCount > 0) {
            return redirect()->to(site_url('vendors'))
                ->with('error', 'This vendor cannot be deleted because bills, expenses or vendor advances are linked to it.');
        }

        if (!$model->delete($id)) {
            $this->logDatabaseError('delete');
            return redirect()->to(site_url('vendors'))->with('error', 'Could not delete vendor. Please try again.');
        }

        return redirect()->to(site_url('vendors'))->with('success', 'Vendor deleted successfully.');
    }

    private function vendorInput(?array $current = null): array
    {
        $fields = ['name', 'contact_name', 'phone', 'email', 'address', 'gst_number', 'bank_details', 'category', 'notes'];
        $posted = $this->request->getPost($fields);
        $data = [];

        foreach ($fields as $field) {
            $value = trim((string) ($posted[$field] ?? ''));
            if ($field === 'email' && $value !== '') {
                $value = strtolower($value);
            } elseif ($field === 'gst_number' && $value !== '') {
                $value = strtoupper($value);
            }
            $data[$field] = $value === '' ? null : $value;
        }

        return $data;
    }

    private function vendorRules(?int $ignoreId = null): array
    {
        $uniqueRule = static function (string $field) use ($ignoreId): string {
            return $ignoreId === null
                ? 'is_unique[vendors.' . $field . ']'
                : 'is_unique[vendors.' . $field . ',id,' . $ignoreId . ']';
        };

        return [
            'name' => 'required|max_length[100]',
            'contact_name' => 'permit_empty|max_length[150]',
            'phone' => 'permit_empty|max_length[30]|regex_match[/^\\+?[0-9](?:[\\s().-]*[0-9]){6,14}$/]|' . $uniqueRule('phone'),
            'email' => 'permit_empty|valid_email|max_length[150]|' . $uniqueRule('email'),
            'address' => 'permit_empty',
            'gst_number' => 'permit_empty|max_length[50]|regex_match[/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/]|' . $uniqueRule('gst_number'),
            'bank_details' => 'permit_empty',
            'category' => 'permit_empty|max_length[100]',
            'notes' => 'permit_empty',
        ];
    }

    private function logDatabaseError(string $operation): void
    {
        $error = \Config\Database::connect()->error();
        log_message('error', 'Vendor {operation} failed: {message}', [
            'operation' => $operation,
            'message' => $error['message'] ?? 'Unknown database error',
        ]);
    }
}
