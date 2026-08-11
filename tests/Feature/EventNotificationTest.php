<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Events\CommentCreated;
use App\Events\TicketStatusChanged;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use App\Notifications\TicketStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EventNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $agent;
    protected User $customer;
    protected Category $category;
    protected Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin    = User::factory()->admin()->create();
        $this->agent    = User::factory()->agent()->create();
        $this->customer = User::factory()->customer()->create();

        $this->category = Category::create(['name' => 'Genel', 'slug' => 'genel']);

        $this->ticket   = Ticket::create([
            'customer_id' => $this->customer->id,
            'agent_id'    => $this->agent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Bildirim Test Talebi',
            'description' => 'Test açıklaması',
            'status'      => TicketStatus::Open,
        ]);
    }

    public function test_ticket_status_changed_event_dispatched_only_when_status_changes(): void
    {
        Event::fake([TicketStatusChanged::class]);

        // Durum değiştir: Open -> InProgress
        $this->actingAs($this->agent)->put(route('tickets.update', $this->ticket), [
            'status' => TicketStatus::InProgress->value,
        ]);

        Event::assertDispatched(TicketStatusChanged::class, function ($event) {
            return $event->ticket->id === $this->ticket->id &&
                   $event->oldStatus === TicketStatus::Open &&
                   $event->newStatus === TicketStatus::InProgress;
        });

        // Durum DEĞİŞTİRİLMEDEN aynı status ile kaydedildiğinde event TETİKLENMEMELİ
        Event::fake([TicketStatusChanged::class]);

        $this->actingAs($this->agent)->put(route('tickets.update', $this->ticket), [
            'status' => TicketStatus::InProgress->value, // Aynı durum!
        ]);

        Event::assertNotDispatched(TicketStatusChanged::class);
    }

    public function test_comment_created_event_dispatched_on_new_comment(): void
    {
        Event::fake([CommentCreated::class]);

        $this->actingAs($this->customer)->post(route('comments.store', $this->ticket), [
            'body' => 'Yeni müşteri yorumu',
        ]);

        Event::assertDispatched(CommentCreated::class);
    }

    public function test_status_change_sends_queued_notification_to_customer_and_agent_excluding_actor(): void
    {
        Notification::fake();

        // Agent durumu kapalı yaptı
        $this->actingAs($this->agent)->put(route('tickets.update', $this->ticket), [
            'status' => TicketStatus::Closed->value,
        ]);

        // Müşteri bilgilendirilmeli (çünkü işlemi yapan müşteri değil)
        Notification::assertSentTo(
            $this->customer,
            TicketStatusChangedNotification::class,
            function ($notification) {
                return $notification->newStatus === TicketStatus::Closed;
            }
        );

        // İşlemi yapan Agent'a bildirim gitmemeli (Spam önleme)
        Notification::assertNotSentTo(
            $this->agent,
            TicketStatusChangedNotification::class
        );
    }

    public function test_customer_comment_notifies_assigned_agent(): void
    {
        Notification::fake();

        $this->actingAs($this->customer)->post(route('comments.store', $this->ticket), [
            'body' => 'Agent için yanıt yazıyorum',
        ]);

        // Agent bildirim almalı
        Notification::assertSentTo(
            $this->agent,
            NewCommentNotification::class
        );

        // Yazan Müşteriye kendi bildirim gitmemeli
        Notification::assertNotSentTo(
            $this->customer,
            NewCommentNotification::class
        );
    }

    public function test_internal_note_does_not_notify_customer(): void
    {
        Notification::fake();

        // Agent dahili not bıraktı
        $this->actingAs($this->agent)->post(route('comments.store', $this->ticket), [
            'body'        => 'GİZLİ İÇ NOT',
            'is_internal' => 1,
        ]);

        // Müşteriye dahili not bildirimi GİTMEMELİ
        Notification::assertNotSentTo(
            $this->customer,
            NewCommentNotification::class
        );
    }
}
