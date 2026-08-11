<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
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

        $this->admin     = User::factory()->create(['role' => UserRole::Admin]);
        $this->agent     = User::factory()->create(['role' => UserRole::Agent]);
        $this->customer1 = User::factory()->create(['role' => UserRole::Customer]);
        $this->customer2 = User::factory()->create(['role' => UserRole::Customer]);

        $this->category  = Category::create(['name' => 'Genel', 'slug' => 'genel']);
    }

    public function test_customer_can_create_ticket(): void
    {
        $response = $this->actingAs($this->customer1)->post(route('tickets.store'), [
            'subject'     => 'İnternet Bağlantı Sorunu',
            'category_id' => $this->category->id,
            'priority'    => 'high',
            'description' => 'İnternetim saatlerdir kesik, yardım bekliyorum.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tickets', [
            'subject'     => 'İnternet Bağlantı Sorunu',
            'customer_id' => $this->customer1->id,
            'priority'    => 'high',
            'status'      => 'open',
        ]);
    }

    public function test_customer_can_only_see_own_tickets(): void
    {
        $ticket1 = Ticket::create([
            'customer_id' => $this->customer1->id,
            'category_id' => $this->category->id,
            'subject'     => 'Customer 1 Talebi',
            'description' => 'Test açıklaması 10 karakter',
        ]);

        $ticket2 = Ticket::create([
            'customer_id' => $this->customer2->id,
            'category_id' => $this->category->id,
            'subject'     => 'Customer 2 Talebi',
            'description' => 'Test açıklaması 10 karakter',
        ]);

        // Customer1 listesinde ticket1 görünmeli, ticket2 görünmemeli
        $response = $this->actingAs($this->customer1)->get(route('tickets.index'));
        $response->assertStatus(200);
        $response->assertSee('Customer 1 Talebi');
        $response->assertDontSee('Customer 2 Talebi');

        // Customer1, Customer2'nin ticket'ına girmeye çalışırsa 403 almalı
        $showResponse = $this->actingAs($this->customer1)->get(route('tickets.show', $ticket2));
        $showResponse->assertStatus(403);
    }

    public function test_agent_can_only_see_assigned_tickets(): void
    {
        $otherAgent = User::factory()->create(['role' => UserRole::Agent]);

        $assignedTicket = Ticket::create([
            'customer_id' => $this->customer1->id,
            'agent_id'    => $this->agent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Agent 1 Atanmış Talep',
            'description' => 'Test açıklaması 10 karakter',
        ]);

        $unassignedTicket = Ticket::create([
            'customer_id' => $this->customer1->id,
            'agent_id'    => $otherAgent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Diğer Agent Talebi',
            'description' => 'Test açıklaması 10 karakter',
        ]);

        // Agent1 kendi listesinde sadece assignedTicket görmeli
        $response = $this->actingAs($this->agent)->get(route('tickets.index'));
        $response->assertStatus(200);
        $response->assertSee('Agent 1 Atanmış Talep');
        $response->assertDontSee('Diğer Agent Talebi');

        // Başkasının ticket'ına girmeye çalışırsa 403 almalı
        $showResponse = $this->actingAs($this->agent)->get(route('tickets.show', $unassignedTicket));
        $showResponse->assertStatus(403);
    }

    public function test_admin_can_see_all_tickets_and_assign_agent(): void
    {
        $ticket = Ticket::create([
            'customer_id' => $this->customer1->id,
            'category_id' => $this->category->id,
            'subject'     => 'Atanmamış Talep',
            'description' => 'Test açıklaması 10 karakter',
        ]);

        // Admin tüm ticketları görebilir
        $response = $this->actingAs($this->admin)->get(route('tickets.index'));
        $response->assertStatus(200);
        $response->assertSee('Atanmamış Talep');

        // Admin agent atayabilir
        $assignResponse = $this->actingAs($this->admin)->post(route('tickets.assign', $ticket), [
            'agent_id' => $this->agent->id,
        ]);

        $assignResponse->assertRedirect();
        $this->assertDatabaseHas('tickets', [
            'id'       => $ticket->id,
            'agent_id' => $this->agent->id,
        ]);
    }

    public function test_only_agent_role_user_can_be_assigned_to_ticket(): void
    {
        $ticket = Ticket::create([
            'customer_id' => $this->customer1->id,
            'category_id' => $this->category->id,
            'subject'     => 'Atama Test Talebi',
            'description' => 'Test açıklaması 10 karakter',
        ]);

        // 1. Admin kullanıcısı agent_id olarak atanamaz
        $responseAdmin = $this->actingAs($this->admin)->post(route('tickets.assign', $ticket), [
            'agent_id' => $this->admin->id,
        ]);
        $responseAdmin->assertSessionHasErrors(['agent_id']);

        // 2. Customer kullanıcısı agent_id olarak atanamaz
        $responseCustomer = $this->actingAs($this->admin)->post(route('tickets.assign', $ticket), [
            'agent_id' => $this->customer1->id,
        ]);
        $responseCustomer->assertSessionHasErrors(['agent_id']);

        // 3. Gerçek Agent atanabilir
        $responseAgent = $this->actingAs($this->admin)->post(route('tickets.assign', $ticket), [
            'agent_id' => $this->agent->id,
        ]);
        $responseAgent->assertRedirect();
        $this->assertDatabaseHas('tickets', [
            'id'       => $ticket->id,
            'agent_id' => $this->agent->id,
        ]);
    }

    public function test_validation_errors_returned_on_invalid_store(): void
    {
        $response = $this->actingAs($this->customer1)->post(route('tickets.store'), [
            'subject' => '', // Boş
            'description' => 'Kısa', // 10 karakterden az
        ]);

        $response->assertSessionHasErrors(['subject', 'category_id', 'priority', 'description']);
    }
}
