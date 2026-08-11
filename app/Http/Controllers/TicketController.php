<?php

namespace App\Http\Controllers;

use App\Events\TicketStatusChanged;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    use AuthorizesRequests;

    /**
     * Ticket listesini göster (Filtreleme, Arama, Pagination & Eager Loading).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $filters = $request->only(['status', 'priority', 'category_id', 'search']);

        // N+1 önleme (with), Filtreleme Scope (filter), Rol Yetki Scope (visibleTo), Pagination
        $tickets = Ticket::with(['category', 'customer', 'agent'])
            ->visibleTo($request->user())
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::all();

        return view('tickets.index', compact('tickets', 'categories', 'filters'));
    }

    /**
     * Yeni ticket oluşturma formunu göster.
     */
    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        $categories = Category::all();

        return view('tickets.create', compact('categories'));
    }

    /**
     * Yeni ticket oluştur ve kaydet.
     */
    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $this->authorize('create', Ticket::class);

        $ticket = Ticket::create([
            'customer_id' => $request->user()->id,
            'category_id' => $request->validated('category_id'),
            'subject'     => $request->validated('subject'),
            'description' => $request->validated('description'),
            'priority'    => $request->validated('priority'),
            'status'      => 'open',
        ]);

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Destek talebiniz başarıyla oluşturuldu.');
    }

    /**
     * Ticket detaylarını göster.
     * Route Model Binding, Policy yetkilendirmesi & Eager loading.
     */
    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $user = auth()->user();

        // N+1 önleme & Yorum gizliliği (Comment::scopeVisibleTo):
        // Müşteri dahili notları (is_internal) göremez.
        $ticket->load([
            'category',
            'customer',
            'agent',
            'comments' => fn ($query) => $query->visibleTo($user)->with(['user', 'attachments'])->latest(),
            'attachments',
        ]);

        // Yalnızca 'agent' rolündeki kullanıcılar atama listesinde gösterilir
        $agents = $user->isAdmin()
            ? User::where('role', 'agent')->get()
            : collect();

        return view('tickets.show', compact('ticket', 'agents'));
    }

    /**
     * Ticket düzenleme formunu göster.
     */
    public function edit(Ticket $ticket): View
    {
        $this->authorize('update', $ticket);

        $categories = Category::all();
        $agents     = auth()->user()->isAdmin()
            ? User::where('role', 'agent')->get()
            : collect();

        return view('tickets.edit', compact('ticket', 'categories', 'agents'));
    }

    /**
     * Ticket bilgilerini ve durumunu güncelle.
     */
    public function update(UpdateTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $oldStatus = $ticket->status;

        $data = $request->validated();

        // agent_id YALNIZCA Admin tarafından değiştirilebilir. (Agent veya Customer değiştiremez)
        if (!$request->user()->isAdmin()) {
            unset($data['agent_id']);
        }

        // Müşteri durumu değiştiremez
        if (!$request->user()->isAdmin() && !$request->user()->isAgent()) {
            unset($data['status']);
        }

        $ticket->update($data);

        // Durum GERÇEKTEN değiştiyse Event tetikle (Spam & Gereksiz event engelleme)
        if ($ticket->wasChanged('status')) {
            TicketStatusChanged::dispatch($ticket, $oldStatus, $ticket->status, $request->user());
        }

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Destek talebi başarıyla güncellendi.');
    }

    /**
     * Agent atamasını güncelle.
     */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $request->validate([
            'agent_id' => [
                'nullable',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $user = User::find($value);
                        if (!$user || !$user->isAgent()) {
                            $fail('Atanan kullanıcı yalnızca bir Destek Uzmanı (Agent) olmalıdır.');
                        }
                    }
                },
            ],
        ], [
            'agent_id.exists' => 'Seçilen destek uzmanı bulunamadı.',
        ]);

        $ticket->update([
            'agent_id' => $request->agent_id,
        ]);

        return redirect()->route('tickets.show', $ticket)
            ->with('success', 'Destek uzmanı ataması güncellendi.');
    }

    /**
     * Ticket'ı sil.
     */
    public function destroy(Ticket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        $ticket->delete();

        return redirect()->route('tickets.index')
            ->with('success', 'Destek talebi silindi.');
    }
}
