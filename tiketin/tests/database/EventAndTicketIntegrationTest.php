<?php

namespace Tests\Database;

use App\Database\Seeds\DemoSeeder;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Lapis 2 (Ticket04): Service & DB Integration Test pada PostgreSQL (tiketin_test)
 * untuk pencarian portabel LOWER(...), publikasi event, stok tiket, dan penugasan officer.
 */
final class EventAndTicketIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DemoSeeder::class;

    public function testCaseInsensitivePortableSearchAndPublishedFilterOnPostgreSql(): void
    {
        $eventModel = new EventModel();

        // Pencarian case-insensitive menggunakan LOWER(...) di PostgreSQL
        $matches = $eventModel->select('events.*')
            ->where('events.status', 'published')
            ->where('LOWER(events.event_name) LIKE', '%' . strtolower('SURABAYA') . '%')
            ->findAll();

        $this->assertCount(1, $matches);
        $this->assertSame('surabaya-creative-culinary-fest', $matches[0]['slug']);

        // Event berstatus draft tidak muncul di findPublishedBySlug
        $organizer = (new UserModel())->findWithRoleByEmail('organizer@tiketin.local');
        $eventModel->insert([
            'organizer_id' => $organizer['id'],
            'category_id'  => $matches[0]['category_id'],
            'event_name'   => 'Draft Rahasia',
            'slug'         => 'draft-rahasia',
            'event_date'   => '2027-02-15',
            'start_time'   => '09:00:00',
            'end_time'     => '12:00:00',
            'venue'        => 'Lab',
            'status'       => 'draft',
        ]);

        $this->assertNull($eventModel->findPublishedBySlug('draft-rahasia'));
        $this->assertNotNull($eventModel->findPublishedBySlug('indonesia-tech-ai-summit-2026'));
    }

    public function testTicketServiceSummarizesRealDatabaseTicketsAndOfficerAssignment(): void
    {
        $eventModel    = new EventModel();
        $ticketModel   = new TicketCategoryModel();
        $officerModel  = new EventOfficerModel();
        $ticketService = new TicketService();

        $summit  = $eventModel->findPublishedBySlug('indonesia-tech-ai-summit-2026');
        $this->assertNotNull($summit);

        $tickets = $ticketModel->findByEvent((int) $summit['id'], true);
        $this->assertCount(3, $tickets);

        $summary = $ticketService->summarizeEventTickets($tickets);
        $this->assertSame(150000.0, $summary['min_price']);
        $this->assertSame(230, $summary['total_quota']);
        $this->assertSame(230, $summary['total_available']);
        $this->assertTrue($summary['has_on_sale']);

        $officer = (new UserModel())->findWithRoleByEmail('officer@tiketin.local');
        $this->assertTrue($officerModel->isOfficerAssigned((int) $summit['id'], (int) $officer['id']));
    }
}
