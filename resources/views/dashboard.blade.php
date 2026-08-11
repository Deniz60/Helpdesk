<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Rol bazlı hoşgeldin ve özet kartı -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 flex justify-between items-center">
                    <div>
                        <h3 class="text-xl font-bold mb-1">Hoş geldiniz, {{ auth()->user()->name }}! 👋</h3>
                        <p class="text-sm text-gray-600">
                            Rolünüz: <span class="font-semibold text-indigo-600">{{ auth()->user()->role->label() }}</span>
                        </p>
                    </div>
                    @if(auth()->user()->isCustomer())
                        <a href="{{ route('tickets.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-indigo-700">
                            + Yeni Destek Talebi Aç
                        </a>
                    @endif
                </div>
            </div>

            <!-- İstatistik Kartları Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-semibold text-gray-500 uppercase">Toplam Talep</div>
                    <div class="mt-2 text-3xl font-extrabold text-gray-900">{{ $stats['total'] }}</div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-amber-100">
                    <div class="text-xs font-semibold text-amber-600 uppercase">Açık Talepler</div>
                    <div class="mt-2 text-3xl font-extrabold text-amber-700">{{ $stats['open'] }}</div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-blue-100">
                    <div class="text-xs font-semibold text-blue-600 uppercase">İşlemdeki Talepler</div>
                    <div class="mt-2 text-3xl font-extrabold text-blue-700">{{ $stats['in_progress'] }}</div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-green-100">
                    <div class="text-xs font-semibold text-green-600 uppercase">Tamamlanan Talepler</div>
                    <div class="mt-2 text-3xl font-extrabold text-green-700">{{ $stats['closed'] }}</div>
                </div>
            </div>

            <!-- Son Taleplerim / Atanmış Talepler Tablosu -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h4 class="font-bold text-md text-gray-900">
                        @if(auth()->user()->isAdmin())
                            🛡️ Son Eklenen Destek Talepleri
                        @elseif(auth()->user()->isAgent())
                            🎧 Size Atanmış Son Talepler
                        @else
                            📋 Son Destek Taleplerim
                        @endif
                    </h4>
                    <a href="{{ route('tickets.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Tümünü Listele →</a>
                </div>

                @if($recentTickets->isEmpty())
                    <div class="text-center py-6 text-gray-500 text-sm">
                        Görüntülenecek destek talebi bulunamadı.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="px-4 py-2 text-left">#ID</th>
                                    <th class="px-4 py-2 text-left">Konu</th>
                                    <th class="px-4 py-2 text-left">Kategori</th>
                                    <th class="px-4 py-2 text-left">Öncelik</th>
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
                                        <td class="px-4 py-3 text-gray-500">{{ $ticket->category?->name ?? 'Belirtilmedi' }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-{{ $ticket->priority->color() }}-100 text-{{ $ticket->priority->color() }}-800">
                                                {{ $ticket->priority->label() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-{{ $ticket->status->color() }}-100 text-{{ $ticket->status->color() }}-800">
                                                {{ $ticket->status->label() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('tickets.show', $ticket) }}" class="text-indigo-600 font-semibold hover:underline">Görüntüle</a>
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
</x-app-layout>
