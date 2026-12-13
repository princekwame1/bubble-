<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsMessage;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index(Request $request)
    {
        $messages = SmsMessage::query()
            ->with('order')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('to', 'like', "%$s%")->orWhere('body', 'like', "%$s%")->orWhere('label', 'like', "%$s%")))
            ->latest()->paginate(25)->withQueryString();

        $counts = SmsMessage::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.sms', compact('messages', 'counts'));
    }

    public function resend(SmsMessage $sms)
    {
        if (! $sms->canResend()) {
            return back()->withErrors(['sms' => 'That text is still being sent. Give it a minute, then try again.']);
        }

        return $sms->deliver()
            ? back()->with('status', "SMS \"{$sms->label}\" re-sent to {$sms->to}.")
            : back()->withErrors(['sms' => "Couldn't send \"{$sms->label}\": {$sms->error}"]);
    }
}
