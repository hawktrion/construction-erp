<?php

namespace App\Controllers;

class Settings extends BaseController
{
    private function render(array $settings): string
    {
        return view('layout/header', [])
            . view('layout/sidebar', [])
            . view('settings/index', ['settings' => $settings])
            . view('layout/footer', []);
    }

    public function index(): string
    {
        $rows = db_connect()->table('settings')->get()->getResultArray();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $this->render($settings);
    }

    public function update()
    {
        if (!$this->request->is('POST')) {
            return redirect()->to(site_url('settings'));
        }

        $rules = [
            'setting_company_name' => 'permit_empty|max_length[150]',
            'setting_currency' => 'permit_empty|max_length[10]',
            'setting_company_phone' => 'permit_empty|max_length[30]',
            'setting_company_email' => 'permit_empty|valid_email|max_length[150]',
            'setting_gst_details' => 'permit_empty|max_length[1000]',
            'setting_company_address' => 'permit_empty|max_length[2000]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $allowed = array_keys($rules);
        $db = db_connect();
        $logo = $this->request->getFile('setting_company_logo');
        $newLogoPath = null;
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            $mime = $logo->getMimeType();
            if (!$logo->isValid() || $logo->hasMoved() || $logo->getSize() > 2 * 1024 * 1024 || !in_array($mime, ['image/png', 'image/jpeg'], true)) {
                return redirect()->back()->withInput()->with('error', 'Upload a PNG or JPEG company logo no larger than 2 MB.');
            }
            $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'company';
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
                log_message('error', 'Could not create company logo upload directory: {path}', ['path' => $directory]);
                return redirect()->back()->withInput()->with('error', 'Could not save the company logo.');
            }
            $logoName = $logo->getRandomName();
            $logo->move($directory, $logoName);
            $newLogoPath = 'uploads/company/' . $logoName;
        }
        $db->transStart();
        foreach ($allowed as $field) {
            $value = trim((string) $this->request->getPost($field));
            $key = substr($field, 8);
            $exists = $db->table('settings')->where('setting_key', $key)->countAllResults();
            if ($exists) {
                $db->table('settings')->where('setting_key', $key)->update([
                    'setting_value' => $value,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $db->table('settings')->insert([
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'setting_group' => 'general',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        if ($newLogoPath !== null) {
            $exists = $db->table('settings')->where('setting_key', 'company_logo')->countAllResults();
            if ($exists) {
                $db->table('settings')->where('setting_key', 'company_logo')->update([
                    'setting_value' => $newLogoPath,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $db->table('settings')->insert([
                    'setting_key' => 'company_logo',
                    'setting_value' => $newLogoPath,
                    'setting_group' => 'general',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        $db->transComplete();
        if ($db->transStatus() === false) {
            if ($newLogoPath !== null) {
                $uploadedLogo = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $newLogoPath);
                if (is_file($uploadedLogo)) {
                    unlink($uploadedLogo);
                }
            }
            return redirect()->back()->withInput()->with('error', 'Could not update settings.');
        }
        return redirect()->to(site_url('settings'))->with('success', 'Settings updated successfully.');
    }
}
