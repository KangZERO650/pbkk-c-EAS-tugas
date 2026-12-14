<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\TicketService;

class HomeController extends BaseController
{
    private const CATEGORY_VISUALS = [
        'seminar-workshop'    => ['icon' => 'bi-easel2', 'gradient' => 'linear-gradient(135deg, #123B72 0%, #2563EB 100%)'],
        'konser-pertunjukan'  => ['icon' => 'bi-music-note-beamed', 'gradient' => 'linear-gradient(135deg, #1E293B 0%, #123B72 55%, #2563EB 100%)'],
        'kegiatan-pendidikan' => ['icon' => 'bi-mortarboard', 'gradient' => 'linear-gradient(135deg, #123B72 0%, #0EA5E9 100%)'],
        'festival-pameran'    => ['icon' => 'bi-stars', 'gradient' => 'linear-gradient(135deg, #0F3460 0%, #1D4ED8 65%, #D97706 100%)'],
        'kegiatan-komunitas'  => ['icon' => 'bi-people', 'gradient' => 'linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%)'],
    ];

    /**
     * Halaman utama (Homepage) TIKETIN berbasis data live PostgreSQL.
     */
    public function index(): string
    {
        $categoryModel = new EventCategoryModel();
        $eventModel    = new EventModel();
        $ticketModel   = new TicketCategoryModel();
        $ticketService = new TicketService();

        $rawCategories = $categoryModel->orderBy('id', 'ASC')->findAll();
        $publishedEvents = $eventModel->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, users.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.status', 'published')
            ->orderBy('events.event_date', 'ASC')
            ->findAll();

        $eventIds     = array_map(static fn (array $e): int => (int) $e['id'], $publishedEvents);
        $ticketsByEvt = [];
        if ($eventIds !== []) {
            $allTickets = $ticketModel->whereIn('event_id', $eventIds)
                ->where('status', 'active')
                ->orderBy('price', 'ASC')
                ->findAll();
            foreach ($allTickets as $t) {
                $ticketsByEvt[(int) $t['event_id']][] = $t;
            }
        }

        $categoryCounts = [];
        $enrichedEvents = [];
        foreach ($publishedEvents as $ev) {
            $eid = (int) $ev['id'];
            $cid = (int) $ev['category_id'];
            $categoryCounts[$cid] = ($categoryCounts[$cid] ?? 0) + 1;

            $tickets = $ticketsByEvt[$eid] ?? [];
            $summary = $ticketService->summarizeEventTickets($tickets);
            $visual  = self::CATEGORY_VISUALS[$ev['category_slug']] ?? [
                'icon'     => 'bi-calendar-event',
                'gradient' => 'linear-gradient(135deg, #123B72 0%, #2563EB 100%)',
            ];

            $ev['min_price']     = $summary['min_price'];
            $ev['quota']         = $summary['total_quota'];
            $ev['sold_qty']      = $summary['total_sold'];
            $ev['available_qty'] = $summary['total_available'];
            $ev['has_on_sale']   = $summary['has_on_sale'];
            $ev['icon']          = $visual['icon'];
            $ev['gradient']      = $visual['gradient'];
            $enrichedEvents[]    = $ev;
        }

        $categories = [];
        foreach ($rawCategories as $cat) {
            $visual = self::CATEGORY_VISUALS[$cat['slug']] ?? [
                'icon'     => 'bi-tag',
                'gradient' => 'linear-gradient(135deg, #123B72 0%, #2563EB 100%)',
            ];
            $categories[] = [
                'id'          => (int) $cat['id'],
                'slug'        => $cat['slug'],
                'name'        => $cat['category_name'],
                'icon'        => $visual['icon'],
                'description' => (string) ($cat['description'] ?? ''),
                'count'       => $categoryCounts[(int) $cat['id']] ?? 0,
            ];
        }

        // Event Populer: urut berdasarkan tiket terjual terbanyak, lalu tanggal terdekat
        $popularEvents = $enrichedEvents;
        usort($popularEvents, static function (array $a, array $b): int {
            $cmp = $b['sold_qty'] <=> $a['sold_qty'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string) $a['event_date'], (string) $b['event_date']);
        });
        $popularEvents = array_slice($popularEvents, 0, 4);

        // Event Terbaru: urut berdasarkan id terbaru
        $latestEvents = $enrichedEvents;
        usort($latestEvents, static fn (array $a, array $b): int => ((int) $b['id']) <=> ((int) $a['id']));
        $latestEvents = array_slice($latestEvents, 0, 4);

        return view('public/home', [
            'pageTitle'      => 'TIKETIN — Platform Pemesanan Tiket Online & E-Ticket QR',
            'categories'     => $categories,
            'popularEvents'  => $popularEvents,
            'latestEvents'   => $latestEvents,
            'totalPublished' => count($enrichedEvents),
        ]);
    }
}
