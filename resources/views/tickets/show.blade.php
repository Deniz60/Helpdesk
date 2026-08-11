<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Destek Talebi #{{ $ticket->id }}
            </h2>
            <div class="space-x-2">
                @can('update', $ticket)
                    <a href="{{ route('tickets.edit', $ticket) }}" class="px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        Düzenle / Durum Değiştir
                    </a>
                @endcan
                <a href="{{ route('tickets.index') }}" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md font-semibold text-xs uppercase tracking-widest hover:bg-gray-300">
                    Geri Dön
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 bg-red-100 border border-red-400 text-red-700 rounded-md">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Sol Taraf: Ticket İçeriği ve Yorumlar -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 text-gray-900">
                            <h3 class="text-2xl font-bold text-gray-900 mb-2">{{ $ticket->subject }}</h3>
                            <div class="text-sm text-gray-500 mb-6 pb-4 border-b">
                                Oluşturan: <span class="font-semibold text-gray-700">{{ $ticket->customer?->name }}</span> | 
                                Tarih: {{ $ticket->created_at->format('d.m.Y H:i') }}
                            </div>

                            <div class="prose max-w-none text-gray-800 whitespace-pre-line mb-6">
                                {{ $ticket->description }}
                            </div>
                        </div>
                    </div>

                    <!-- Yorumlar Bölümü -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h4 class="font-semibold text-lg text-gray-900 mb-4 border-b pb-2">Yanıtlar ve Yorumlar</h4>

                        <!-- Yorum Listesi -->
                        @if($ticket->comments->isEmpty())
                            <p class="text-sm text-gray-500 italic mb-6">Henüz bir yanıt eklenmemiş.</p>
                        @else
                            <div class="space-y-4 mb-8">
                                @foreach($ticket->comments as $comment)
                                    <div class="p-4 rounded-lg border {{ $comment->is_internal ? 'bg-amber-50 border-amber-300' : 'bg-gray-50 border-gray-200' }}">
                                        <div class="flex justify-between items-center mb-2">
                                            <div class="flex items-center space-x-2">
                                                <span class="font-semibold text-sm text-gray-900">{{ $comment->user->name }}</span>
                                                <span class="text-xs px-2 py-0.5 rounded-full {{ $comment->user->isAdmin() ? 'bg-purple-100 text-purple-800' : ($comment->user->isAgent() ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') }}">
                                                    {{ $comment->user->role->label() }}
                                                </span>
                                                @if($comment->is_internal)
                                                    <span class="text-xs bg-amber-200 text-amber-900 font-medium px-2 py-0.5 rounded-full">
                                                        🔒 Dahili Not (Müşteri Göremez)
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-center space-x-2 text-xs text-gray-400">
                                                <span>{{ $comment->created_at->format('d.m.Y H:i') }}</span>
                                                @can('delete', $comment)
                                                    <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="inline" onsubmit="return confirm('Yorumu silmek istediğinize emin misiniz?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-500 hover:text-red-700 ml-2">Sil</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </div>

                                        <p class="text-sm text-gray-800 whitespace-pre-line mb-2">{{ $comment->body }}</p>

                                        <!-- Yorum Ekli Dosyaları -->
                                        @if($comment->attachments->isNotEmpty())
                                            <div class="mt-3 pt-2 border-t border-gray-200 flex flex-wrap gap-2">
                                                <span class="text-xs font-semibold text-gray-500 w-full mb-1">Ekli Dosyalar:</span>
                                                @foreach($comment->attachments as $attachment)
                                                    <a href="{{ route('attachments.download', $attachment) }}" class="inline-flex items-center px-3 py-1 bg-white border border-gray-300 rounded text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition">
                                                        📎 {{ $attachment->original_name }} ({{ $attachment->humanSize() }})
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <!-- Yorum Ekleme Formu -->
                        <div class="border-t pt-4">
                            <h5 class="font-semibold text-md text-gray-900 mb-3">Yanıt Gönder</h5>

                            <form method="POST" action="{{ route('comments.store', $ticket) }}" enctype="multipart/form-data">
                                @csrf

                                <!-- Yorum Metni -->
                                <div class="mb-3">
                                    <textarea name="body" rows="3" class="block w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Yanıtınızı veya notunuzu yazınız..." required></textarea>
                                </div>

                                <!-- Dosya Yükleme (Opsiyonel) -->
                                <div class="mb-4">
                                    <x-input-label for="attachment" value="Dosya Ekle (Opsiyonel - Max: 5MB)" />
                                    <input type="file" id="attachment" name="attachment" class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 mt-1" />
                                    <p class="text-xs text-gray-400 mt-1">İzin verilen formatlar: JPG, PNG, PDF, DOC, DOCX, ZIP, TXT</p>
                                </div>

                                <!-- Dahili Not Kutucuğu (Yalnızca Agent/Admin için) -->
                                @if(auth()->user()->isAdmin() || auth()->user()->isAgent())
                                    <div class="mb-4 flex items-center">
                                        <input type="checkbox" id="is_internal" name="is_internal" value="1" class="rounded border-gray-300 text-amber-600 shadow-sm focus:ring-amber-500">
                                        <label for="is_internal" class="ml-2 text-xs font-semibold text-amber-800">
                                            🔒 Dahili Not Olarak Ekle (Yalnızca destek ekibi görür, müşteri göremez)
                                        </label>
                                    </div>
                                @endif

                                <div class="flex justify-end">
                                    <x-primary-button>
                                        Yanıtı Gönder
                                    </x-primary-button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Sağ Taraf: Detay Kartı ve Admin Atama Paneli -->
                <div class="space-y-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h4 class="font-semibold text-lg text-gray-900 mb-4 border-b pb-2">Talep Bilgileri</h4>

                        <dl class="space-y-4">
                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Durum</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $ticket->status->color() }}-100 text-{{ $ticket->status->color() }}-800">
                                        {{ $ticket->status->label() }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Öncelik</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $ticket->priority->color() }}-100 text-{{ $ticket->priority->color() }}-800">
                                        {{ $ticket->priority->label() }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Kategori</dt>
                                <dd class="mt-1 text-sm font-semibold text-gray-800">
                                    {{ $ticket->category?->name ?? 'Belirtilmedi' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-medium text-gray-500 uppercase">Atanan Destek Uzmanı</dt>
                                <dd class="mt-1 text-sm font-semibold text-gray-800">
                                    @if($ticket->agent)
                                        <span class="text-blue-600">👤 {{ $ticket->agent->name }}</span>
                                    @else
                                        <span class="text-gray-400 italic">Henüz atanmadı</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Hızlı Agent Atama (Yalnızca Admin) -->
                    @can('assign', $ticket)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <h4 class="font-semibold text-md text-gray-900 mb-3">⚡ Destek Uzmanı Atama</h4>
                            <form method="POST" action="{{ route('tickets.assign', $ticket) }}">
                                @csrf
                                <div class="mb-3">
                                    <select name="agent_id" class="block w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">-- Atama Yapma (Boş Bırak) --</option>
                                        @foreach($agents as $agent)
                                            <option value="{{ $agent->id }}" {{ $ticket->agent_id == $agent->id ? 'selected' : '' }}>
                                                {{ $agent->name }} ({{ $agent->role->label() }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="w-full px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-700">
                                    Atamayı Kaydet
                                </button>
                            </form>
                        </div>
                    @endcan

                    <!-- Silme Yetkisi (Admin) -->
                    @can('delete', $ticket)
                        <div class="bg-red-50 border border-red-200 overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <h4 class="font-semibold text-md text-red-900 mb-2">Talebi Sil</h4>
                            <p class="text-xs text-red-600 mb-3">Bu işlem geri alınamaz.</p>
                            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" onsubmit="return confirm('Bu talebi silmek istediğinizden emin misiniz?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full px-4 py-2 bg-red-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-red-700">
                                    Destek Talebini Sil
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
