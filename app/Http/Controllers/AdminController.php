<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Admin Paneli Anasayfası
     */
    public function index(): View
    {
        $stats = [
            'total_tickets'  => Ticket::count(),
            'open_tickets'   => Ticket::where('status', TicketStatus::Open->value)->count(),
            'in_progress'    => Ticket::where('status', TicketStatus::InProgress->value)->count(),
            'closed_tickets' => Ticket::whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])->count(),
            'unassigned'     => Ticket::whereNull('agent_id')->count(),
            'total_users'    => User::count(),
        ];

        // Atanmayı bekleyen talepler (N+1 önlemeli)
        $unassignedTickets = Ticket::with(['category', 'customer'])
            ->whereNull('agent_id')
            ->latest()
            ->take(5)
            ->get();

        // Son eklenen talepler
        $recentTickets = Ticket::with(['category', 'customer', 'agent'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.index', compact('stats', 'unassignedTickets', 'recentTickets'));
    }
}
