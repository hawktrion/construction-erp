<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $db = db_connect();

        $data = [
            'totalProjects' => (int) $db->table('projects')->where('status', 'active')->countAllResults(),
            'activeSites' => (int) $db->table('sites')->where('status', 'active')->countAllResults(),
            'totalBills' => (float) $db->table('bills')->selectSum('total')->get()->getRow()->total,
            'pendingBills' => (float) $db->table('bills')->selectSum('total')->whereIn('status', ['pending', 'partially_paid'])->get()->getRow()->total,
            'totalExpenses' => (float) $db->table('expenses')->selectSum('total_amount')->get()->getRow()->total_amount,
            'pendingExpenses' => (float) $db->table('expenses')->selectSum('total_amount')->where('approval_status', 'pending')->get()->getRow()->total_amount,
            'recentBills' => $db->table('bills b')->select('b.*, v.name vendor_name')->join('vendors v', 'v.id = b.vendor_id')->orderBy('b.created_at', 'DESC')->limit(5)->get()->getResultArray(),
            'recentExpenses' => $db->table('expenses e')->select('e.*, p.name project_name')->join('projects p', 'p.id = e.project_id')->orderBy('e.created_at', 'DESC')->limit(5)->get()->getResultArray(),
            'projectTotals' => $db->table('projects p')->select('p.name, p.budget, COALESCE(SUM(e.total_amount), 0) actual_cost')->join('expenses e', 'e.project_id = p.id', 'left')->groupBy('p.id')->get()->getResultArray(),
        ];

        return $this->load_view('admin/dashboard', $data);
    }

    public function load_view(string $view, array $data = []): string
    {
        return view('layout/header', $data)
            . view('layout/sidebar', $data)
            . view($view, $data)
            . view('layout/footer', $data);
    }
}
