<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Category $cat1;
    protected Category $cat2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();

        $this->cat1 = Category::create(['name' => 'Yazılım', 'slug' => 'yazilim']);
        $this->cat2 = Category::create(['name' => 'Donanım', 'slug' => 'donanim']);

        Ticket::create([
            'customer_id' => $this->admin->id,
            'category_id' => $this->cat1->id,
            'subject'     => 'Fatura Hatası İncelemesi',
            'description' => 'Aylık abonelik faturasında hata oluştu',
            'priority'    => 'high',
            'status'      => 'open',
        ]);

        Ticket::create([
            'customer_id' => $this->admin->id,
            'category_id' => $this->cat2->id,
            'subject'     => 'Yazıcı Çalışmıyor',
            'description' => 'Ofisteki ağ yazıcısı çıktı vermiyor',
            'priority'    => 'low',
            'status'      => 'resolved',
        ]);
    }

    public function test_filter_by_status(): void
    {
        $response = $this->actingAs($this->admin)->get(route('tickets.index', ['status' => 'resolved']));

        $response->assertStatus(200);
        $response->assertSee('Yazıcı Çalışmıyor');
        $response->assertDontSee('Fatura Hatası İncelemesi');
    }

    public function test_filter_by_priority(): void
    {
        $response = $this->actingAs($this->admin)->get(route('tickets.index', ['priority' => 'high']));

        $response->assertStatus(200);
        $response->assertSee('Fatura Hatası İncelemesi');
        $response->assertDontSee('Yazıcı Çalışmıyor');
    }

    public function test_filter_by_category(): void
    {
        $response = $this->actingAs($this->admin)->get(route('tickets.index', ['category_id' => $this->cat2->id]));

        $response->assertStatus(200);
        $response->assertSee('Yazıcı Çalışmıyor');
        $response->assertDontSee('Fatura Hatası İncelemesi');
    }

    public function test_filter_by_search_keyword(): void
    {
        $response = $this->actingAs($this->admin)->get(route('tickets.index', ['search' => 'faturasında']));

        $response->assertStatus(200);
        $response->assertSee('Fatura Hatası İncelemesi');
        $response->assertDontSee('Yazıcı Çalışmıyor');
    }
}
