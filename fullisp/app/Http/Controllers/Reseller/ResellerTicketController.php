<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\ResellerTicket;
use App\Models\ResellerTicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerTicketController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $tickets = ResellerTicket::where('reseller_id', $reseller->id)
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return view('reseller.tickets.index', compact('reseller', 'tickets'));
    }

    public function create()
    {
        $reseller = Auth::guard('reseller')->user();

        return view('reseller.tickets.create', compact('reseller'));
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $request->validate([
            'subject' => 'required|string|max:255',
            'priority' => 'required|in:low,normal,high,urgent',
            'message' => 'required|string',
        ]);

        $ticket = ResellerTicket::create([
            'admin_id' => $reseller->admin_id,
            'reseller_id' => $reseller->id,
            'subject' => $request->subject,
            'priority' => $request->priority,
            'status' => 'open',
            'message' => $request->message,
        ]);

        return redirect()->route('reseller.tickets.show', $ticket->id)
            ->with('success', 'Ticket submitted successfully');
    }

    public function show($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $ticket = ResellerTicket::where('reseller_id', $reseller->id)
            ->with('replies')
            ->findOrFail($id);

        return view('reseller.tickets.show', compact('reseller', 'ticket'));
    }

    public function reply(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $ticket = ResellerTicket::where('reseller_id', $reseller->id)->findOrFail($id);

        $request->validate([
            'message' => 'required|string',
        ]);

        ResellerTicketReply::create([
            'ticket_id' => $ticket->id,
            'author_type' => 'reseller',
            'author_id' => $reseller->id,
            'message' => $request->message,
        ]);

        $ticket->update(['status' => 'open']);

        return back()->with('success', 'Reply sent');
    }
}
