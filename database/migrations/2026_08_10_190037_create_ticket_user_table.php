<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Bu migration artık kullanılmıyor.
 *
 * N-N ilişki (ticket_user pivot) tasarım kararıyla 1-N'e dönüştürüldü:
 * Her ticket en fazla bir agent'a atanır → tickets.agent_id (nullable FK).
 *
 * Dosya, migration sırasının korunması için boş bırakıldı.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Artık ticket_user pivot tablosu oluşturulmaz.
    }

    public function down(): void
    {
        // Geri alınacak bir şey yok.
    }
};
