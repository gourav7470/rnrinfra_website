<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $query = Inquiry::with('property')->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%"));
        }

        $inquiries = $query->paginate(20)->withQueryString();
        return view('admin.inquiries.index', compact('inquiries'));
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,site_visit,closed'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $inquiry->update($validated);
        return back()->with('success', "Updated lead status for {$inquiry->name}.");
    }

    public function destroy(Inquiry $inquiry)
    {
        $inquiry->delete();
        return back()->with('success', 'Inquiry deleted.');
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = Inquiry::with('property')->latest()->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Date & Time (IST)', 'Name', 'Phone', 'Email', 'City', 'Category', 'Budget', 'Property', 'Status', 'Source', 'Message', 'Notes']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->id,
                    $r->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d h:i A'),
                    $r->name,
                    $r->phone,
                    $r->email,
                    $r->city,
                    $r->category,
                    $r->budget,
                    $r->property?->title,
                    $r->status,
                    $r->source,
                    $r->message,
                    $r->admin_notes,
                ]);
            }
            fclose($out);
        }, 'rnr_leads_'.now()->format('Y-m-d').'.csv');
    }
}
