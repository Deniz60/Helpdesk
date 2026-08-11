<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            🛡️ Yönetici Kontrol Paneli
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- İstatistik Kartları Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Toplam Talepler -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-semibold text-gray-500 uppercase">Toplam Talep</div>
                    <div class="mt-2 text-3xl font-extrabold text-gray-900">{{ $stats['total_tickets'] }}</div>
                    <div class="mt-1 text-xs text-gray-400">Sistemdeki tüm kayıtlar</div>
                </div>

                <!-- Açık Talepler -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-amber-100">
                    <div class="text-xs font-semibold text-amber-600 uppercase">Açık Talepler</div>
                    <div class="mt-2 text-3xl font-extrabold text-amber-700">{{ $stats['open_tickets'] }}</div>
                    <div class="mt-1 text-xs text-amber-500">Yanıt bekliyor</div>
                </div>

                <!-- Atanmayı Bekleyenler -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-red-100">
                    <div class="text-xs font-semibold text-red-600 uppercase">Atanmamış Talepler</div>
                    <div class="mt-2 text-3xl font-extrabold text-red-700">{{ $stats['unassigned'] }}</div>
                    <div class="mt-1 text-xs text-red-500">Agent ataması gerekiyor</div>
                </div>

                <!-- Çözülen / Kapalı Talepler -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-green-100">
                    <div class="text-xs font-semibold text-green-600 uppercase">Tamamlanan Talepler</div>
                    <div class="mt-2 text-3xl font-extrabold text-green-700">{{ $stats['closed_tickets'] }}</div>
                    <div class="mt-1 text-xs text-green-500">Çözüldü & Kapatıldı</div>
                </div>
            </div>

            <!-- Atanmayı Bekleyen Talepler Bölümü -->
            @if($unassignedTickets->isNotEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <div class="flex justify-between items-center mb-4 border-b pb-2">
                            <h3 class="text-md font-bold text-red-700 flex items-center">
                                ⚠️ Atanmayı Bekleyen Destek Talepleri
                            </h3>
                            <a href="{{ route('tickets.index', ['status' => 'open']) }}" class="text-xs text-indigo-600 font-semibold hover:underline">Tümünü Gör →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                                    <tr>
                                        <th class="px-4 py-2 text-left">#ID</th>
                                        <th class="px-4 py-2 text-left">Konu</th>
                                        <th class="px-4 py-2 text-left">Müşteri</th>
                                        <th class="px-4 py-2 text-left">Öncelik</th>
                                        <th class="px-4 py-2 text-right">İşlem</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach($unassignedTickets as $ticket)
                                        <tr>
                                            <td class="px-4 py-3 font-mono text-xs">#{{ $ticket->id }}</td>
                                            <td class="px-4 py-3 font-medium text-gray-900">
                                                <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline text-indigo-600">
                                                    {{ Str::limit($ticket->subject, 35) }}
                                                </a>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">{{ $ticket->customer?->name }}</td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-{{ $ticket->priority->color() }}-100 text-{{ $ticket->priority->color() }}-800">
                                                    {{ $ticket->priority->label() }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="{{ route('tickets.show', $ticket) }}" class="px-3 py-1 bg-indigo-600 text-white rounded text-xs font-semibold hover:bg-indigo-700">
                                                    Agent Ata
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Son Eklenen Talepler -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="text-md font-bold text-gray-900">📋 Son Eklenen Talepler</h3>
                        <a href="{{ route('tickets.index') }}" class="text-xs text-indigo-600 font-semibold hover:underline">Tüm Talepleri Yönet →</a>
                    </div>

                    @if($recentTickets->isEmpty())
                        <p class="text-sm text-gray-500 py-4 text-center">Henüz destek talebi bulunmuyor.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                                    <tr>
                                        <th class="px-4 py-2 text-left">#ID</th>
                                        <th class="px-4 py-2 text-left">Konu</th>
                                        <th class="px-4 py-2 text-left">Müşteri</th>
                                        <th class="px-4 py-2 text-left">Atanan Agent</th>
                                        <th class="px-4 py-2 text-left">Durum</th>
                                        <th class="px-4 py-2 text-right">İşlem</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach($recentTickets as $ticket)
                                        <tr>
                                            <td class="px-4 py-3 font-mono text-xs">#{{ $ticket->id }}</td>
                                            <td class="px-4 py-3 font-medium text-gray-900">
                                                <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline text-indigo-600">
                                                    {{ Str::limit($ticket->subject, 40) }}
                                                </a>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">{{ $ticket->customer?->name }}</td>
                                            <td class="px-4 py-3 text-gray-600">
                                                @if($ticket->agent)
                                                    <span class="text-blue-600 font-semibold">👤 {{ $ticket->agent->name }}</span>
                                                @else
                                                    <span class="text-gray-400 italic">Atanmadı</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-{{ $ticket->status->color() }}-100 text-{{ $ticket->status->color() }}-800">
                                                    {{ $ticket->status->label() }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <a href="{{ route('tickets.show', $ticket) }}" class="text-indigo-600 font-semibold hover:underline">Detay</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
