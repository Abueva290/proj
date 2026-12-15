<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Account/Edit', [
            'email' => $user->email,
            'emailHistory' => EmailLog::where(fn ($q) => $q->where('user_id', $user->id))
                ->with('request:id,request_code')
                ->latest()->latest('id')->limit(10)->get()
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'subject' => $l->subject,
                    'status' => $l->status,
                    'error' => $l->last_error,
                    'request_code' => $l->request?->request_code,
                    'at' => ($l->sent_at ?? $l->created_at)?->toIso8601String(),
                ]),
        ]);
    }

    public function update(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
        ]);

        $request->user()->update(['email' => $data['email']]);

        return back()->with('success', 'Your email address was saved. Notifications will be sent to it.');
    }
}
