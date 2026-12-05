<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index()
    {
        $subscribers = Subscriber::latest()->paginate(25);
        return view('admin.subscribers.index', compact('subscribers'));
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();
        return back()->with('success', 'Subscriber removed.');
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = Subscriber::latest()->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Email', 'Phone', 'Source', 'Subscribed At']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->id, $r->email, $r->phone, $r->source, $r->created_at?->format('Y-m-d H:i')]);
            }
            fclose($out);
        }, 'rnr_subscribers_'.date('Y-m-d').'.csv');
    }
}
