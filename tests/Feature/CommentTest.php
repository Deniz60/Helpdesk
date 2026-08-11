<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $agent;
    protected User $customer1;
    protected User $customer2;
    protected Category $category;
    protected Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin     = User::factory()->admin()->create();
        $this->agent     = User::factory()->agent()->create();
        $this->customer1 = User::factory()->customer()->create();
        $this->customer2 = User::factory()->customer()->create();

        $this->category  = Category::create(['name' => 'Genel', 'slug' => 'genel']);

        $this->ticket    = Ticket::create([
            'customer_id' => $this->customer1->id,
            'agent_id'    => $this->agent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Test Talebi',
            'description' => 'Test açıklaması detaylı',
        ]);
    }

    public function test_customer_can_comment_on_own_ticket(): void
    {
        $response = $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body' => 'Sorunum devam ediyor.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('comments', [
            'ticket_id'   => $this->ticket->id,
            'user_id'     => $this->customer1->id,
            'body'        => 'Sorunum devam ediyor.',
            'is_internal' => false,
        ]);
    }

    public function test_customer_cannot_comment_on_other_customer_ticket(): void
    {
        $response = $this->actingAs($this->customer2)->post(route('comments.store', $this->ticket), [
            'body' => 'İzinsiz yorum denemesi',
        ]);

        $response->assertStatus(403);
    }

    public function test_customer_cannot_create_internal_note(): void
    {
        // Müşteri is_internal = 1 yollasa bile sistem bunu false yapmalıdır
        $response = $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body'        => 'Dahili not sızdırma denemesi',
            'is_internal' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('comments', [
            'ticket_id'   => $this->ticket->id,
            'body'        => 'Dahili not sızdırma denemesi',
            'is_internal' => false, // false kalmalı
        ]);
    }

    public function test_agent_can_create_internal_note(): void
    {
        $response = $this->actingAs($this->agent)->post(route('comments.store', $this->ticket), [
            'body'        => 'Bu bir agent dahili notudur.',
            'is_internal' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('comments', [
            'ticket_id'   => $this->ticket->id,
            'user_id'     => $this->agent->id,
            'is_internal' => true,
        ]);
    }

    public function test_customer_cannot_see_internal_notes(): void
    {
        // Yorumları ve dahili notu oluştur
        Comment::create([
            'ticket_id'   => $this->ticket->id,
            'user_id'     => $this->agent->id,
            'body'        => 'Müşterinin Görmesi Gereken Genel Cevap',
            'is_internal' => false,
        ]);

        Comment::create([
            'ticket_id'   => $this->ticket->id,
            'user_id'     => $this->agent->id,
            'body'        => 'GİZLİ DAHİLİ NOT - Sadece Ekip Görür',
            'is_internal' => true,
        ]);

        // Müşteri ticket detayına bakınca dahili notu GÖRMEMELİ
        $response = $this->actingAs($this->customer1)->get(route('tickets.show', $this->ticket));
        $response->assertStatus(200);
        $response->assertSee('Müşterinin Görmesi Gereken Genel Cevap');
        $response->assertDontSee('GİZLİ DAHİLİ NOT');

        // Agent veya Admin bakınca dahili notu GÖRMELİ
        $agentResponse = $this->actingAs($this->agent)->get(route('tickets.show', $this->ticket));
        $agentResponse->assertSee('GİZLİ DAHİLİ NOT');
    }
}
