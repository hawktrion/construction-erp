<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\ProjectActivityModel;
use App\Models\ProjectDocumentModel;
use App\Models\ProjectMilestoneModel;
use App\Models\ProjectModel;
use App\Models\ProjectUserModel;
use App\Models\SiteModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Projects extends BaseController
{
    private function render(string $view, array $data = []): string
    {
        return view('layout/header', $data)
            . view('layout/sidebar', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }

    private function actorId(): int
    {
        return (int) session()->get('user_id');
    }

    private function isAdmin(): bool
    {
        return session()->get('role') === 'Admin';
    }

    private function canManageProject(array $project): bool
    {
        if ($this->isAdmin()) return true;
        if ((int) $project['project_manager_id'] === $this->actorId()) return true;
        $assignment = (new ProjectUserModel())
            ->where(['project_id' => $project['id'], 'user_id' => $this->actorId(), 'assignment_status' => 'active'])
            ->first();
        return (bool) $assignment;
    }

    private function logActivity(int $projectId, string $type, string $description): void
    {
        (new ProjectActivityModel())->insert([
            'project_id' => $projectId,
            'activity_type' => $type,
            'description' => $description,
            'performed_by' => $this->actorId(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function generateProjectCode(): string
    {
        $prefix = 'PRJ-' . date('Y');
        $last = (new ProjectModel())->like('project_code', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $number = 1;
        if ($last) {
            $parts = explode('-', (string) $last['project_code']);
            $number = ((int) end($parts)) + 1;
        }
        do {
            $code = $prefix . '-' . str_pad((string) $number++, 4, '0', STR_PAD_LEFT);
        } while ((new ProjectModel())->where('project_code', $code)->first());
        return $code;
    }

    public function index(): string
    {
        $model = new ProjectModel();
        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'status' => trim((string) $this->request->getGet('status')),
            'client_id' => trim((string) $this->request->getGet('client_id')),
            'start_from' => trim((string) $this->request->getGet('start_from')),
            'start_to' => trim((string) $this->request->getGet('start_to')),
            'end_from' => trim((string) $this->request->getGet('end_from')),
            'end_to' => trim((string) $this->request->getGet('end_to')),
        ];
        $sort = (string) $this->request->getGet('sort');
        $sort = in_array($sort, ['project_code','name','client','location','start_date','expected_completion_date','budget','status','created_at'], true) ? $sort : 'created_at';
        $direction = strtoupper((string) $this->request->getGet('direction'));
        $direction = in_array($direction, ['ASC','DESC'], true) ? $direction : 'DESC';

        if ($filters['q'] !== '') {
            $model->groupStart()
                ->like('project_code', $filters['q'])
                ->orLike('name', $filters['q'])
                ->orLike('client', $filters['q'])
                ->orLike('location', $filters['q'])
                ->orLike('address', $filters['q'])
                ->orLike('city', $filters['q'])
                ->groupEnd();
        }
        if ($filters['status'] !== '') $model->where('status', $filters['status']);
        if (ctype_digit($filters['client_id'])) $model->where('client_id', (int) $filters['client_id']);
        if ($filters['start_from'] !== '') $model->where('start_date >=', $filters['start_from']);
        if ($filters['start_to'] !== '') $model->where('start_date <=', $filters['start_to']);
        if ($filters['end_from'] !== '') $model->where('expected_completion_date >=', $filters['end_from']);
        if ($filters['end_to'] !== '') $model->where('expected_completion_date <=', $filters['end_to']);

        $projects = $model->orderBy($sort, $direction)->paginate(15, 'projects');
        $pager = $model->pager;
        $pager->only(['q','status','client_id','start_from','start_to','end_from','end_to','sort','direction']);
        $clients = (new ClientModel())->orderBy('name')->findAll();
        $users = (new UserModel())->where('status','active')->findAll();
        return $this->render('projects/index', compact('projects','pager','filters','sort','direction','clients','users'));
    }

    public function create()
    {
        if ($this->request->is('POST')) {
            $code = trim((string) $this->request->getPost('project_code'));
            $code = $code ?: $this->generateProjectCode();
            $data = [
                'project_code' => $code,
                'name' => trim((string) $this->request->getPost('name')),
                'description' => trim((string) $this->request->getPost('description')),
                'client_id' => $this->request->getPost('client_id') ?: null,
                'client' => trim((string) $this->request->getPost('client')),
                'contact_person' => trim((string) $this->request->getPost('contact_person')),
                'contact_number' => trim((string) $this->request->getPost('contact_number')),
                'email' => trim((string) $this->request->getPost('email')),
                'location' => trim((string) $this->request->getPost('location')),
                'address' => trim((string) $this->request->getPost('address')),
                'city' => trim((string) $this->request->getPost('city')),
                'state' => trim((string) $this->request->getPost('state')),
                'pin_code' => trim((string) $this->request->getPost('pin_code')),
                'start_date' => (string) $this->request->getPost('start_date'),
                'expected_completion_date' => (string) $this->request->getPost('expected_completion_date') ?: null,
                'actual_completion_date' => (string) $this->request->getPost('actual_completion_date') ?: null,
                'budget' => (float) $this->request->getPost('budget'),
                'estimated_cost' => (float) $this->request->getPost('estimated_cost'),
                'contract_amount' => (float) $this->request->getPost('contract_amount'),
                'project_manager_id' => $this->request->getPost('project_manager_id') ?: null,
                'priority' => strtolower(trim((string) $this->request->getPost('priority'))) ?: 'medium',
                'status' => (string) $this->request->getPost('status'),
                'progress' => (int) $this->request->getPost('progress'),
                'notes' => trim((string) $this->request->getPost('notes')),
                'created_by' => $this->actorId(),
                'updated_by' => $this->actorId(),
            ];

            $rules = (new ProjectModel())->validationRules;
            $rules['project_code'] .= '|is_unique[projects.project_code]';
            if (!$this->validateData($data, $rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            if (!empty($data['expected_completion_date']) && $data['expected_completion_date'] < $data['start_date']) {
                return redirect()->back()->withInput()->with('errors', ['expected_completion_date' => 'The end date cannot be earlier than the start date.']);
            }
            if (!empty($data['actual_completion_date']) && $data['actual_completion_date'] < $data['start_date']) {
                return redirect()->back()->withInput()->with('errors', ['actual_completion_date' => 'The actual completion date cannot be earlier than the start date.']);
            }
            if (!is_numeric($data['budget']) || (float) $data['budget'] < 0
                || !is_numeric($data['estimated_cost']) || (float) $data['estimated_cost'] < 0
                || !is_numeric($data['contract_amount']) || (float) $data['contract_amount'] < 0
                || $data['progress'] < 0 || $data['progress'] > 100) {
                return redirect()->back()->withInput()->with('errors', ['budget' => 'Enter valid non-negative financial values and progress from 0 to 100.']);
            }
            if ($data['client_id'] && !(new ClientModel())->find((int) $data['client_id'])) {
                return redirect()->back()->withInput()->with('errors', ['client_id' => 'Select a valid client.']);
            }
            if ($data['project_manager_id'] && !(new UserModel())->where('status','active')->find((int) $data['project_manager_id'])) {
                return redirect()->back()->withInput()->with('errors', ['project_manager_id' => 'Select an active project manager.']);
            }

            $file = $this->request->getFile('document');
            $filePath = null;
            $uploadedFile = null;
            if ($file && $file->isValid()) {
                $allowed = ['pdf','jpg','jpeg','png','doc','docx','xls','xlsx','dwg','txt'];
                if (!in_array(strtolower($file->getExtension()), $allowed, true) || $file->getSize() > 20 * 1024 * 1024) {
                    return redirect()->back()->withInput()->with('errors', ['document' => 'Attachment must be a supported type and no larger than 20 MB.']);
                }
                $uploadedFile = $file;
            } elseif ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                return redirect()->back()->withInput()->with('errors', ['document' => 'The attachment could not be uploaded.']);
            }

            $db = \Config\Database::connect();
            $db->transStart();
            $model = new ProjectModel();
            if (!$model->insert($data)) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Could not save project. Check required fields and unique codes.');
            }
            $id = (int) $model->getInsertID();
            if ($uploadedFile) {
                $directory = WRITEPATH . 'uploads/projects';
                if (!is_dir($directory)) mkdir($directory, 0755, true);
                $name = $uploadedFile->getRandomName();
                if (!$uploadedFile->move($directory, $name)) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'Could not upload the project attachment.');
                }
                $filePath = 'projects/' . $name;
                if (!(new ProjectDocumentModel())->insert([
                    'project_id'=>$id,'site_id'=>null,'document_category'=>trim((string)$this->request->getPost('document_category')) ?: 'Other',
                    'document_name'=>trim((string)$this->request->getPost('document_name')) ?: $uploadedFile->getClientName(),
                    'file_path'=>$filePath,'file_type'=>$uploadedFile->getClientMimeType(),'file_size'=>$uploadedFile->getSize(),
                    'description'=>trim((string)$this->request->getPost('document_description')),'uploaded_by'=>$this->actorId(),'uploaded_at'=>date('Y-m-d H:i:s'),
                ])) {
                    $db->transRollback();
                    @unlink(WRITEPATH . 'uploads/' . $filePath);
                    return redirect()->back()->withInput()->with('error', 'Could not save the project attachment.');
                }
            }
            $this->logActivity($id, 'project_created', 'Project created');
            $db->transComplete();
            if ($db->transStatus() === false) {
                if ($filePath) @unlink(WRITEPATH . 'uploads/' . $filePath);
                return redirect()->back()->withInput()->with('error', 'Could not save project because the database operation failed.');
            }
            return redirect()->to(site_url('projects/' . $id))->with('success', 'Project created successfully.');
        }
        $clients = (new ClientModel())->orderBy('name')->findAll();
        $users = (new UserModel())->where('status', 'active')->orderBy('name')->findAll();
        return $this->render('projects/form', ['project'=>null, 'clients'=>$clients, 'users'=>$users]);
    }

    public function show(int $id): string
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->to(site_url('projects'))->with('error','Permission denied.');
        $siteModel = new SiteModel();
        $sites = $siteModel->where('project_id', $id)->findAll();
        $team = $this->dbTeam('project_users', 'project_id', $id);
        $documents = (new ProjectDocumentModel())->where(['project_id'=>$id])->where('deleted_at', null)->orderBy('uploaded_at','DESC')->findAll();
        $activities = (new ProjectActivityModel())->where('project_id', $id)->orderBy('created_at','DESC')->findAll();
        $milestones = (new ProjectMilestoneModel())->where('project_id', $id)->orderBy('start_date','ASC')->findAll();
        $clients = (new ClientModel())->orderBy('name')->findAll();
        $users = (new UserModel())->where('status','active')->orderBy('name')->findAll();
        $db = \Config\Database::connect();
        $statusHistory = $db->table('project_status_history')->where('project_id',$id)->orderBy('changed_at','DESC')->get()->getResultArray();
        $expenses = $db->table('expenses')
            ->select("expenses.*, COALESCE(reference_number, transaction_reference, CONCAT('EXP-', id)) AS expense_number", false)
            ->where('project_id',$id)->orderBy('expense_date','DESC')->limit(50)->get()->getResultArray();
        $expenseSummary = $db->table('expenses')
            ->select('COALESCE(SUM(total_amount),0) AS total, COUNT(id) AS count', false)
            ->where('project_id',$id)->get()->getRowArray();
        return $this->render('projects/show', compact('project','sites','team','documents','activities','milestones','clients','users','statusHistory','expenses','expenseSummary'));
    }

    private function dbTeam(string $table, string $scope, int $id): array
    {
        $db = \Config\Database::connect();
        $roleColumn = $table === 'project_users' ? 'project_role' : 'site_role';
        return $db->table($table)
            ->select($table . '.*, users.name, users.email, users.status')
            ->join('users', 'users.id = ' . $table . '.user_id')
            ->where($table . '.' . $scope, $id)
            ->orderBy($table . '.assignment_status', 'DESC')
            ->get()->getResultArray();
    }

    public function edit(int $id)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project) && !$this->isAdmin()) return redirect()->to(site_url('projects/'.$id))->with('error','Permission denied.');
        if ($this->request->is('POST')) {
            $data = [
                'project_code' => trim((string) $this->request->getPost('project_code')),
                'name' => trim((string) $this->request->getPost('name')),
                'description' => trim((string) $this->request->getPost('description')),
                'client_id' => $this->request->getPost('client_id') ?: null,
                'client' => trim((string) $this->request->getPost('client')),
                'contact_person' => trim((string) $this->request->getPost('contact_person')),
                'contact_number' => trim((string) $this->request->getPost('contact_number')),
                'email' => trim((string) $this->request->getPost('email')),
                'location' => trim((string) $this->request->getPost('location')),
                'address' => trim((string) $this->request->getPost('address')),
                'city' => trim((string) $this->request->getPost('city')),
                'state' => trim((string) $this->request->getPost('state')),
                'pin_code' => trim((string) $this->request->getPost('pin_code')),
                'start_date' => (string) $this->request->getPost('start_date'),
                'expected_completion_date' => (string) $this->request->getPost('expected_completion_date') ?: null,
                'actual_completion_date' => (string) $this->request->getPost('actual_completion_date') ?: null,
                'budget' => (float) $this->request->getPost('budget'),
                'estimated_cost' => (float) $this->request->getPost('estimated_cost'),
                'contract_amount' => (float) $this->request->getPost('contract_amount'),
                'project_manager_id' => $this->request->getPost('project_manager_id') ?: null,
                'priority' => strtolower(trim((string) $this->request->getPost('priority'))) ?: 'medium',
                'notes' => trim((string) $this->request->getPost('notes')),
                'status' => (string) $this->request->getPost('status'),
                'progress' => (int) $this->request->getPost('progress'),
            ];
            $data['updated_by'] = $this->actorId();
            $rules = (new ProjectModel())->validationRules;
            $rules['project_code'] .= '|is_unique[projects.project_code,id,' . $id . ']';
            if (!$this->validateData($data, $rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            if (!empty($data['expected_completion_date']) && $data['expected_completion_date'] < $data['start_date']) {
                return redirect()->back()->withInput()->with('errors', ['expected_completion_date' => 'The end date cannot be earlier than the start date.']);
            }
            if (!empty($data['actual_completion_date']) && $data['actual_completion_date'] < $data['start_date']) {
                return redirect()->back()->withInput()->with('errors', ['actual_completion_date' => 'The actual completion date cannot be earlier than the start date.']);
            }
            if ($data['budget'] < 0 || $data['estimated_cost'] < 0 || $data['contract_amount'] < 0 || $data['progress'] < 0 || $data['progress'] > 100) {
                return redirect()->back()->withInput()->with('errors', ['budget' => 'Enter valid non-negative financial values and progress from 0 to 100.']);
            }
            if ($data['client_id'] && !(new ClientModel())->find((int) $data['client_id'])) {
                return redirect()->back()->withInput()->with('errors', ['client_id' => 'Select a valid client.']);
            }
            if ($data['project_manager_id'] && !(new UserModel())->where('status','active')->find((int) $data['project_manager_id'])) {
                return redirect()->back()->withInput()->with('errors', ['project_manager_id' => 'Select an active project manager.']);
            }
            $db = \Config\Database::connect();
            $db->transStart();
            if (!(new ProjectModel())->update($id, $data)) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error','Could not update project.');
            }
            $this->logActivity($id, 'project_updated', 'Project details updated');
            $db->transComplete();
            if ($db->transStatus() === false) return redirect()->back()->withInput()->with('error','Could not update project because the database operation failed.');
            return redirect()->to(site_url('projects/'.$id))->with('success','Project updated successfully.');
        }
        return $this->render('projects/form', [
            'project'=>$project,
            'clients'=>(new ClientModel())->orderBy('name')->findAll(),
            'users'=>(new UserModel())->where('status','active')->orderBy('name')->findAll(),
        ]);
    }

    public function status(int $id)
    {
        $model = new ProjectModel();
        $project = $model->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->isAdmin() && (int) $project['project_manager_id'] !== $this->actorId()) return redirect()->back()->with('error','Permission denied.');
        $new = (string) $this->request->getPost('status');
        $allowed = [
            'planned'=>['active','cancelled'],
            'active'=>['on_hold','completed','cancelled'],
            'on_hold'=>['active','cancelled'],
            'completed'=>[],
            'cancelled'=>[],
        ];
        $old = (string) $project['status'];
        if (!isset($allowed[$old]) || !in_array($new, $allowed[$old], true)) return redirect()->back()->with('error','Invalid status transition.');
        $db = \Config\Database::connect();
        $db->transStart();
        if (!$model->update($id,['status'=>$new,'updated_by'=>$this->actorId()])) {
            $db->transRollback();
            return redirect()->back()->with('error','Could not update project status.');
        }
        if (!$db->table('project_status_history')->insert(['project_id'=>$id,'old_status'=>$old,'new_status'=>$new,'remarks'=>trim((string)$this->request->getPost('remarks')),'changed_by'=>$this->actorId(),'changed_at'=>date('Y-m-d H:i:s')])) {
            $db->transRollback();
            return redirect()->back()->with('error','Could not record project status history.');
        }
        $this->logActivity($id,'status_changed','Project status changed from '.$old.' to '.$new);
        $db->transComplete();
        if ($db->transStatus() === false) return redirect()->back()->with('error','Could not update project status because the database operation failed.');
        return redirect()->back()->with('success','Project status updated.');
    }

    public function delete(int $id)
    {
        if (!$this->isAdmin()) return redirect()->back()->with('error','Permission denied.');
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        $db = \Config\Database::connect();
        $dependentTables = ['sites','bills','expenses','project_users','project_documents','project_milestones'];
        foreach ($dependentTables as $table) {
            if ($db->tableExists($table) && $db->table($table)->where('project_id',$id)->countAllResults() > 0) {
                return redirect()->back()->with('error','Project cannot be archived because dependent records exist.');
            }
        }
        (new ProjectModel())->delete($id);
        return redirect()->to(site_url('projects'))->with('success','Project archived successfully.');
    }

    public function team(int $id)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $userId = (int) $this->request->getPost('user_id');
        $user = (new UserModel())->where(['id'=>$userId,'status'=>'active'])->first();
        if (!$user) return redirect()->back()->with('error','Invalid or inactive user.');
        $model = new ProjectUserModel();
        if ($model->where(['project_id'=>$id,'user_id'=>$userId,'assignment_status'=>'active'])->first()) return redirect()->back()->with('error','User already has an active assignment.');
        $assignmentDate = (string) $this->request->getPost('assignment_date') ?: date('Y-m-d');
        $assignmentEnd = (string) $this->request->getPost('assignment_end_date') ?: null;
        if ($assignmentEnd && $assignmentEnd < $assignmentDate) {
            return redirect()->back()->with('error','Assignment end date cannot be earlier than the assignment date.');
        }
        $model->insert([
            'project_id'=>$id,'user_id'=>$userId,'project_role'=>trim((string)$this->request->getPost('project_role')) ?: 'Team Member',
            'assignment_date'=>$assignmentDate,
            'assignment_end_date'=>$assignmentEnd,
            'assignment_status'=>'active','notes'=>trim((string)$this->request->getPost('notes')),'created_by'=>$this->actorId(),
        ]);
        $this->logActivity($id,'team_assigned','Team member '.$user['name'].' assigned');
        return redirect()->back()->with('success','Team member assigned.');
    }

    public function document(int $id)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $file = $this->request->getFile('document');
        if (!$file || !$file->isValid()) return redirect()->back()->with('error','Please select a valid file.');
        $allowed = ['pdf','jpg','jpeg','png','doc','docx','xls','xlsx','dwg','txt'];
        if (!in_array(strtolower($file->getExtension()), $allowed, true) || $file->getSize() > 20*1024*1024) return redirect()->back()->with('error','Invalid file type or file exceeds 20 MB.');
        $name = $file->getRandomName();
        $directory = WRITEPATH.'uploads/projects';
        if (!is_dir($directory)) mkdir($directory, 0755, true);
        $file->move($directory, $name);
        (new ProjectDocumentModel())->insert([
            'project_id'=>$id,'site_id'=>null,'document_category'=>trim((string)$this->request->getPost('document_category')) ?: 'Other',
            'document_name'=>trim((string)$this->request->getPost('document_name')) ?: $file->getClientName(),
            'file_path'=>'projects/'.$name,'file_type'=>$file->getClientMimeType(),'file_size'=>$file->getSize(),
            'description'=>trim((string)$this->request->getPost('description')),'uploaded_by'=>$this->actorId(),'uploaded_at'=>date('Y-m-d H:i:s'),
        ]);
        $this->logActivity($id,'document_uploaded','Project document uploaded');
        return redirect()->back()->with('success','Document uploaded.');
    }

    public function documentDownload(int $id)
    {
        $document = (new ProjectDocumentModel())->find($id);
        if (!$document || $document['deleted_at'] !== null) throw PageNotFoundException::forPageNotFound();
        $project = (new ProjectModel())->find($document['project_id']);
        if (!$project || !$this->canManageProject($project)) throw PageNotFoundException::forPageNotFound();
        $path = WRITEPATH.'uploads/'.$document['file_path'];
        if (!is_file($path)) throw PageNotFoundException::forPageNotFound();
        return $this->response->download($path, null)->setFileName($document['document_name']);
    }

    public function documentDelete(int $id, int $documentId)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $document = (new ProjectDocumentModel())->where(['id'=>$documentId,'project_id'=>$id])->first();
        if (!$document) throw PageNotFoundException::forPageNotFound();
        (new ProjectDocumentModel())->update($documentId,['deleted_at'=>date('Y-m-d H:i:s')]);
        $this->logActivity($id,'document_removed','Project document removed');
        return redirect()->back()->with('success','Document removed.');
    }

    public function milestone(int $id)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $startDate = (string)$this->request->getPost('start_date');
        $endDate = (string)$this->request->getPost('end_date') ?: null;
        if (!$startDate) return redirect()->back()->with('error','Milestone start date is required.');
        if ($endDate && $endDate < $startDate) return redirect()->back()->with('error','Milestone end date cannot be earlier than its start date.');
        $title = trim((string)$this->request->getPost('title'));
        if ($title === '') return redirect()->back()->with('error','Milestone title is required.');
        $status = (string)$this->request->getPost('status') ?: 'pending';
        $priority = strtolower(trim((string)$this->request->getPost('priority'))) ?: 'medium';
        if (!in_array($status,['pending','in_progress','completed','delayed'],true)) return redirect()->back()->with('error','Invalid milestone status.');
        if (!in_array($priority,['low','medium','high','critical'],true)) return redirect()->back()->with('error','Invalid milestone priority.');
        if (!(new ProjectMilestoneModel())->insert([
            'project_id'=>$id,'title'=>trim((string)$this->request->getPost('title')),
            'description'=>trim((string)$this->request->getPost('description')),
            'start_date'=>$startDate,
            'end_date'=>$endDate,
            'status'=>$status,
            'priority'=>$priority,
            'responsible_user_id'=>$this->request->getPost('responsible_user_id') ?: null,
            'created_by'=>$this->actorId(),
        ])) return redirect()->back()->with('error','Could not save the milestone.');
        $this->logActivity($id,'milestone_created','Project milestone created');
        return redirect()->back()->with('success','Milestone created.');
    }

    public function milestoneStatus(int $id, int $milestoneId)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $model = new ProjectMilestoneModel();
        $milestone = $model->where(['id'=>$milestoneId,'project_id'=>$id])->first();
        if (!$milestone) throw PageNotFoundException::forPageNotFound();
        $status = (string)$this->request->getPost('status');
        if (!in_array($status,['pending','in_progress','completed','delayed'],true)) return redirect()->back()->with('error','Invalid milestone status.');
        if (!$model->update($milestoneId,['status'=>$status,'updated_at'=>date('Y-m-d H:i:s')])) return redirect()->back()->with('error','Could not update milestone.');
        $this->logActivity($id,'milestone_updated','Milestone status updated');
        return redirect()->back()->with('success','Milestone updated.');
    }

    public function milestoneDelete(int $id, int $milestoneId)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $model = new ProjectMilestoneModel();
        $milestone = $model->where(['id'=>$milestoneId,'project_id'=>$id])->first();
        if (!$milestone) throw PageNotFoundException::forPageNotFound();
        if (!$model->delete($milestoneId)) return redirect()->back()->with('error','Could not delete milestone.');
        $this->logActivity($id,'milestone_deleted','Project milestone deleted');
        return redirect()->back()->with('success','Milestone deleted.');
    }

    public function deactivateTeam(int $id, int $assignmentId)
    {
        $project = (new ProjectModel())->find($id);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $model = new ProjectUserModel();
        $assignment = $model->where(['id'=>$assignmentId,'project_id'=>$id])->first();
        if (!$assignment) throw PageNotFoundException::forPageNotFound();
        $model->update($assignmentId,['assignment_status'=>'inactive','assignment_end_date'=>date('Y-m-d'),'updated_at'=>date('Y-m-d H:i:s')]);
        $this->logActivity($id,'team_removed','Project team assignment deactivated');
        return redirect()->back()->with('success','Team assignment deactivated.');
    }

    public function sites(int $projectId): string
    {
        $project = (new ProjectModel())->find($projectId);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        $sites = (new SiteModel())->where('project_id',$projectId)->findAll();
        $users = (new UserModel())->where('status','active')->findAll();
        return $this->render('projects/sites',['project'=>$project,'sites'=>$sites,'users'=>$users]);
    }

    public function createSite(int $projectId)
    {
        $project = (new ProjectModel())->find($projectId);
        if (!$project) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManageProject($project)) return redirect()->back()->with('error','Permission denied.');
        $code = trim((string)$this->request->getPost('code'));
        if (!$code) $code = 'SITE-' . date('Y') . '-' . str_pad((string)(count((new SiteModel())->where('project_id',$projectId)->findAll())+1),3,'0',STR_PAD_LEFT);
        $data = [
            'project_id'=>$projectId,'name'=>trim((string)$this->request->getPost('name')),'code'=>$code,'site_code'=>$code,
            'location'=>trim((string)$this->request->getPost('location')),'address'=>trim((string)$this->request->getPost('address')),
            'city'=>trim((string)$this->request->getPost('city')),'state'=>trim((string)$this->request->getPost('state')),
            'pin_code'=>trim((string)$this->request->getPost('pin_code')),'description'=>trim((string)$this->request->getPost('description')),
            'contact_person'=>trim((string)$this->request->getPost('contact_person')),'contact_number'=>trim((string)$this->request->getPost('contact_number')),
            'site_engineer_id'=>$this->request->getPost('site_engineer_id') ?: null,'site_supervisor_id'=>$this->request->getPost('site_supervisor_id') ?: null,
            'start_date'=>(string)$this->request->getPost('start_date') ?: null,'expected_completion_date'=>(string)$this->request->getPost('expected_completion_date') ?: null,
            'budget'=>(float)$this->request->getPost('budget'),'priority'=>(string)$this->request->getPost('priority') ?: 'medium',
            'status'=>(string)$this->request->getPost('status') ?: 'planned','notes'=>trim((string)$this->request->getPost('notes')),
            'created_by'=>$this->actorId(),'updated_by'=>$this->actorId(),
        ];
        $model = new SiteModel();
        if (!$model->insert($data)) return redirect()->back()->withInput()->with('error','Could not save site. Check code uniqueness.');
        $siteId = (int)$model->getInsertID();
        $db = \Config\Database::connect();
        $db->table('project_activities')->insert(['project_id'=>$projectId,'activity_type'=>'site_created','description'=>'Site created: '.$data['name'],'performed_by'=>$this->actorId(),'created_at'=>date('Y-m-d H:i:s')]);
        $db = \Config\Database::connect();
        $db->table('site_activities')->insert(['site_id'=>$siteId,'activity_type'=>'site_created','description'=>'Site created','performed_by'=>$this->actorId(),'created_at'=>date('Y-m-d H:i:s')]);
        return redirect()->to(site_url('sites/'.$siteId))->with('success','Site created successfully.');
    }
}
