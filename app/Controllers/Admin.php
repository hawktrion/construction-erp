<?php

namespace App\Controllers;

use App\Models\UserModel;

class Admin extends BaseController
{
    public function index()
    {
        if (session()->get('logged_in')) {
            return redirect()->to(site_url('dashboard'));
        }

        return view('admin/login');
    }

    public function forgotPassword(): string
    {
        return view('admin/forgot-password');
    }

    public function authenticate()
    {
        $emailPost = $this->request->getPost('email');
        $passwordPost = $this->request->getPost('password');
        if (!is_scalar($emailPost) || !is_scalar($passwordPost)) {
            return redirect()->back()->withInput()->with('error', 'Invalid login values.');
        }
        $email = strtolower(trim((string) $emailPost));
        $password = (string) $passwordPost;
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Enter a valid email and password.');
        }

        $user = (new UserModel())->where('email', $email)->first();

        if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }

        session()->regenerate();
        session()->set([
            'logged_in' => true,
            'user_id' => $user['id'],
            'user_name' => $user['name'],
            'role' => $user['role'],
        ]);

        return redirect()->to(site_url('dashboard'));
    }

    public function profile()
    {
        $model = new UserModel();
        $user = $model->find((int) session()->get('user_id'));
        if (!$user) {
            session()->destroy();
            return redirect()->to(site_url('login'))->with('error', 'Your session is no longer valid.');
        }
        if ($this->request->is('POST')) {
            $name = trim((string) $this->request->getPost('name'));
            $email = strtolower(trim((string) $this->request->getPost('email')));
            $password = (string) $this->request->getPost('password');
            $confirm = (string) $this->request->getPost('password_confirm');
            $rules = [
                'name' => 'required|max_length[150]',
                'email' => 'required|valid_email|max_length[150]|is_unique[users.email,id,' . (int) $user['id'] . ']',
            ];
            if ($password !== '' || $confirm !== '') {
                $rules['password'] = 'required|min_length[8]|max_length[72]';
                $rules['password_confirm'] = 'required|matches[password]';
            }
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            $data = ['name' => $name, 'email' => $email];
            if ($password !== '') {
                $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            if (!(new UserModel())->update((int) $user['id'], $data)) {
                return redirect()->back()->withInput()->with('error', 'Could not update your profile.');
            }
            session()->set(['user_name' => $name]);
            return redirect()->to(site_url('profile'))->with('success', 'Profile updated successfully.');
        }
        return view('layout/header', [])
            . view('layout/sidebar', [])
            . view('admin/profile', ['user' => $user])
            . view('layout/footer', []);
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(site_url('login'));
    }
}
