<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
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

        Storage::fake('local');

        $this->admin     = User::factory()->admin()->create();
        $this->agent     = User::factory()->agent()->create();
        $this->customer1 = User::factory()->customer()->create();
        $this->customer2 = User::factory()->customer()->create();

        $this->category  = Category::create(['name' => 'Genel', 'slug' => 'genel']);

        $this->ticket    = Ticket::create([
            'customer_id' => $this->customer1->id,
            'agent_id'    => $this->agent->id,
            'category_id' => $this->category->id,
            'subject'     => 'Dosya Test Talebi',
            'description' => 'Test açıklaması detaylı',
        ]);
    }

    public function test_user_can_upload_valid_attachment_with_comment(): void
    {
        $file = UploadedFile::fake()->create('hata_ekran_goruntusu.png', 500, 'image/png');

        $response = $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body'       => 'Ekran görüntüsü ekte sunulmuştur.',
            'attachment' => $file,
        ]);

        $response->assertRedirect();

        $attachment = Attachment::where('ticket_id', $this->ticket->id)->first();
        $this->assertNotNull($attachment);
        $this->assertEquals('hata_ekran_goruntusu.png', $attachment->original_name);

        // Storage'a (private) kaydedildi mi?
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    public function test_invalid_file_type_is_rejected(): void
    {
        // Yetkisiz dosya türü (örn: .php / .exe)
        $file = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $response = $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body'       => 'Tehlikeli dosya testi',
            'attachment' => $file,
        ]);

        $response->assertSessionHasErrors(['attachment']);
    }

    public function test_oversized_file_is_rejected(): void
    {
        // 5MB'dan büyük dosya (6MB = 6144KB)
        $file = UploadedFile::fake()->create('big_file.zip', 6144, 'application/zip');

        $response = $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body'       => 'Büyük dosya testi',
            'attachment' => $file,
        ]);

        $response->assertSessionHasErrors(['attachment']);
    }

    public function test_authorized_user_can_download_attachment(): void
    {
        $file = UploadedFile::fake()->create('belge.pdf', 300, 'application/pdf');

        $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body'       => 'Doküman ekte',
            'attachment' => $file,
        ]);

        $attachment = Attachment::first();

        // Müşteri 1 indirebilmeli
        $downloadResponse = $this->actingAs($this->customer1)->get(route('attachments.download', $attachment));
        $downloadResponse->assertStatus(200);

        // Atanmış Agent indirebilmeli
        $agentDownloadResponse = $this->actingAs($this->agent)->get(route('attachments.download', $attachment));
        $agentDownloadResponse->assertStatus(200);
    }

    public function test_unauthorized_user_cannot_download_attachment(): void
    {
        $file = UploadedFile::fake()->create('gizli_belge.pdf', 300, 'application/pdf');

        $this->actingAs($this->customer1)->post(route('comments.store', $this->ticket), [
            'body'       => 'Gizli doküman ekte',
            'attachment' => $file,
        ]);

        $attachment = Attachment::first();

        // Başka bir müşteri (Customer 2) erişmeye çalıştığında 403 Forbidden almalı
        $response = $this->actingAs($this->customer2)->get(route('attachments.download', $attachment));
        $response->assertStatus(403);
    }

    public function test_customer_cannot_download_internal_comment_attachment(): void
    {
        $file = UploadedFile::fake()->create('internal_log.txt', 100, 'text/plain');

        // Agent dahili not ekleyip dosya yükledi
        $this->actingAs($this->agent)->post(route('comments.store', $this->ticket), [
            'body'        => 'Dahili sistem logu',
            'is_internal' => 1,
            'attachment'  => $file,
        ]);

        $attachment = Attachment::first();
        $this->assertNotNull($attachment);

        // Biletin sahibi müşteri 1 dahili nota ait dosyayı İNDİREMEMELİ (403 Forbidden)
        $response = $this->actingAs($this->customer1)->get(route('attachments.download', $attachment));
        $response->assertStatus(403);
    }

    public function test_agent_and_admin_can_download_internal_comment_attachment(): void
    {
        $file = UploadedFile::fake()->create('internal_report.pdf', 200, 'application/pdf');

        $this->actingAs($this->agent)->post(route('comments.store', $this->ticket), [
            'body'        => 'Dahili teknik rapor',
            'is_internal' => 1,
            'attachment'  => $file,
        ]);

        $attachment = Attachment::first();

        // Atanmış Agent indirebilmeli
        $agentResponse = $this->actingAs($this->agent)->get(route('attachments.download', $attachment));
        $agentResponse->assertStatus(200);

        // Admin indirebilmeli
        $adminResponse = $this->actingAs($this->admin)->get(route('attachments.download', $attachment));
        $adminResponse->assertStatus(200);
    }
}
