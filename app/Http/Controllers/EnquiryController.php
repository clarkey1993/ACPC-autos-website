<?php

namespace App\Http\Controllers;

use App\Mail\EnquiryReceivedMail;
use App\Models\Car;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EnquiryController extends Controller
{
    public function store(Request $request, Car $car)
    {
        $token = $request->input('cf-turnstile-response');
        $request->offsetUnset('cf-turnstile-response');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        if (! app(Turnstile::class)->accepts($token, 'vehicle_enquiry')) {
            return back()->withInput($validated)->withErrors([
                'turnstile' => __('public.forms.turnstile_retry'),
            ]);
        }

        $enquiry = $car->enquiries()->create($validated);

        $enquiry->load('car');

        // Use config instead of env directly (production-safe)
        $recipient = config('mail.enquiry_to');

        Mail::to($recipient)->send(new EnquiryReceivedMail($enquiry));

        return redirect()
            ->back()
            ->with('success', __('public.alerts.enquiry_success'));
    }
}