<?php

namespace App\Controllers;

use App\Services\ReportService;

class DashboardController extends BaseController
{
    /**
     * Dashboard KPI, grafik tren pendapatan 7 hari (Chart.js), acara populer, dan transaksi terbaru (FR-057 s.d. FR-060).
     */
    public function admin(): string
    {
        $user     = $this->currentUser();
        $roleSlug = $this->currentRoleSlug();
        $stats    = (new ReportService())->getDashboardStats($roleSlug, (int) $user['id']);

        return view('admin/dashboard', [
            'pageTitle'  => 'Dashboard — TIKETIN',
            'heading'    => $this->isAdmin() ? 'Dashboard Super Admin' : 'Dashboard Event Organizer',
            'activeMenu' => 'dashboard',
            'stats'      => $stats,
        ]);
    }
}
