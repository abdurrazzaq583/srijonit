<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResellerTicket;
use App\Models\ResellerTicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerSupportController extends Controller
{
    public function index(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $tickets = ResellerTicket::where('admin_id', $admin->id)
            ->with('reseller')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
            ->latest()
            ->paginate(20);

        return view('admin.reseller-tickets.index', compact('admin', 'tickets'));
    }

    public function show($id)
    {
        $admin = Auth::guard('admin')->user();
        $ticket = ResellerTicket::where('admin_id', $admin->id)
            ->with(['reseller', 'replies'])
            ->findOrFail($id);

        return view('admin.reseller-tickets.show', compact('admin', 'ticket'));
    }

    public function reply(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $ticket = ResellerTicket::where('admin_id', $admin->id)->findOrFail($id);

        $request->validate([
            'message' => 'required|string',
        ]);

        ResellerTicketReply::create([
            'ticket_id' => $ticket->id,
            'author_type' => 'admin',
            'author_id' => $admin->id,
            'message' => $request->message,
        ]);

        $ticket->update(['status' => 'answered']);

        return back()->with('success', 'Reply sent');
    }

    public function updateStatus(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $ticket = ResellerTicket::where('admin_id', $admin->id)->findOrFail($id);

        $request->validate([
            'status' => 'required|in:open,pending,answered,closed',
        ]);

        $ticket->update(['status' => $request->status]);

        return back()->with('success', 'Ticket status updated');
    }
}
