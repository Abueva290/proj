@php
    $approved = $event === 'request_approved';
    $rejected = $event === 'request_rejected';
    $accent = $approved ? '#15803d' : ($rejected ? '#b91c1c' : '#334155');
    $soft = $approved ? '#f0fdf4' : ($rejected ? '#fef2f2' : '#f1f5f9');
    $border = $approved ? '#bbf7d0' : ($rejected ? '#fecaca' : '#cbd5e1');
    $label = $approved ? 'Approved' : ($rejected ? 'Rejected' : 'Pending approval');
    $observer = ($forSupervisor ?? false) && ($approved || $rejected);
    $headline = $observer
        ? "Request {$request->request_code} ".($approved ? 'approved' : 'rejected')
        : ($approved ? 'Your request was approved' : ($rejected ? 'Your request was rejected' : 'New request awaiting your approval'));
    $remarks = $rejected ? $request->rejection_reason : $request->controller_remarks;
    $decidedAt = $request->reviewed_at?->timezone(config('lemongrass.timezone'))->format('M j, Y g:i A');
    $submittedAt = $request->created_at?->timezone(config('lemongrass.timezone'))->format('M j, Y g:i A');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f4;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f4;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
<tr><td align="center" style="background:#fefcf0;padding:24px 24px 16px;border-bottom:4px solid #166534;">
<img src="{{ config('mail.default') === 'brevo' ? asset('images/lemongrass-logo-email.jpg') : $message->embed($logo) }}" width="120" height="120" alt="Lemongrass Buffet" style="display:block;border:0;border-radius:60px;">
</td></tr>
<tr><td style="padding:28px 28px 8px;">
<p style="margin:0 0 6px;font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:#475569;font-weight:bold;">{{ $request->request_code }}</p>
<h1 style="margin:0 0 14px;font-size:22px;line-height:1.3;color:#0f172a;">{{ $headline }}</h1>
<p style="margin:0 0 18px;font-size:16px;line-height:1.55;color:#1e293b;">
Hello {{ $name ?: ($observer ? 'Supervisor' : ($approved || $rejected ? $request->requester?->name : 'Controller')) }},
@if($observer)
<strong>{{ $request->requester?->name }}</strong> submitted inventory request <strong>{{ $request->request_code }}</strong>. It was {{ $approved ? 'approved' : 'rejected' }} by <strong>{{ $request->reviewer?->name ?? 'the Controller' }}</strong>.{{ $approved ? ' The requested quantities have been added to stock.' : '' }}
@elseif($approved)
your inventory request <strong>{{ $request->request_code }}</strong> was approved by {{ $request->reviewer?->name ?? 'the Controller' }}. The requested quantities have been added to stock.
@elseif($rejected)
your inventory request <strong>{{ $request->request_code }}</strong> was reviewed by {{ $request->reviewer?->name ?? 'the Controller' }} and could not be approved.
@else
<strong>{{ $request->requester?->name }}</strong> submitted a new inventory request that needs a decision.
@endif
</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $soft }};border:1px solid {{ $border }};border-radius:10px;margin-bottom:20px;">
<tr><td style="padding:14px 16px;">
<span style="display:inline-block;background:{{ $accent }};color:#ffffff;font-size:13px;font-weight:bold;padding:4px 12px;border-radius:999px;">{{ $label }}</span>
</td></tr>
</table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;margin-bottom:18px;">
<tr><td style="padding:6px 0;color:#475569;width:38%;">Request type</td><td style="padding:6px 0;font-weight:bold;">Inventory restock request</td></tr>
<tr><td style="padding:6px 0;color:#475569;">Branch</td><td style="padding:6px 0;font-weight:bold;">{{ $branch }}</td></tr>
<tr><td style="padding:6px 0;color:#475569;">Requested by</td><td style="padding:6px 0;font-weight:bold;">{{ $request->requester?->name }} ({{ $request->requester?->role_label }})</td></tr>
<tr><td style="padding:6px 0;color:#475569;">Submitted</td><td style="padding:6px 0;font-weight:bold;">{{ $submittedAt }}</td></tr>
@if($approved || $rejected)
<tr><td style="padding:6px 0;color:#475569;">{{ $approved ? 'Approved' : 'Rejected' }}</td><td style="padding:6px 0;font-weight:bold;">{{ $decidedAt }}</td></tr>
@endif
@if($observer)
<tr><td style="padding:6px 0;color:#475569;">Decided by</td><td style="padding:6px 0;font-weight:bold;">{{ $request->reviewer?->name ?? 'Controller' }}</td></tr>
@endif
</table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:18px;border-collapse:separate;">
<tr style="background:#f8fafc;"><th align="left" style="padding:10px 12px;font-size:13px;color:#475569;">Item</th><th align="right" style="padding:10px 12px;font-size:13px;color:#475569;">Quantity</th></tr>
@foreach($request->items as $line)
<tr><td style="padding:10px 12px;border-top:1px solid #e2e8f0;">{{ $line->item?->name }}</td><td align="right" style="padding:10px 12px;border-top:1px solid #e2e8f0;font-weight:bold;">{{ rtrim(rtrim(number_format((float) ($approved ? ($line->quantity_approved ?? $line->quantity_requested) : $line->quantity_requested), 2, '.', ''), '0'), '.') }} {{ $line->item?->unit }}{{ $approved && $line->wasAdjusted() ? ' (requested '.$line->quantity_requested.')' : '' }}</td></tr>
@endforeach
</table>
@if($request->notes && ! $approved && ! $rejected)
<p style="margin:0 0 18px;font-size:15px;line-height:1.5;color:#1e293b;"><strong>Notes:</strong> {{ $request->notes }}</p>
@endif
@if(($approved || $rejected) && $remarks)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px;">
<tr><td style="border-left:4px solid {{ $accent }};background:{{ $soft }};padding:12px 14px;font-size:15px;line-height:1.5;color:#1e293b;">
<strong>{{ $rejected ? 'Reason for rejection' : 'Controller remarks' }}</strong><br>{{ $remarks }}
</td></tr>
</table>
@endif
<p style="margin:0 0 22px;font-size:15px;line-height:1.55;color:#1e293b;">
@if($observer && $approved)
<strong>Next step:</strong> no action is needed. The stock is already updated.
@elseif($observer)
<strong>Next step:</strong> {{ $request->requester?->name ?? 'The requester' }} can open the request and use <em>Edit and resubmit</em> to send a corrected request.
@elseif($approved)
<strong>Next step:</strong> the stock is already updated. No further action is needed unless you want to place another request.
@elseif($rejected)
<strong>Next step:</strong> open the request, review the reason, then choose <em>Edit and resubmit</em> to send a corrected request for approval.
@else
<strong>Next step:</strong> open the request to review the items, then approve or reject it.
@endif
</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 26px;">
<tr><td align="center" style="background:#166534;border-radius:8px;">
<a href="{{ $url }}" style="display:inline-block;padding:14px 28px;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">{{ $approved || $rejected ? 'View request details' : 'Review request' }}</a>
</td></tr>
</table>
</td></tr>
<tr><td style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 28px;font-size:13px;line-height:1.5;color:#64748b;text-align:center;">
This is an automated notification from the Lemongrass Buffet Inventory Management System. Please do not reply to this email.<br>
If the button does not work, copy this link: <span style="color:#334155;">{{ $url }}</span>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
