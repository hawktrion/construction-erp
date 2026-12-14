<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\ProjectModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Clients extends BaseController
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
        $sort = in_array($sort, ['name', 'email', 'created_at'], true) ? $sort : 'name';
        $direction = strtoupper((string) $this->request->getGet('direction'));
        $direction = in_array($direction, ['ASC', 'DESC'], true) ? $direction : 'ASC';

        $model = new ClientModel();
        if ($query !== '') {
            $model->groupStart()
                ->like('name', $query)
                ->orLike('contact_person', $query)
                ->orLike('phone', $query)
                ->orLike('email', $query)
                ->orLike('gst_number', $query)
                ->groupEnd();
        }

        $clients = $model->orderBy($sort, $direction)->paginate(15, 'clients');
        $pager = $model->pager;
        $pager->only(['q', 'sort', 'direction']);

        return $this->render('clients/index', compact('clients', 'pager', 'query', 'sort', 'direction'));
    }

    public function create()
    {
        if (!$this->request->is('POST')) {
            return $this->render('clients/form', ['client' => null]);
        }

        $data = $this->clientInput();
        if (!$this->validateData($data, $this->clientRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new ClientModel();
        if (!$model->insert($data)) {
            $this->logDatabaseError('create');
            return redirect()->back()->withInput()->with('error', 'Could not save client. Please review the information and try again.');
        }

        return redirect()->to(site_url('clients'))->with('success', 'Client created successfully.');
    }

    public function show(int $id): string
    {
        $client = (new ClientModel())->find($id);
        if (!$client) {
            throw PageNotFoundException::forPageNotFound();
        }

        $projects = (new ProjectModel())
            ->where('client_id', $id)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        return $this->render('clients/show', compact('client', 'projects'));
    }

    public function edit(int $id)
    {
        $model = new ClientModel();
        $client = $model->find($id);
        if (!$client) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!$this->request->is('POST')) {
            return $this->render('clients/form', compact('client'));
        }

        $data = $this->clientInput($client);
        if (!$this->validateData($data, $this->clientRules($id))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (!$model->update($id, $data)) {
            $this->logDatabaseError('update');
            return redirect()->back()->withInput()->with('error', 'Could not update client. Please review the information and try again.');
        }

        return redirect()->to(site_url('clients/' . $id))->with('success', 'Client updated successfully.');
    }

    public function delete(int $id)
    {
        $model = new ClientModel();
        if (!$model->find($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $projectCount = \Config\Database::connect()->table('projects')
            ->where('client_id', $id)
            ->countAllResults();
        if ($projectCount > 0) {
            return redirect()->to(site_url('clients'))
                ->with('error', 'This client cannot be deleted because one or more projects are linked to it.');
        }

        if (!$model->delete($id)) {
            $this->logDatabaseError('delete');
            return redirect()->to(site_url('clients'))->with('error', 'Could not delete client. Please try again.');
        }

        return redirect()->to(site_url('clients'))->with('success', 'Client deleted successfully.');
    }

    private function clientInput(?array $current = null): array
    {
        $fields = [
            'name',
            'contact_person',
            'phone',
            'email',
            'billing_address',
            'site_address',
            'gst_number',
            'notes',
        ];
        $posted = $this->request->getPost($fields);
        $data = [];

        foreach ($fields as $field) {
            $value = trim((string) ($posted[$field] ?? ''));
            if ($field === 'email' && $value !== '') {
                $value = strtolower($value);
            }
            $data[$field] = $value === '' ? null : $value;
        }

        return $data;
    }

    private function clientRules(?int $ignoreId = null): array
    {
        $emailUnique = $ignoreId === null
            ? 'is_unique[clients.email]'
            : 'is_unique[clients.email,id,' . $ignoreId . ']';
        $phoneUnique = $ignoreId === null
            ? 'is_unique[clients.phone]'
            : 'is_unique[clients.phone,id,' . $ignoreId . ']';

        return [
            'name' => 'required|max_length[150]',
            'contact_person' => 'permit_empty|max_length[150]',
            'phone' => 'required_without[email]|permit_empty|max_length[30]|regex_match[/^\\+?[0-9](?:[\\s().-]*[0-9]){6,14}$/]|' . $phoneUnique,
            'email' => 'required_without[phone]|permit_empty|valid_email|max_length[150]|' . $emailUnique,
            'billing_address' => 'permit_empty',
            'site_address' => 'permit_empty',
            'gst_number' => 'permit_empty|max_length[50]',
            'notes' => 'permit_empty',
        ];
    }

    private function logDatabaseError(string $operation): void
    {
        $error = \Config\Database::connect()->error();
        log_message('error', 'Client {operation} failed: {message}', [
            'operation' => $operation,
            'message' => $error['message'] ?? 'Unknown database error',
        ]);
    }
}
