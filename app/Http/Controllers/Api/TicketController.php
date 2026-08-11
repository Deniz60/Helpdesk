<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketController extends Controller
{
    use AuthorizesRequests;

    /**
     * Ticket listesini döndür.
     * Web yetkilendirmesi (visibleTo & filter) ve Eager Loading (with) %100 yeniden kullanılır.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Ticket::class);

        $filters = $request->only(['status', 'priority', 'category_id', 'search']);

        $tickets = Ticket::with(['category', 'customer', 'agent'])
            ->visibleTo($request->user())
            ->filter($filters)
            ->latest()
            ->paginate(10);

        return TicketResource::collection($tickets);
    }

    /**
     * Yeni Ticket oluştur.
     * Web Form Request (StoreTicketRequest) %100 yeniden kullanılır.
     */
    public function store(StoreTicketRequest $request): JsonResponse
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

        $ticket->load(['category', 'customer', 'agent']);

        return (new TicketResource($ticket))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Tekil Ticket detayını döndür.
     * TicketPolicy::view yetkisi ve Eager Loading yeniden kullanılır.
     */
    public function show(Ticket $ticket): TicketResource
    {
        $this->authorize('view', $ticket);

        $ticket->load(['category', 'customer', 'agent']);

        return new TicketResource($ticket);
    }
}
