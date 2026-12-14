<?php

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\ProjectUserModel;
use App\Models\SiteActivityModel;
use App\Models\SiteDocumentModel;
use App\Models\SiteMilestoneModel;
use App\Models\SiteModel;
use App\Models\SiteUserModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Sites extends BaseController
{
    private const PER_PAGE = 15;

    private function render(string $view, array $data=[]): string
    {
        return view('layout/header',$data).view('layout/sidebar',$data).view($view,$data).view('layout/footer',$data);
    }

    private function actorId(): int { return (int) session()->get('user_id'); }
    private function isAdmin(): bool { return session()->get('role') === 'Admin'; }

    private function canManage(array $site): bool
    {
        if ($this->isAdmin()) return true;
        $project = (new ProjectModel())->find($site['project_id']);
        if ($project && (int)$project['project_manager_id'] === $this->actorId()) return true;
        if ((int)$site['site_engineer_id'] === $this->actorId() || (int)$site['site_supervisor_id'] === $this->actorId()) return true;
        return (bool)(new SiteUserModel())->where(['site_id'=>$site['id'],'user_id'=>$this->actorId(),'assignment_status'=>'active'])->first();
    }

    private function logActivity(int $siteId, string $type, string $description): void
    {
        (new SiteActivityModel())->insert([
            'site_id'=>$siteId,'activity_type'=>$type,'description'=>$description,
            'performed_by'=>$this->actorId(),'created_at'=>date('Y-m-d H:i:s'),
        ]);
    }

    public function index(): string
    {
        $model = new SiteModel();
        $projectId = (int)$this->request->getGet('project_id');
        $name = trim((string)$this->request->getGet('name'));
        $code = trim((string)$this->request->getGet('code'));
        $status = trim((string)$this->request->getGet('status'));
        if ($projectId) $model->where('project_id',$projectId);
        if ($name !== '') $model->like('name',$name);
        if ($code !== '') $model->like('code',$code);
        if ($status !== '') $model->where('status',$status);
        $sites = $model->orderBy('created_at','DESC')->paginate(self::PER_PAGE, 'sites');
        $pager = $model->pager;
        $pager->only(['project_id', 'name', 'code', 'status']);
        $projects = (new ProjectModel())->orderBy('name')->findAll();
        return $this->render('sites/index',[
            'sites'=>$sites,
            'projects'=>$projects,
            'pager'=>$pager,
            'filters'=>compact('projectId','name','code','status'),
        ]);
    }

    public function show(int $id): string
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->to(site_url('sites'))->with('error','Permission denied.');
        $project = (new ProjectModel())->find($site['project_id']);
        $team = \Config\Database::connect()->table('site_users')
            ->select('site_users.*, users.name, users.email, users.status')
            ->join('users','users.id = site_users.user_id')
            ->where('site_users.site_id',$id)->get()->getResultArray();
        $documents = (new SiteDocumentModel())->where(['site_id'=>$id])->where('deleted_at',null)->orderBy('uploaded_at','DESC')->findAll();
        $activities = (new SiteActivityModel())->where('site_id',$id)->orderBy('created_at','DESC')->findAll();
        $milestones = (new SiteMilestoneModel())->where('site_id',$id)->orderBy('start_date','ASC')->findAll();
        $users = (new UserModel())->where('status','active')->orderBy('name')->findAll();
        $photos = \Config\Database::connect()->table('site_photos')->where('site_id',$id)->orderBy('uploaded_at','DESC')->get()->getResultArray();
        $statusHistory = \Config\Database::connect()->table('site_status_history')->where('site_id',$id)->orderBy('changed_at','DESC')->get()->getResultArray();
        return $this->render('sites/show',compact('site','project','team','documents','activities','milestones','users','photos','statusHistory'));
    }

    public function create()
    {
        $projects = (new ProjectModel())->orderBy('name')->findAll();
        $users = (new UserModel())->where('status','active')->orderBy('name')->findAll();
        if ($this->request->is('POST')) {
            $projectId = (int)$this->request->getPost('project_id');
            $project = (new ProjectModel())->find($projectId);
            if (!$project) return redirect()->back()->withInput()->with('error','A valid project is required.');
            $code = trim((string)$this->request->getPost('code'));
            $generatedCode = $code !== '' ? $code : 'SITE-' . $projectId . '-' . time();
            $data = [
                'project_id'=>$projectId,'name'=>trim((string)$this->request->getPost('name')),
                'code'=>$generatedCode,'site_code'=>$generatedCode,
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
            $rules = (new SiteModel())->validationRules;
            $rules['code'] = 'required|max_length[30]|is_unique[sites.code]';
            if (!(new SiteModel())->where('code', $data['code'])->first() && $code === '') {
                $rules['code'] = 'required|max_length[30]|is_unique[sites.code]';
            }
            if (!$this->validateData($data, $rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            if (!empty($data['expected_completion_date']) && $data['start_date'] && $data['expected_completion_date'] < $data['start_date']) {
                return redirect()->back()->withInput()->with('errors', ['expected_completion_date' => 'The end date cannot be earlier than the start date.']);
            }
            if ($data['budget'] < 0) {
                return redirect()->back()->withInput()->with('errors', ['budget' => 'Budget cannot be negative.']);
            }
            if ($data['site_engineer_id'] && !(new UserModel())->where('status','active')->find((int)$data['site_engineer_id'])) {
                return redirect()->back()->withInput()->with('errors', ['site_engineer_id' => 'Select an active engineer.']);
            }
            if ($data['site_supervisor_id'] && !(new UserModel())->where('status','active')->find((int)$data['site_supervisor_id'])) {
                return redirect()->back()->withInput()->with('errors', ['site_supervisor_id' => 'Select an active supervisor.']);
            }
            $model = new SiteModel();
            if (!$model->insert($data)) return redirect()->back()->withInput()->with('error','Could not save site.');
            $id = (int)$model->getInsertID();
            $this->logActivity($id,'site_created','Site created');
            return redirect()->to(site_url('sites/'.$id))->with('success','Site created successfully.');
        }
        return $this->render('sites/form',['site'=>null,'projects'=>$projects,'users'=>$users]);
    }

    public function edit(int $id)
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        if ($site['status'] === 'completed') return redirect()->back()->with('error','Completed sites are protected.');
        if ($this->request->is('POST')) {
            $data = [
                'project_id'=>(int)$this->request->getPost('project_id'),
                'name'=>trim((string)$this->request->getPost('name')),
                'code'=>trim((string)$this->request->getPost('code')),
                'site_code'=>trim((string)$this->request->getPost('code')),
                'location'=>trim((string)$this->request->getPost('location')),
                'address'=>trim((string)$this->request->getPost('address')),
                'city'=>trim((string)$this->request->getPost('city')),
                'state'=>trim((string)$this->request->getPost('state')),
                'pin_code'=>trim((string)$this->request->getPost('pin_code')),
                'description'=>trim((string)$this->request->getPost('description')),
                'contact_person'=>trim((string)$this->request->getPost('contact_person')),
                'contact_number'=>trim((string)$this->request->getPost('contact_number')),
                'site_engineer_id'=>$this->request->getPost('site_engineer_id') ?: null,
                'site_supervisor_id'=>$this->request->getPost('site_supervisor_id') ?: null,
                'start_date'=>(string)$this->request->getPost('start_date') ?: null,
                'expected_completion_date'=>(string)$this->request->getPost('expected_completion_date') ?: null,
                'actual_completion_date'=>(string)$this->request->getPost('actual_completion_date') ?: null,
                'budget'=>(float)$this->request->getPost('budget'),
                'priority'=>strtolower(trim((string)$this->request->getPost('priority'))) ?: 'medium',
                'notes'=>trim((string)$this->request->getPost('notes')),
                'status'=>(string)$this->request->getPost('status') ?: 'planned',
            ];
            $data['updated_by'] = $this->actorId();
            $projectId = (int)$data['project_id'];
            $project = (new ProjectModel())->find($projectId);
            if (!$project) return redirect()->back()->withInput()->with('error','Invalid parent project.');
            $rules = (new SiteModel())->validationRules;
            $rules['code'] = 'required|max_length[30]|is_unique[sites.code,id,' . $id . ']';
            if (!$this->validateData($data, $rules)) {
                return redirect()->back()->withInput()->with('errors',$this->validator->getErrors());
            }
            if (!empty($data['expected_completion_date']) && $data['start_date'] && $data['expected_completion_date'] < $data['start_date']) {
                return redirect()->back()->withInput()->with('errors',['expected_completion_date'=>'The end date cannot be earlier than the start date.']);
            }
            if ($data['budget'] < 0) {
                return redirect()->back()->withInput()->with('errors',['budget'=>'Budget cannot be negative.']);
            }
            if (!(new SiteModel())->update($id,$data)) return redirect()->back()->withInput()->with('error','Could not update site.');
            $this->logActivity($id,'site_updated','Site details updated');
            return redirect()->to(site_url('sites/'.$id))->with('success','Site updated successfully.');
        }
        return $this->render('sites/form',[
            'site'=>$site,'projects'=>(new ProjectModel())->orderBy('name')->findAll(),
            'users'=>(new UserModel())->where('status','active')->orderBy('name')->findAll(),
        ]);
    }

    public function status(int $id)
    {
        $model = new SiteModel();
        $site = $model->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        $new = (string)$this->request->getPost('status');
        $allowed = [
            'planned'=>['active','inactive'],'active'=>['on_hold','completed','inactive'],
            'on_hold'=>['active','inactive'],'completed'=>[],'inactive'=>['active'],
        ];
        $old = (string)$site['status'];
        if (!isset($allowed[$old]) || !in_array($new,$allowed[$old],true)) return redirect()->back()->with('error','Invalid status transition.');
        $db = \Config\Database::connect();
        $db->transStart();
        if (!$model->update($id,['status'=>$new,'updated_by'=>$this->actorId()])) {
            $db->transRollback();
            return redirect()->back()->with('error','Could not update site status.');
        }
        if (!$db->table('site_status_history')->insert([
            'site_id'=>$id,'old_status'=>$old,'new_status'=>$new,'remarks'=>trim((string)$this->request->getPost('remarks')),
            'changed_by'=>$this->actorId(),'changed_at'=>date('Y-m-d H:i:s'),
        ])) {
            $db->transRollback();
            return redirect()->back()->with('error','Could not record site status history.');
        }
        $this->logActivity($id,'status_changed','Site status changed from '.$old.' to '.$new);
        $db->transComplete();
        if ($db->transStatus() === false) return redirect()->back()->with('error','Could not update site status because the database operation failed.');
        return redirect()->back()->with('success','Site status updated.');
    }

    public function delete(int $id)
    {
        if (!$this->isAdmin()) return redirect()->back()->with('error','Permission denied.');
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        $db = \Config\Database::connect();
        $dependentTables = ['site_documents','site_photos','site_users','site_milestones','expenses','bills'];
        foreach ($dependentTables as $table) {
            if ($db->tableExists($table) && $db->fieldExists('site_id',$table) && $db->table($table)->where('site_id',$id)->countAllResults() > 0) {
                return redirect()->back()->with('error','Site cannot be deleted because dependent records exist.');
            }
        }
        if (!(new SiteModel())->delete($id)) {
            return redirect()->back()->with('error','Could not archive site.');
        }
        return redirect()->to(site_url('projects/'.$site['project_id'].'/sites'))->with('success','Site archived successfully.');
    }

    public function team(int $id)
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        $userId = (int)$this->request->getPost('user_id');
        $user = (new UserModel())->where(['id'=>$userId,'status'=>'active'])->first();
        if (!$user) return redirect()->back()->with('error','Invalid or inactive user.');
        $projectAccess = (new ProjectUserModel())->where(['project_id'=>$site['project_id'],'user_id'=>$userId,'assignment_status'=>'active'])->first();
        $project = (new ProjectModel())->find($site['project_id']);
        $isProjectManager = $project && (int)$project['project_manager_id'] === $userId;
        if (!$projectAccess && !$isProjectManager && !$this->isAdmin()) {
            return redirect()->back()->with('error','User must have access to the parent project.');
        }
        $model = new SiteUserModel();
        if ($model->where(['site_id'=>$id,'user_id'=>$userId,'assignment_status'=>'active'])->first()) return redirect()->back()->with('error','User already has an active assignment.');
        $assignmentDate = trim((string)$this->request->getPost('assignment_date'));
        $model->insert([
            'site_id'=>$id,'project_id'=>$site['project_id'],'user_id'=>$userId,'site_role'=>trim((string)$this->request->getPost('site_role')) ?: 'Team Member',
            'assignment_date'=>$assignmentDate ?: date('Y-m-d'),
            'assignment_end_date'=>(string)$this->request->getPost('assignment_end_date') ?: null,
            'assignment_status'=>'active','notes'=>trim((string)$this->request->getPost('notes')),
            'created_by'=>$this->actorId(),
        ]);
        $this->logActivity($id,'team_assigned','Team member '.$user['name'].' assigned');
        return redirect()->back()->with('success','Team member assigned.');
    }

    public function document(int $id)
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        $file = $this->request->getFile('document');
        if (!$file || !$file->isValid()) return redirect()->back()->with('error','Please select a valid file.');
        $allowed = ['pdf','jpg','jpeg','png','doc','docx','xls','xlsx','dwg','txt'];
        if (!in_array(strtolower($file->getExtension()),$allowed,true) || $file->getSize() > 20*1024*1024) return redirect()->back()->with('error','Invalid file type or file exceeds 20 MB.');
        $name = $file->getRandomName();
        $directory = WRITEPATH.'uploads/sites';
        if (!is_dir($directory)) mkdir($directory,0755,true);
        $file->move($directory,$name);
        (new SiteDocumentModel())->insert([
            'project_id'=>$site['project_id'],'site_id'=>$id,'document_category'=>trim((string)$this->request->getPost('document_category')) ?: 'Other',
            'document_name'=>trim((string)$this->request->getPost('document_name')) ?: $file->getClientName(),
            'file_path'=>'sites/'.$name,'file_type'=>$file->getClientMimeType(),'file_size'=>$file->getSize(),
            'description'=>trim((string)$this->request->getPost('description')),'uploaded_by'=>$this->actorId(),'uploaded_at'=>date('Y-m-d H:i:s'),
        ]);
        $this->logActivity($id,'document_uploaded','Site document uploaded');
        return redirect()->back()->with('success','Document uploaded.');
    }

    public function documentDownload(int $id)
    {
        $document = (new SiteDocumentModel())->find($id);
        if (!$document || $document['deleted_at'] !== null) throw PageNotFoundException::forPageNotFound();
        $site = (new SiteModel())->find($document['site_id']);
        if (!$site || !$this->canManage($site)) throw PageNotFoundException::forPageNotFound();
        $path = WRITEPATH.'uploads/'.$document['file_path'];
        if (!is_file($path)) throw PageNotFoundException::forPageNotFound();
        return $this->response->download($path,null)->setFileName($document['document_name']);
    }

    public function photo(int $id)
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        $files = $this->request->getFiles();
        if (!isset($files['photos']) || !is_array($files['photos'])) return redirect()->back()->with('error','Please select photos.');
        $directory = WRITEPATH.'uploads/site-photos';
        if (!is_dir($directory)) mkdir($directory,0755,true);
        $count = 0;
        foreach ($files['photos'] as $file) {
            if (!$file->isValid()) continue;
            $extension = strtolower($file->getExtension());
            if (!in_array($extension,['jpg','jpeg','png','gif','webp'],true) || $file->getSize() > 20*1024*1024) continue;
            $name = $file->getRandomName();
            $file->move($directory,$name);
            \Config\Database::connect()->table('site_photos')->insert([
                'project_id'=>$site['project_id'],'site_id'=>$id,'photo_name'=>$file->getClientName(),'file_path'=>'site-photos/'.$name,
                'description'=>trim((string)$this->request->getPost('description')),'uploaded_by'=>$this->actorId(),'uploaded_at'=>date('Y-m-d H:i:s'),
            ]);
            $count++;
        }
        if (!$count) return redirect()->back()->with('error','No valid photos uploaded.');
        $this->logActivity($id,'photo_uploaded',$count.' site photo(s) uploaded');
        return redirect()->back()->with('success','Photos uploaded.');
    }

    public function milestone(int $id)
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        (new SiteMilestoneModel())->insert([
            'project_id'=>$site['project_id'],'site_id'=>$id,'title'=>trim((string)$this->request->getPost('title')),
            'description'=>trim((string)$this->request->getPost('description')),'start_date'=>(string)$this->request->getPost('start_date'),
            'end_date'=>(string)$this->request->getPost('end_date') ?: null,'status'=>(string)$this->request->getPost('status') ?: 'pending',
            'priority'=>(string)$this->request->getPost('priority') ?: 'medium','responsible_user_id'=>$this->request->getPost('responsible_user_id') ?: null,
            'created_by'=>$this->actorId(),
        ]);
        $this->logActivity($id,'milestone_created','Site milestone created');
        return redirect()->back()->with('success','Milestone created.');
    }

    public function photoDownload(int $id)
    {
        $photo = \Config\Database::connect()->table('site_photos')->where('id',$id)->get()->getRowArray();
        if (!$photo) throw PageNotFoundException::forPageNotFound();
        $site = (new SiteModel())->find($photo['site_id']);
        if (!$site || !$this->canManage($site)) throw PageNotFoundException::forPageNotFound();
        $path = WRITEPATH.'uploads/'.$photo['file_path'];
        if (!is_file($path)) throw PageNotFoundException::forPageNotFound();
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type',$mime)
            ->setHeader('Content-Disposition','inline; filename="' . str_replace('"','',$photo['photo_name']) . '"')
            ->setBody(file_get_contents($path));
    }

    public function deactivateTeam(int $id, int $assignmentId)
    {
        $site = (new SiteModel())->find($id);
        if (!$site) throw PageNotFoundException::forPageNotFound();
        if (!$this->canManage($site)) return redirect()->back()->with('error','Permission denied.');
        $model = new SiteUserModel();
        $assignment = $model->where(['id'=>$assignmentId,'site_id'=>$id])->first();
        if (!$assignment) throw PageNotFoundException::forPageNotFound();
        $model->update($assignmentId,['assignment_status'=>'inactive','assignment_end_date'=>date('Y-m-d'),'updated_at'=>date('Y-m-d H:i:s')]);
        $this->logActivity($id,'team_removed','Site team assignment deactivated');
        return redirect()->back()->with('success','Team assignment deactivated.');
    }
}
