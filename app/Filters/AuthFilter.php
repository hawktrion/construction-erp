<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('logged_in')) {
            $response = redirect()->to(site_url('login'));
            if (strtolower($request->getMethod()) === 'post') {
                return $response->with('error', 'Your session has expired. Please sign in and submit the form again.');
            }

            return $response;
        }

        $userId = session()->get('user_id');
        $user = is_numeric($userId) ? (new UserModel())->find((int) $userId) : null;
        if (!$user || $user['status'] !== 'active') {
            session()->destroy();
            return redirect()->to(site_url('login'))->with('error', 'Your account is no longer active. Please contact an administrator.');
        }

        if (session()->get('role') !== $user['role'] || session()->get('user_name') !== $user['name']) {
            session()->set(['role' => $user['role'], 'user_name' => $user['name']]);
        }

        if ($arguments !== null && !in_array($user['role'], (array) $arguments, true)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'You do not have permission for this action.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
