<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard görünümünü göster.
     * Kullanıcı rolüne göre istatistikleri ve son talepleri hesaplar.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Kullanıcının yetkisine uygun temel sorgu
        $baseQuery = Ticket::visibleTo($user);

        $stats = [
            'total'       => (clone $baseQuery)->count(),
            'open'        => (clone $baseQuery)->where('status', TicketStatus::Open->value)->count(),
            'in_progress' => (clone $baseQuery)->where('status', TicketStatus::InProgress->value)->count(),
            'closed'      => (clone $baseQuery)->whereIn('status', [TicketStatus::Resolved->value, TicketStatus::Closed->value])->count(),
        ];

        if ($user->isAdmin()) {
            $stats['unassigned'] = Ticket::whereNull('agent_id')->count();
        }

        // Son 5 talep (Eager Loading ile N+1 engellenmiştir)
        $recentTickets = (clone $baseQuery)
            ->with(['category', 'customer', 'agent'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact('user', 'stats', 'recentTickets'));
    }
}
