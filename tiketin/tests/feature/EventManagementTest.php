<?php

namespace Tests\Feature;

use App\Database\Seeds\DemoSeeder;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\RoleModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Lapis 3 (Ticket04): Feature / HTTP Integration Test untuk Homepage live DB,
 * katalog /events & /events/{slug}, CRUD kategori/event/tiket, isolasi organizer_id,
 * dan keamanan validasi upload poster.
 */
final class EventManagementTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DemoSeeder::class;

    private function makeSession(array $user, string $slug): array
    {
        return [
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'role_id'    => (int) $user['role_id'],
            'role_name'  => $user['role_name'],
            'role_slug'  => $slug,
        ];
    }

    private function postWithCsrf(string $path, array $params = [], array $session = []): \CodeIgniter\Test\TestResponse
    {
        $security = service('security');
        $params[$security->getTokenName()] = $security->getHash();

        return $this->withHeaders([
            $security->getHeaderName() => $security->getHash(),
        ])->withSession($session)->post($path, $params);
    }

    public function testPublicHomepageCatalogAndEventDetailRenderLiveDatabaseData(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Indonesia Tech &amp; AI Summit 2026');
        $home->assertDontSee('id="eventDetailModal"');

        $catalog = $this->get('events?q=surabaya&category=festival-pameran');
        $catalog->assertStatus(200);
        $catalog->assertSee('Surabaya Creative &amp; Culinary Fest');

        $detail = $this->get('events/indonesia-tech-ai-summit-2026');
        $detail->assertStatus(200);
        $detail->assertSee('Early Bird');
        $detail->assertSee('VIP Access');
    }

    public function testOrganizerCreatesOwnEventAndTicketButIsBlockedFromOtherOrganizer(): void
    {
        $userModel    = new UserModel();
        $roleModel    = new RoleModel();
        $catModel     = new EventCategoryModel();
        $eventModel   = new EventModel();
        $ticketModel  = new TicketCategoryModel();
        $officerModel = new EventOfficerModel();

        $org1    = $userModel->findWithRoleByEmail('organizer@tiketin.local');
        $officer = $userModel->findWithRoleByEmail('officer@tiketin.local');
        $orgRole = $roleModel->findByName('Event Organizer');

        // Buat Organizer kedua
        $org2Id = (int) $userModel->insert([
            'role_id'  => $orgRole['id'],
            'name'     => 'Organizer Kedua',
            'email'    => 'org2@tiketin.local',
            'password' => password_hash('OrgTwo123!', PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);
        $org2 = $userModel->findWithRoleById($org2Id);

        $org1Session = $this->makeSession($org1, 'organizer');
        $org2Session = $this->makeSession($org2, 'organizer');
        $cat         = $catModel->findBySlug('seminar-workshop');

        // Organizer tidak boleh akses CRUD master kategori acara (khusus Super Admin)
        $this->withSession($org1Session)->get('admin/event-categories')->assertStatus(403);

        // Organizer 1 membuat acara baru + menugaskan Ticket Officer
        $resCreate = $this->postWithCsrf('admin/events', [
            'category_id' => $cat['id'],
            'event_name'  => 'Workshop Keamanan Web CI4',
            'description' => 'Pembahasan CSRF, XSS, dan upload aman.',
            'event_date'  => '2027-03-10',
            'start_time'  => '09:00',
            'end_time'    => '15:00',
            'venue'       => 'Auditorium PBKK',
            'address'     => 'Surabaya',
            'status'      => 'published',
            'officer_ids' => [$officer['id']],
        ], $org1Session);
        $resCreate->assertRedirectTo(site_url('admin/events'));

        $createdEvent = $eventModel->where('slug', 'workshop-keamanan-web-ci4')->first();
        $this->assertNotNull($createdEvent);
        $this->assertSame((int) $org1['id'], (int) $createdEvent['organizer_id']);
        $this->assertTrue($officerModel->isOfficerAssigned((int) $createdEvent['id'], (int) $officer['id']));

        // Organizer 1 membuat kategori tiket untuk acaranya sendiri
        $resTicket = $this->postWithCsrf('admin/tickets', [
            'event_id'      => $createdEvent['id'],
            'ticket_name'   => 'Reguler PBKK',
            'price'         => 100000,
            'quota'         => 60,
            'max_per_order' => 3,
            'status'        => 'active',
        ], $org1Session);
        $resTicket->assertRedirect();

        $createdTicket = $ticketModel->where('event_id', $createdEvent['id'])->first();
        $this->assertNotNull($createdTicket);

        // Organizer 2 HARUS DITOLAK (403) saat mencoba edit/hapus event & tiket milik Organizer 1
        $this->withSession($org2Session)->get('admin/events/' . $createdEvent['id'] . '/edit')->assertStatus(403);
        $this->postWithCsrf('admin/events/' . $createdEvent['id'] . '/delete', [], $org2Session)->assertStatus(403);
        $this->withSession($org2Session)->get('admin/tickets/' . $createdTicket['id'] . '/edit')->assertStatus(403);
        $this->postWithCsrf('admin/tickets/' . $createdTicket['id'] . '/delete', [], $org2Session)->assertStatus(403);
    }

    public function testSuperAdminCreatesEventCategorySuccessfully(): void
    {
        $admin        = (new UserModel())->findWithRoleByEmail('admin@tiketin.local');
        $adminSession = $this->makeSession($admin, 'admin');

        $res = $this->postWithCsrf('admin/event-categories', [
            'category_name' => 'Olahraga & E-Sports',
            'description'   => 'Turnamen olahraga dan e-sports.',
        ], $adminSession);
        $res->assertRedirectTo(site_url('admin/event-categories'));

        $saved = (new EventCategoryModel())->findBySlug('olahraga-e-sports');
        $this->assertNotNull($saved);
        $this->assertSame('Olahraga & E-Sports', $saved['category_name']);
    }
}
