<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Destek Talebini Düzenle #{{ $ticket->id }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                        @csrf
                        @method('PUT')

                        <!-- Konu -->
                        <div class="mb-4">
                            <x-input-label for="subject" value="Talep Konusu *" />
                            <x-text-input id="subject" class="block mt-1 w-full" type="text" name="subject" :value="old('subject', $ticket->subject)" required autofocus />
                            <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <!-- Kategori -->
                            <div>
                                <x-input-label for="category_id" value="Kategori *" />
                                <select id="category_id" name="category_id" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id', $ticket->category_id) == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                            </div>

                            <!-- Öncelik -->
                            <div>
                                <x-input-label for="priority" value="Öncelik *" />
                                <select id="priority" name="priority" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                                    @foreach(App\Enums\TicketPriority::cases() as $priority)
                                        <option value="{{ $priority->value }}" {{ old('priority', $ticket->priority->value) === $priority->value ? 'selected' : '' }}>
                                            {{ $priority->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('priority')" class="mt-2" />
                            </div>
                        </div>

                        <!-- Admin ve Agent Özel Alanları: Durum & Agent Atama -->
                        @if(auth()->user()->isAdmin() || auth()->user()->isAgent())
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 p-4 bg-indigo-50 rounded-md border border-indigo-100">
                                <!-- Durum -->
                                <div>
                                    <x-input-label for="status" value="Talep Durumu *" />
                                    <select id="status" name="status" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                        @foreach(App\Enums\TicketStatus::cases() as $status)
                                            <option value="{{ $status->value }}" {{ old('status', $ticket->status->value) === $status->value ? 'selected' : '' }}>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                                </div>

                                <!-- Agent Atama (Yalnızca Admin veya yetkili) -->
                                @if(auth()->user()->isAdmin())
                                    <div>
                                        <x-input-label for="agent_id" value="Atanmış Destek Uzmanı" />
                                        <select id="agent_id" name="agent_id" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                            <option value="">-- Atama Yapılmadı --</option>
                                            @foreach($agents as $agent)
                                                <option value="{{ $agent->id }}" {{ old('agent_id', $ticket->agent_id) == $agent->id ? 'selected' : '' }}>
                                                    {{ $agent->name }} ({{ $agent->role->label() }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-input-error :messages="$errors->get('agent_id')" class="mt-2" />
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- Açıklama -->
                        <div class="mb-6">
                            <x-input-label for="description" value="Detaylı Açıklama *" />
                            <textarea id="description" name="description" rows="5" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>{{ old('description', $ticket->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <!-- Butonlar -->
                        <div class="flex items-center justify-end space-x-3">
                            <a href="{{ route('tickets.show', $ticket) }}" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md font-semibold text-xs uppercase tracking-widest hover:bg-gray-300">
                                İptal
                            </a>
                            <x-primary-button>
                                Değişiklikleri Kaydet
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
