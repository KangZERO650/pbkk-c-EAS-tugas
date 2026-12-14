<?php

namespace App\Controllers;

use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class ReportController extends BaseController
{
    /**
     * Halaman Laporan & Rekapitulasi PRD (FR-061 s.d. FR-067) dengan filter jenis, acara, dan tanggal.
     */
    public function index(): string
    {
        $user     = $this->currentUser();
        $roleSlug = $this->currentRoleSlug();
        $filters  = $this->extractFilters();
        $type     = $this->extractReportType();

        $eventBuilder = Database::connect()->table('events')
            ->select('id, event_name, event_date')
            ->where('deleted_at', null);

        if ($this->isOrganizer()) {
            $eventBuilder->where('organizer_id', (int) $user['id']);
        }

        $events = $eventBuilder->orderBy('event_date', 'DESC')->get()->getResultArray();
        $report = (new ReportService())->getReportData($type, $filters, $roleSlug, (int) $user['id']);

        return view('admin/reports/index', [
            'pageTitle'   => 'Laporan & Rekapitulasi — TIKETIN',
            'heading'     => 'Laporan & Rekapitulasi',
            'activeMenu'  => 'reports',
            'reportTypes' => ReportService::REPORT_TYPES,
            'report'      => $report,
            'filters'     => $filters,
            'events'      => $events,
        ]);
    }

    /**
     * Ekspor laporan terpilih ke format PDF (FR-068).
     */
    public function exportPdf(): ResponseInterface
    {
        $user     = $this->currentUser();
        $roleSlug = $this->currentRoleSlug();
        $filters  = $this->extractFilters();
        $type     = $this->extractReportType();

        $binary   = (new ReportService())->exportPdfBinary($type, $filters, $roleSlug, (int) $user['id']);
        $filename = 'tiketin-report-' . $type . '-' . date('Ymd-His') . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($binary);
    }

    /**
     * Ekspor laporan terpilih ke format Excel .xlsx (FR-068).
     */
    public function exportExcel(): ResponseInterface
    {
        $user     = $this->currentUser();
        $roleSlug = $this->currentRoleSlug();
        $filters  = $this->extractFilters();
        $type     = $this->extractReportType();

        $binary   = (new ReportService())->exportExcelBinary($type, $filters, $roleSlug, (int) $user['id']);
        $filename = 'tiketin-report-' . $type . '-' . date('Ymd-His') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($binary);
    }

    private function extractReportType(): string
    {
        $type = trim((string) ($this->request->getGet('type') ?? 'ticket_sales'));

        return isset(ReportService::REPORT_TYPES[$type]) ? $type : 'ticket_sales';
    }

    /**
     * @return array{event_id: string, date_from: string, date_to: string}
     */
    private function extractFilters(): array
    {
        return [
            'event_id'  => trim((string) ($this->request->getGet('event_id') ?? '')),
            'date_from' => trim((string) ($this->request->getGet('date_from') ?? '')),
            'date_to'   => trim((string) ($this->request->getGet('date_to') ?? '')),
        ];
    }
}
