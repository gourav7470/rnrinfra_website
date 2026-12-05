<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\Subscriber;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function storeInquiry(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'budget' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:1500'],
            'property_id' => ['nullable', 'exists:properties,id'],
            'source' => ['nullable', 'string', 'max:60'],
        ]);

        $inquiry = Inquiry::create([
            'property_id' => $validated['property_id'] ?? null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'city' => $validated['city'] ?? null,
            'category' => $validated['category'] ?? null,
            'budget' => $validated['budget'] ?? null,
            'message' => $validated['message'] ?? null,
            'source' => $validated['source'] ?? 'website',
            'status' => 'new',
        ]);

        $waNumber = SiteSetting::getValue('whatsapp_number', '917011830509');
        $propTitle = $inquiry->property_id ? Property::find($inquiry->property_id)?->title : null;

        $lines = [
            'Hello RNR Infra,',
            '*New Property Inquiry:*',
            '• Name: '.$inquiry->name,
            '• Phone: '.$inquiry->phone,
        ];
        if ($propTitle) {
            $lines[] = '• Project: '.$propTitle;
        }
        if ($inquiry->city) {
            $lines[] = '• City: '.$inquiry->city;
        }
        if ($inquiry->budget) {
            $lines[] = '• Budget: '.$inquiry->budget;
        }
        if ($inquiry->message) {
            $lines[] = '• Note: '.$inquiry->message;
        }
        $waUrl = 'https://wa.me/'.preg_replace('/\D+/', '', $waNumber).'?text='.rawurlencode(implode("\n", $lines));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Thank you! Your inquiry is saved and our specialist will contact you shortly.',
                'whatsapp_url' => $waUrl,
            ]);
        }

        return back()->with('inquiry_success', 'Thank you! Your consultation request has been received.')
                     ->with('inquiry_wa_url', $waUrl);
    }

    public function storeSubscribe(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        Subscriber::updateOrCreate(
            ['email' => $validated['email']],
            ['phone' => $validated['phone'] ?? null, 'source' => 'footer', 'is_active' => true]
        );

        $waNumber = preg_replace('/\D+/', '', (string) SiteSetting::getValue('whatsapp_number', '917011830509'));
        $waText = "Hello RNR Infra,\n*New VIP Alert Subscription:*\n• Email: {$validated['email']}".($validated['phone'] ? "\n• Phone: {$validated['phone']}" : '')."\nPlease send latest pre-launch brochures.";
        $waUrl = 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waText);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Subscribed! You will now receive VIP launches & RERA-vetted ROI updates.',
                'whatsapp_url' => $waUrl,
            ]);
        }

        return back()->with('sub_success', 'Thank you for subscribing to RNR Infra alerts!');
    }
}
