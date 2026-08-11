<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $agent;
    protected User $customer1;
    protected User $customer2;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin     = User::factory()->admin()->create();
        $this->agent     = User::factory()->agent()->create();
        $this->customer1 = User::factory()->customer()->create();
        $this->customer2 = User::factory()->customer()->create();

        $this->category  = Category::create(['name' => 'API Kategori', 'slug' => 'api-kategori']);
    }

    public function test_customer_can_only_see_own_tickets_via_api(): void
    {
        $ticket1 = Ticket::create([
            'customer_id' => $this->customer1->id,
            'category_id' => $this->category->id,
            'subject'     => 'Customer 1 API Talebi',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        $ticket2 = Ticket::create([
            'customer_id' => $this->customer2->id,
            'category_id' => $this->category->id,
            'subject'     => 'Customer 2 API Talebi',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        Sanctum::actingAs($this->customer1);

        $response = $this->getJson(route('api.tickets.index'));

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.subject', 'Customer 1 API Talebi');
    }

    public function test_agent_can_only_see_assigned_tickets_via_api(): void
    {
        $otherAgent = User::factory()->agent()->create();

        Ticket::create([
            'customer_id' => $this->customer1->id,
            'agent_id'    => $this->agent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Atanmış API Talebi',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        Ticket::create([
            'customer_id' => $this->customer1->id,
            'agent_id'    => $otherAgent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Diğer Agent API Talebi',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        Sanctum::actingAs($this->agent);

        $response = $this->getJson(route('api.tickets.index'));

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.subject', 'Atanmış API Talebi');
    }

    public function test_admin_can_see_all_tickets_via_api(): void
    {
        Ticket::create([
            'customer_id' => $this->customer1->id,
            'category_id' => $this->category->id,
            'subject'     => 'Talep 1',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        Ticket::create([
            'customer_id' => $this->customer2->id,
            'category_id' => $this->category->id,
            'subject'     => 'Talep 2',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->getJson(route('api.tickets.index'));

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    public function test_customer_can_create_ticket_via_api(): void
    {
        Sanctum::actingAs($this->customer1);

        $response = $this->postJson(route('api.tickets.store'), [
            'subject'     => 'API Üzerinden Yeni Talep',
            'category_id' => $this->category->id,
            'priority'    => 'critical',
            'description' => 'Bu talep Sanctum API ile oluşturuldu.',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.subject', 'API Üzerinden Yeni Talep');
        $response->assertJsonPath('data.priority.value', 'critical');

        $this->assertDatabaseHas('tickets', [
            'subject'     => 'API Üzerinden Yeni Talep',
            'customer_id' => $this->customer1->id,
        ]);
    }

    public function test_invalid_ticket_creation_returns_422_validation_error(): void
    {
        Sanctum::actingAs($this->customer1);

        $response = $this->postJson(route('api.tickets.store'), [
            'subject'     => '',
            'category_id' => 9999, // Olmayan kategori
            'priority'    => 'invalid-priority',
            'description' => 'Kısa', // 10 karakterden az
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['subject', 'category_id', 'priority', 'description']);
    }

    public function test_unauthorized_user_cannot_view_other_user_ticket_details(): void
    {
        $ticket = Ticket::create([
            'customer_id' => $this->customer2->id,
            'category_id' => $this->category->id,
            'subject'     => 'Gizli Müşteri 2 Talebi',
            'description' => 'Açıklama metni 10 karakter',
        ]);

        // Customer1 Customer2'nin talebine erişmeye çalıştığında 403 Forbidden almalı
        Sanctum::actingAs($this->customer1);

        $response = $this->getJson(route('api.tickets.show', $ticket));

        $response->assertStatus(403);
    }
}
