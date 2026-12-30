<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $ownerScope = fn ($pq) => $pq->whereIn('listed_by', ['owner', 'agent'])->orWhereNotNull('user_id');

        $query = Inquiry::with(['property.city', 'property.owner', 'assignee'])->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($propertyId = $request->integer('property_id')) {
            $query->where('property_id', $propertyId);
        }
        if ($ownerId = $request->integer('owner_id')) {
            $query->whereHas('property', fn ($pq) => $pq->where('user_id', $ownerId));
        }
        if ($leadType = $request->input('lead_type')) {
            if ($leadType === 'owner_property') {
                $query->whereHas('property', $ownerScope);
            } elseif ($leadType === 'website_builder') {
                $query->where(fn ($w) => $w->whereNull('property_id')->orWhereHas('property', fn ($pq) => $pq->whereNull('user_id')->where('listed_by', 'builder')));
            }
        }
        if ($search = trim((string) $request->input('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhereHas('property', fn ($pq) => $pq->where('title', 'like', "%{$search}%")
                    ->orWhere('locality', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('contact_phone', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))));
        }
        if ($request->boolean('clean_only')) {
            $query->where('name', 'not like', '%http%')
                ->where('name', 'not like', '%<a %')
                ->where(fn ($q) => $q->whereNull('message')
                    ->orWhere(fn ($m) => $m->where('message', 'not like', '%http%')->where('message', 'not like', '%<a %')));
        }

        $inquiries = $query->paginate(20)->withQueryString();
        $propIds = $inquiries->pluck('property_id')->filter()->unique()->values();
        $propertyLeadCounts = $propIds->isNotEmpty()
            ? Inquiry::whereIn('property_id', $propIds)->selectRaw('property_id, COUNT(*) as total')->groupBy('property_id')->pluck('total', 'property_id')
            : collect();

        $totalLeads = Inquiry::count();
        $ownerPropertyLeads = Inquiry::whereHas('property', $ownerScope)->count();
        $newOwnerPropertyLeads = Inquiry::where('status', 'new')->whereHas('property', $ownerScope)->count();

        $attributions = Schema::hasTable('analytics_lead_attribution') && $inquiries->count() > 0
            ? DB::table('analytics_lead_attribution')
                ->whereIn('inquiry_id', $inquiries->pluck('id'))
                ->get()
                ->keyBy('inquiry_id')
            : collect();
        $staffMembers = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);
        $hasAssigneeCol = Schema::hasColumn('inquiries', 'assigned_user_id');

        return view('admin.inquiries.index', compact(
            'inquiries',
            'attributions',
            'staffMembers',
            'hasAssigneeCol',
            'propertyLeadCounts',
            'totalLeads',
            'ownerPropertyLeads',
            'newOwnerPropertyLeads'
        ));
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,interested,follow_up,site_visit,site_visit_scheduled,site_visit_completed,negotiation,converted,lost,closed'],
            'assigned_user_id' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (!Schema::hasColumn('inquiries', 'assigned_user_id')) {
            unset($validated['assigned_user_id']);
        }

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
        $rows = Inquiry::with(['property.city', 'property.owner'])->latest()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Date & Time (IST)', 'Customer Name', 'Customer Phone', 'Customer Email', 'Customer Location / City', 'Category', 'Budget', 'Property', 'Property Location', 'Listing Type', 'Property Owner Name', 'Owner Phone', 'Status', 'Source', 'Message', 'Notes']);
            foreach ($rows as $r) {
                $isOwner = $r->property && ($r->property->user_id || in_array($r->property->listed_by, ['owner', 'agent'], true));
                $propLoc = $r->property ? trim(implode(', ', array_filter([$r->property->locality, $r->property->city?->name]))) : '';
                fputcsv($out, [
                    $r->id,
                    $r->created_at?->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d h:i A'),
                    $r->name,
                    $r->phone,
                    $r->email,
                    $r->city ?: $propLoc,
                    $r->category,
                    $r->budget,
                    $r->property?->title,
                    $propLoc,
                    $isOwner ? 'Owner Free Listing' : ($r->property ? 'Admin Project' : 'General'),
                    $isOwner ? ($r->property->owner?->name ?: $r->property->contact_name) : '',
                    $isOwner ? ($r->property->contact_phone ?: $r->property->owner?->phone) : '',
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
