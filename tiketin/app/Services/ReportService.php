<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportService
{
    public const REPORT_TYPES = [
        'events'             => 'FR-061 — Daftar Acara',
        'ticket_sales'       => 'FR-062 — Penjualan Tiket',
        'payments'           => 'FR-063 — Transaksi Pembayaran',
        'revenue_per_event'  => 'FR-064 — Pendapatan per Acara',
        'sales_per_category' => 'FR-065 — Penjualan per Kategori Tiket',
        'attendees'          => 'FR-066 — Daftar Peserta',
        'attendance'         => 'FR-067 — Kehadiran Peserta',
    ];

    public const REPORT_LABELS = self::REPORT_TYPES;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Menghitung tren harian 7 hari terakhir secara murni di PHP (100% DB-agnostic,
     * tanpa DATE_FORMAT/MONTH khusus MySQL).
     *
     * @param list<array{booking_date: string, total_amount: float|string}> $paidBookings
     *
     * @return array{labels: list<string>, revenues: list<float>, counts: list<int>}
     */
    public function aggregateDailyTrend(array $paidBookings, int $days = 7, ?DateTimeImmutable $anchor = null): array
    {
        $end     = $anchor ?? new DateTimeImmutable('today');
        $buckets = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day           = $end->modify("-{$i} days")->format('Y-m-d');
            $buckets[$day] = ['revenue' => 0.0, 'count' => 0];
        }

        foreach ($paidBookings as $row) {
            $dayKey = substr((string) ($row['booking_date'] ?? ''), 0, 10);
            if (isset($buckets[$dayKey])) {
                $buckets[$dayKey]['revenue'] += (float) ($row['total_amount'] ?? 0);
                $buckets[$dayKey]['count']++;
            }
        }

        $labels   = [];
        $revenues = [];
        $counts   = [];
        foreach ($buckets as $date => $vals) {
            $labels[]   = $date;
            $revenues[] = round($vals['revenue'], 2);
            $counts[]   = $vals['count'];
        }

        return [
            'labels'   => $labels,
            'revenues' => $revenues,
            'counts'   => $counts,
        ];
    }

    /**
     * Statistik dashboard untuk Super Admin (global) maupun Event Organizer (hanya acaranya).
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(string $roleSlug, int $userId): array
    {
        $isOrganizer = $roleSlug === 'organizer';

        $eventBuilder = $this->db->table('events')->where('deleted_at', null);
        if ($isOrganizer) {
            $eventBuilder->where('organizer_id', $userId);
        }
        $events   = $eventBuilder->get()->getResultArray();
        $eventIds = array_map(static fn (array $e): int => (int) $e['id'], $events);

        $totalEvents     = count($events);
        $totalQuota      = 0;
        $totalSold       = 0;
        $totalReserved   = 0;
        $totalBookings   = 0;
        $paidBookingsCnt = 0;
        $totalRevenue    = 0.0;
        $totalETickets   = 0;
        $totalCheckIns   = 0;
        $recentBookings  = [];
        $popularEvents   = [];
        $paidForTrend    = [];

        if ($eventIds !== []) {
            $tickets = $this->db->table('ticket_categories')
                ->whereIn('event_id', $eventIds)
                ->where('deleted_at', null)
                ->get()
                ->getResultArray();

            $soldByEvent  = [];
            $quotaByEvent = [];
            foreach ($tickets as $tc) {
                $eid                = (int) $tc['event_id'];
                $totalQuota        += (int) $tc['quota'];
                $totalSold         += (int) $tc['sold_qty'];
                $totalReserved     += (int) $tc['reserved_qty'];
                $soldByEvent[$eid]  = ($soldByEvent[$eid] ?? 0) + (int) $tc['sold_qty'];
                $quotaByEvent[$eid] = ($quotaByEvent[$eid] ?? 0) + (int) $tc['quota'];
            }

            $bookings = $this->db->table('bookings')
                ->select('bookings.*, events.event_name, users.name AS customer_name')
                ->join('events', 'events.id = bookings.event_id')
                ->join('users', 'users.id = bookings.user_id')
                ->whereIn('bookings.event_id', $eventIds)
                ->orderBy('bookings.id', 'DESC')
                ->get()
                ->getResultArray();

            $totalBookings  = count($bookings);
            $recentBookings = array_slice($bookings, 0, 5);

            $revByEvent = [];
            foreach ($bookings as $b) {
                if ($b['status'] === 'Paid') {
                    $paidBookingsCnt++;
                    $amt               = (float) $b['total_amount'];
                    $totalRevenue     += $amt;
                    $eid               = (int) $b['event_id'];
                    $revByEvent[$eid]  = ($revByEvent[$eid] ?? 0.0) + $amt;
                    $paidForTrend[]    = [
                        'booking_date' => (string) $b['booking_date'],
                        'total_amount' => $amt,
                    ];
                }
            }

            $totalETickets = $this->db->table('e_tickets')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->join('bookings', 'bookings.id = booking_items.booking_id')
                ->whereIn('bookings.event_id', $eventIds)
                ->countAllResults();

            $totalCheckIns = $this->db->table('check_ins')
                ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->join('bookings', 'bookings.id = booking_items.booking_id')
                ->whereIn('bookings.event_id', $eventIds)
                ->where('check_ins.status', 'success')
                ->countAllResults();

            foreach ($events as $ev) {
                $eid             = (int) $ev['id'];
                $popularEvents[] = [
                    'id'         => $eid,
                    'event_name' => $ev['event_name'],
                    'event_date' => $ev['event_date'],
                    'status'     => $ev['status'],
                    'quota'      => $quotaByEvent[$eid] ?? 0,
                    'sold_qty'   => $soldByEvent[$eid] ?? 0,
                    'revenue'    => $revByEvent[$eid] ?? 0.0,
                ];
            }
            usort($popularEvents, static fn (array $a, array $b): int => $b['sold_qty'] <=> $a['sold_qty']);
            $popularEvents = array_slice($popularEvents, 0, 5);
        }

        $checkinRate = $totalETickets > 0
            ? round(($totalCheckIns / $totalETickets) * 100, 1)
            : 0.0;

        return [
            'total_events'    => $totalEvents,
            'total_quota'     => $totalQuota,
            'total_sold'      => $totalSold,
            'total_available' => max(0, $totalQuota - $totalReserved - $totalSold),
            'total_bookings'  => $totalBookings,
            'paid_bookings'   => $paidBookingsCnt,
            'total_revenue'   => round($totalRevenue, 2),
            'total_etickets'  => $totalETickets,
            'total_checkins'  => $totalCheckIns,
            'checkin_rate'    => $checkinRate,
            'trend'           => $this->aggregateDailyTrend($paidForTrend, 7),
            'recent_bookings' => $recentBookings,
            'popular_events'  => $popularEvents,
        ];
    }

    /**
     * Menyusun 7 jenis laporan PRD (FR-061 s.d. FR-067) dengan filter periode/event dan scope role.
     *
     * @param array{event_id?: string, date_from?: string, date_to?: string} $filters
     *
     * @return array{type: string, title: string, columns: list<string>, rows: list<list<string|int|float>>, summary: array<string, string|int|float>}
     */
    public function getReportData(string $reportType, array $filters, string $roleSlug, int $userId): array
    {
        if (! isset(self::REPORT_TYPES[$reportType])) {
            $reportType = 'ticket_sales';
        }

        $isOrganizer = $roleSlug === 'organizer';
        $eventId     = isset($filters['event_id']) && ctype_digit((string) $filters['event_id']) ? (int) $filters['event_id'] : null;
        $dateFrom    = ! empty($filters['date_from']) ? trim((string) $filters['date_from']) : null;
        $dateTo      = ! empty($filters['date_to']) ? trim((string) $filters['date_to']) : null;

        return match ($reportType) {
            'events'             => $this->reportEvents($isOrganizer, $userId, $eventId, $dateFrom, $dateTo),
            'payments'           => $this->reportPayments($isOrganizer, $userId, $eventId, $dateFrom, $dateTo),
            'revenue_per_event'  => $this->reportRevenuePerEvent($isOrganizer, $userId, $eventId, $dateFrom, $dateTo),
            'sales_per_category' => $this->reportSalesPerCategory($isOrganizer, $userId, $eventId),
            'attendees'          => $this->reportAttendees($isOrganizer, $userId, $eventId),
            'attendance'         => $this->reportAttendance($isOrganizer, $userId, $eventId, $dateFrom, $dateTo),
            default              => $this->reportTicketSales($isOrganizer, $userId, $eventId, $dateFrom, $dateTo),
        };
    }

    public function exportPdfBinary(string $reportType, array $filters, string $roleSlug, int $userId): string
    {
        $report = $this->getReportData($reportType, $filters, $roleSlug, $userId);
        $html   = view('admin/reports/pdf_template', [
            'report'      => $report,
            'filters'     => $filters,
            'generatedAt' => date('Y-m-d H:i:s'),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function exportExcelBinary(string $reportType, array $filters, string $roleSlug, int $userId): string
    {
        $report      = $this->getReportData($reportType, $filters, $roleSlug, $userId);
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan TIKETIN');

        // Header judul
        $sheet->setCellValue('A1', 'TIKETIN — ' . $report['title']);
        $sheet->setCellValue('A2', 'Dibuat pada: ' . date('Y-m-d H:i:s'));

        // Kolom tabel di baris 4
        $colIdx = 1;
        foreach ($report['columns'] as $header) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($colLetter . '4', $header);
            $sheet->getStyle($colLetter . '4')->getFont()->setBold(true);
            $colIdx++;
        }

        // Isi baris data mulai baris 5
        $rowNum = 5;
        foreach ($report['rows'] as $row) {
            $c = 1;
            foreach ($row as $cellVal) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $sheet->setCellValue($colLetter . $rowNum, $cellVal);
                $c++;
            }
            $rowNum++;
        }

        $writer = new Xlsx($spreadsheet);
        $stream = fopen('php://temp', 'r+');
        $writer->save($stream);
        rewind($stream);
        $binary = (string) stream_get_contents($stream);
        fclose($stream);

        return $binary;
    }

    private function reportEvents(bool $isOrganizer, int $userId, ?int $eventId, ?string $dateFrom, ?string $dateTo): array
    {
        $b = $this->db->table('events')
            ->select('events.id, events.event_name, event_categories.category_name, users.name AS organizer_name, events.event_date, events.venue, events.status')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.deleted_at', null);

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('events.id', $eventId);
        }
        if ($dateFrom !== null) {
            $b->where('events.event_date >=', $dateFrom);
        }
        if ($dateTo !== null) {
            $b->where('events.event_date <=', $dateTo);
        }

        $data = $b->orderBy('events.event_date', 'ASC')->get()->getResultArray();
        $rows = [];
        foreach ($data as $r) {
            $rows[] = [$r['id'], $r['event_name'], $r['category_name'], $r['organizer_name'], $r['event_date'], $r['venue'], ucfirst($r['status'])];
        }

        return [
            'type'    => 'events',
            'title'   => self::REPORT_LABELS['events'],
            'columns' => ['ID', 'Nama Acara', 'Kategori', 'Organizer', 'Tanggal', 'Venue', 'Status'],
            'rows'    => $rows,
            'summary' => ['Total Acara' => count($rows)],
        ];
    }

    private function reportTicketSales(bool $isOrganizer, int $userId, ?int $eventId, ?string $dateFrom, ?string $dateTo): array
    {
        $b = $this->db->table('booking_items')
            ->select('bookings.booking_code, bookings.booking_date, bookings.status, events.event_name, ticket_categories.ticket_name, booking_items.quantity, booking_items.unit_price, booking_items.subtotal')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('bookings.status', 'Paid');

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('bookings.event_id', $eventId);
        }
        if ($dateFrom !== null) {
            $b->where('bookings.booking_date >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $b->where('bookings.booking_date <=', $dateTo . ' 23:59:59');
        }

        $data       = $b->orderBy('bookings.booking_date', 'DESC')->get()->getResultArray();
        $rows       = [];
        $totalQty   = 0;
        $totalSales = 0.0;
        foreach ($data as $r) {
            $totalQty   += (int) $r['quantity'];
            $totalSales += (float) $r['subtotal'];
            $rows[]      = [$r['booking_code'], $r['booking_date'], $r['event_name'], $r['ticket_name'], (int) $r['quantity'], (float) $r['unit_price'], (float) $r['subtotal']];
        }

        return [
            'type'    => 'ticket_sales',
            'title'   => self::REPORT_LABELS['ticket_sales'],
            'columns' => ['Kode Booking', 'Tanggal', 'Acara', 'Kategori Tiket', 'Qty', 'Harga Satuan', 'Subtotal'],
            'rows'    => $rows,
            'summary' => ['Total Tiket Terjual' => $totalQty, 'Total Nilai Tiket (Rp)' => round($totalSales, 2)],
        ];
    }

    private function reportPayments(bool $isOrganizer, int $userId, ?int $eventId, ?string $dateFrom, ?string $dateTo): array
    {
        $b = $this->db->table('payments')
            ->select('payments.payment_reference, bookings.booking_code, events.event_name, users.name AS customer_name, payments.payment_method, payments.amount, payments.payment_status, payments.paid_at')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id');

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('bookings.event_id', $eventId);
        }
        if ($dateFrom !== null) {
            $b->where('payments.created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $b->where('payments.created_at <=', $dateTo . ' 23:59:59');
        }

        $data      = $b->orderBy('payments.id', 'DESC')->get()->getResultArray();
        $rows      = [];
        $paidTotal = 0.0;
        foreach ($data as $r) {
            if ($r['payment_status'] === 'Paid') {
                $paidTotal += (float) $r['amount'];
            }
            $rows[] = [$r['payment_reference'], $r['booking_code'], $r['event_name'], $r['customer_name'], $r['payment_method'], (float) $r['amount'], $r['payment_status'], (string) ($r['paid_at'] ?? '-')];
        }

        return [
            'type'    => 'payments',
            'title'   => self::REPORT_LABELS['payments'],
            'columns' => ['Referensi', 'Kode Booking', 'Acara', 'Customer', 'Metode', 'Nominal', 'Status', 'Waktu Bayar'],
            'rows'    => $rows,
            'summary' => ['Total Transaksi' => count($rows), 'Total Paid (Rp)' => round($paidTotal, 2)],
        ];
    }

    private function reportRevenuePerEvent(bool $isOrganizer, int $userId, ?int $eventId, ?string $dateFrom, ?string $dateTo): array
    {
        $b = $this->db->table('bookings')
            ->select('bookings.event_id, events.event_name, events.event_date, bookings.subtotal, bookings.admin_fee, bookings.total_amount')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.status', 'Paid');

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('bookings.event_id', $eventId);
        }
        if ($dateFrom !== null) {
            $b->where('bookings.booking_date >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $b->where('bookings.booking_date <=', $dateTo . ' 23:59:59');
        }

        $grouped = [];
        foreach ($b->get()->getResultArray() as $r) {
            $eid = (int) $r['event_id'];
            if (! isset($grouped[$eid])) {
                $grouped[$eid] = [
                    'event_name' => $r['event_name'],
                    'event_date' => $r['event_date'],
                    'tx_count'   => 0,
                    'subtotal'   => 0.0,
                    'admin_fee'  => 0.0,
                    'total'      => 0.0,
                ];
            }
            $grouped[$eid]['tx_count']++;
            $grouped[$eid]['subtotal']  += (float) $r['subtotal'];
            $grouped[$eid]['admin_fee'] += (float) $r['admin_fee'];
            $grouped[$eid]['total']     += (float) $r['total_amount'];
        }

        $rows       = [];
        $grandTotal = 0.0;
        foreach ($grouped as $g) {
            $grandTotal += $g['total'];
            $rows[]      = [$g['event_name'], $g['event_date'], $g['tx_count'], round($g['subtotal'], 2), round($g['admin_fee'], 2), round($g['total'], 2)];
        }

        return [
            'type'    => 'revenue_per_event',
            'title'   => self::REPORT_LABELS['revenue_per_event'],
            'columns' => ['Acara', 'Tanggal', 'Transaksi Paid', 'Subtotal Tiket', 'Biaya Admin', 'Total Pendapatan'],
            'rows'    => $rows,
            'summary' => ['Grand Total Pendapatan (Rp)' => round($grandTotal, 2)],
        ];
    }

    private function reportSalesPerCategory(bool $isOrganizer, int $userId, ?int $eventId): array
    {
        $b = $this->db->table('ticket_categories')
            ->select('events.event_name, ticket_categories.ticket_name, ticket_categories.price, ticket_categories.quota, ticket_categories.reserved_qty, ticket_categories.sold_qty')
            ->join('events', 'events.id = ticket_categories.event_id')
            ->where('ticket_categories.deleted_at', null);

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('ticket_categories.event_id', $eventId);
        }

        $rows      = [];
        $totalSold = 0;
        foreach ($b->orderBy('events.event_date', 'ASC')->get()->getResultArray() as $r) {
            $avail      = max(0, (int) $r['quota'] - (int) $r['reserved_qty'] - (int) $r['sold_qty']);
            $estRev     = (float) $r['price'] * (int) $r['sold_qty'];
            $totalSold += (int) $r['sold_qty'];
            $rows[]     = [$r['event_name'], $r['ticket_name'], (float) $r['price'], (int) $r['quota'], (int) $r['sold_qty'], $avail, round($estRev, 2)];
        }

        return [
            'type'    => 'sales_per_category',
            'title'   => self::REPORT_LABELS['sales_per_category'],
            'columns' => ['Acara', 'Kategori Tiket', 'Harga', 'Kuota', 'Terjual', 'Sisa', 'Nilai Penjualan'],
            'rows'    => $rows,
            'summary' => ['Total Tiket Terjual' => $totalSold],
        ];
    }

    private function reportAttendees(bool $isOrganizer, int $userId, ?int $eventId): array
    {
        $b = $this->db->table('e_tickets')
            ->select('e_tickets.ticket_code, e_tickets.attendee_name, e_tickets.attendee_email, events.event_name, ticket_categories.ticket_name, bookings.booking_code, e_tickets.status')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id');

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('bookings.event_id', $eventId);
        }

        $rows = [];
        foreach ($b->orderBy('e_tickets.id', 'DESC')->get()->getResultArray() as $r) {
            $rows[] = [$r['ticket_code'], $r['attendee_name'], $r['attendee_email'], $r['event_name'], $r['ticket_name'], $r['booking_code'], $r['status']];
        }

        return [
            'type'    => 'attendees',
            'title'   => self::REPORT_LABELS['attendees'],
            'columns' => ['Kode Tiket', 'Nama Peserta', 'Email', 'Acara', 'Kategori', 'Booking', 'Status'],
            'rows'    => $rows,
            'summary' => ['Total Peserta (E-Ticket)' => count($rows)],
        ];
    }

    private function reportAttendance(bool $isOrganizer, int $userId, ?int $eventId, ?string $dateFrom, ?string $dateTo): array
    {
        $b = $this->db->table('check_ins')
            ->select('check_ins.checkin_time, e_tickets.ticket_code, e_tickets.attendee_name, events.event_name, ticket_categories.ticket_name, users.name AS officer_name, check_ins.status')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = check_ins.officer_id');

        if ($isOrganizer) {
            $b->where('events.organizer_id', $userId);
        }
        if ($eventId !== null) {
            $b->where('bookings.event_id', $eventId);
        }
        if ($dateFrom !== null) {
            $b->where('check_ins.checkin_time >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null) {
            $b->where('check_ins.checkin_time <=', $dateTo . ' 23:59:59');
        }

        $rows         = [];
        $successCount = 0;
        foreach ($b->orderBy('check_ins.checkin_time', 'DESC')->get()->getResultArray() as $r) {
            if ($r['status'] === 'success') {
                $successCount++;
            }
            $rows[] = [$r['checkin_time'], $r['ticket_code'], $r['attendee_name'], $r['event_name'], $r['ticket_name'], $r['officer_name'], $r['status']];
        }

        return [
            'type'    => 'attendance',
            'title'   => self::REPORT_LABELS['attendance'],
            'columns' => ['Waktu Check-in', 'Kode Tiket', 'Nama Peserta', 'Acara', 'Kategori', 'Petugas', 'Status'],
            'rows'    => $rows,
            'summary' => ['Total Log Scan' => count($rows), 'Check-in Sukses' => $successCount],
        ];
    }
}
