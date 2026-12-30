<?php

namespace App\Http\Controllers;

use App\Contracts\LeadCrmIntegration;
use App\Jobs\SyncInquiryToCrm;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\Subscriber;
use App\Support\Analytics;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    public function storeInquiry(Request $request)
    {
        if (SpamGuard::hasHoneypotTriggered($request)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Automated submission blocked.'], 422);
            }

            return back()->withErrors(['name' => 'Automated submission could not be accepted.'])->withInput();
        }

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                function ($attribute, $value, $fail) {
                    if (SpamGuard::containsHtmlOrUrl($value)) {
                        $fail('Please enter your real name without HTML tags or website links.');
                    }
                },
            ],
            'phone' => [
                'required', 'string', 'max:40',
                function ($attribute, $value, $fail) {
                    if (!SpamGuard::hasValidPhoneDigits((string) $value)) {
                        $fail('Please enter a valid 8 to 15 digit phone / WhatsApp number.');
                    }
                },
            ],
            'email' => [
                'nullable', 'email', 'max:150',
                function ($attribute, $value, $fail) {
                    if (SpamGuard::containsHtmlOrUrl((string) $value)) {
                        $fail('Please enter a valid email address.');
                    }
                },
            ],
            'city' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'budget' => ['nullable', 'string', 'max:100'],
            'message' => [
                'nullable', 'string', 'max:1500',
                function ($attribute, $value, $fail) {
                    if (SpamGuard::containsHtmlOrUrl((string) $value)) {
                        $fail('Links, HTML tags, and promotional URLs are not allowed in Message / Specific Project.');
                    }
                },
            ],
            'property_id' => ['nullable', 'exists:properties,id'],
            'source' => ['nullable', 'string', 'max:60'],
            'submission_id' => ['nullable', 'uuid'],
            'sector' => ['nullable', 'string', 'max:100'],
        ]);

        $targetProperty = ! empty($validated['property_id'])
            ? Property::with(['city', 'owner'])->find($validated['property_id'])
            : null;
        $fallbackLocation = $targetProperty
            ? trim(implode(', ', array_filter([$targetProperty->locality, $targetProperty->city?->name])))
            : null;

        $attributes = [
            'property_id' => $validated['property_id'] ?? null,
            'name' => SpamGuard::sanitizePlainText($validated['name']) ?? $validated['name'],
            'phone' => SpamGuard::sanitizePlainText($validated['phone']) ?? $validated['phone'],
            'email' => SpamGuard::sanitizePlainText($validated['email'] ?? null),
            'city' => SpamGuard::sanitizePlainText($validated['city'] ?? null) ?: ($targetProperty?->city?->name ?: $fallbackLocation),
            'category' => SpamGuard::sanitizePlainText($validated['category'] ?? null) ?: $targetProperty?->category,
            'budget' => SpamGuard::sanitizePlainText($validated['budget'] ?? null),
            'message' => SpamGuard::sanitizeMultilineText($validated['message'] ?? null),
            'source' => SpamGuard::sanitizePlainText($validated['source'] ?? 'website') ?? 'website',
            'status' => 'new',
        ];
        $upgraded = Schema::hasColumn('inquiries', 'submission_key');
        if ($upgraded) {
            $attributes['sector'] = $validated['sector'] ?? null;
            $fingerprint = hash('sha256', json_encode($attributes));
            $inquiry = Cache::lock('inquiry:'.$fingerprint, 10)->block(5, function () use ($attributes, $validated, $fingerprint) {
                $existing = Inquiry::where('phone', $attributes['phone'])->where('property_id', $attributes['property_id'])
                    ->where('city', $attributes['city'])->where('budget', $attributes['budget'])->where('category', $attributes['category'])
                    ->where('created_at', '>=', now()->subMinutes(10))->where('message', $attributes['message'])->where('email', $attributes['email'])->first();
                if ($existing) {
                    return $existing;
                }
                $key = hash('sha256', ($validated['submission_id'] ?? $fingerprint).':'.intdiv(time(), 600));

                return Inquiry::firstOrCreate(['submission_key' => $key], $attributes);
            });
            try {
                if ($inquiry->wasRecentlyCreated) {
                    Analytics::lead($request, $inquiry->id);
                }
            } catch (\Throwable $error) {
                // Analytics must never interrupt a saved enquiry, or log contact payloads.
                Log::warning('Enquiry attribution unavailable', ['type' => get_class($error)]);
            }
        } else {
            $inquiry = Inquiry::create($attributes);
        }

        $waNumber = SiteSetting::getValue('whatsapp_number', '917011830509');
        if ($inquiry->wasRecentlyCreated && app()->bound(LeadCrmIntegration::class)) {
            try {
                SyncInquiryToCrm::dispatch($inquiry->id, 'inquiry-'.$inquiry->id)->afterCommit();
            } catch (\Throwable $e) {
                Log::warning('CRM dispatch unavailable', ['inquiry_id' => $inquiry->id]);
            }
        }
        $property = $targetProperty;
        $propTitle = $property?->title;

        if ($inquiry->wasRecentlyCreated && $property && ($property->owner || $property->user_id || in_array($property->listed_by, ['owner', 'agent'], true))) {
            $ownerEmail = $property->owner?->email;
            $ownerName = $property->owner?->name ?: ($property->contact_name ?: 'Property Owner');
            $ownerPhone = $property->contact_phone ?: $property->owner?->phone;
            $propLocation = trim(implode(', ', array_filter([$property->locality, $property->city?->name])));
            $receivedIst = ($inquiry->created_at ?? now())->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST';

            if ($ownerEmail && filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
                $emailBody = implode("\n", array_filter([
                    "Hello {$ownerName},",
                    '',
                    "Aapki property \"{$propTitle}\" par nayi customer enquiry aayi hai:",
                    "• Customer Name: {$inquiry->name}",
                    "• Phone / WhatsApp: {$inquiry->phone}",
                    $inquiry->email ? "• Email: {$inquiry->email}" : null,
                    ($inquiry->city || $propLocation) ? '• Location: '.($inquiry->city ?: $propLocation) : null,
                    $inquiry->message ? "• Message: {$inquiry->message}" : null,
                    "• Received At: {$receivedIst}",
                    '',
                    'Apne My Properties Dashboard me sabhi enquiries dekhne aur 1-click Call/WhatsApp karne ke liye open karein:',
                    url('/my-properties#enquiriesInbox'),
                ]));
                try {
                    Mail::raw($emailBody, function ($mail) use ($ownerEmail, $propTitle) {
                        $mail->to($ownerEmail)->subject("New Property Enquiry: {$propTitle} — RNR Infra");
                    });
                } catch (\Throwable $e) {
                    Log::warning('Owner inquiry alert skipped', ['property_id' => $property->id]);
                }
            }

            $adminEmail = trim((string) SiteSetting::getValue('email', ''));
            if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) && strcasecmp($adminEmail, (string) $ownerEmail) !== 0) {
                $adminBody = implode("\n", array_filter([
                    'New Owner Property Enquiry Received on RNR Infra:',
                    "• Property: {$propTitle}".($propLocation ? " ({$propLocation})" : ''),
                    "• Property Owner: {$ownerName}".($ownerPhone ? " ({$ownerPhone})" : ''),
                    "• Customer Name: {$inquiry->name}",
                    "• Customer Number: {$inquiry->phone}",
                    ($inquiry->city || $propLocation) ? '• Customer / Property Location: '.($inquiry->city ?: $propLocation) : null,
                    $inquiry->message ? "• Message: {$inquiry->message}" : null,
                    "• Received At: {$receivedIst}",
                    '',
                    'View in Admin Panel: '.url('/admin/inquiries?lead_type=owner_property'),
                ]));
                try {
                    Mail::raw($adminBody, function ($mail) use ($adminEmail, $propTitle) {
                        $mail->to($adminEmail)->subject("Admin Copy — Owner Property Enquiry: {$propTitle}");
                    });
                } catch (\Throwable $e) {
                    Log::warning('Admin owner-property alert skipped', ['property_id' => $property->id]);
                }
            }
        }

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
                'analytics_event_id' => $inquiry->wasRecentlyCreated && Analytics::allowed($request) ? (string) Str::uuid() : null,
                'message' => 'Thank you! Your inquiry is saved and our specialist will contact you shortly.',
                'whatsapp_url' => $waUrl,
            ]);
        }

        return back()->with('inquiry_success', 'Thank you! Your consultation request has been received.')
            ->with('inquiry_wa_url', $waUrl);
    }

    public function storeSubscribe(Request $request)
    {
        if (SpamGuard::hasHoneypotTriggered($request)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Automated submission blocked.'], 422);
            }

            return back()->withErrors(['email' => 'Automated submission could not be accepted.']);
        }

        $validated = $request->validate([
            'email' => [
                'required', 'email', 'max:150',
                function ($attribute, $value, $fail) {
                    if (SpamGuard::containsHtmlOrUrl($value)) {
                        $fail('Please enter a valid email address.');
                    }
                },
            ],
            'phone' => [
                'nullable', 'string', 'max:40',
                function ($attribute, $value, $fail) {
                    if (trim((string) $value) !== '' && !SpamGuard::hasValidPhoneDigits((string) $value)) {
                        $fail('Please enter a valid phone / WhatsApp number.');
                    }
                },
            ],
        ]);

        Subscriber::updateOrCreate(
            ['email' => SpamGuard::sanitizePlainText($validated['email']) ?? $validated['email']],
            ['phone' => SpamGuard::sanitizePlainText($validated['phone'] ?? null), 'source' => 'footer', 'is_active' => true]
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
