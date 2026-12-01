<?php

namespace App\Http\Controllers\Api\Maprevo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maprevo\StoreContactRequest;
use App\Mail\Maprevo\ContactReceived;
use App\Models\Maprevo\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function store(StoreContactRequest $request): JsonResponse
    {
        // Honeypot: bots fill the hidden field. Pretend success, store nothing.
        if ($request->filled('botcheck')) {
            return response()->json(['message' => 'Received.'], 201);
        }

        $contact = Contact::create([
            ...$request->safe()->except('botcheck'),
            'status' => Contact::STATUS_NEW,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);

        // Notification e-mail. A failed send must never block the visitor: the message is already saved.
        if ($to = config('maprevo.contact_notify_to')) {
            try {
                Mail::to($to)->send(new ContactReceived($contact));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->json(['message' => 'Received.'], 201);
    }
}
