@php
    $approved = $event === 'request_approved';
    $rejected = $event === 'request_rejected';
    $remarks = $rejected ? $request->rejection_reason : $request->controller_remarks;
    $observer = ($forSupervisor ?? false) && ($approved || $rejected);
@endphp
LEMONGRASS BUFFET - {{ $approved ? 'REQUEST APPROVED' : ($rejected ? 'REQUEST REJECTED' : 'NEW REQUEST AWAITING APPROVAL') }}

Hello {{ $name ?: ($observer ? 'Supervisor' : ($approved || $rejected ? $request->requester?->name : 'Controller')) }},

@if($observer)
{{ $request->requester?->name }} submitted inventory request {{ $request->request_code }}. It was {{ $approved ? 'approved' : 'rejected' }} by {{ $request->reviewer?->name ?? 'the Controller' }}.{{ $approved ? ' It is now for delivery.' : '' }}
@elseif($approved)
Your inventory request {{ $request->request_code }} was approved by {{ $request->reviewer?->name ?? 'the Controller' }}. It is now for delivery.
@elseif($rejected)
Your inventory request {{ $request->request_code }} was rejected by {{ $request->reviewer?->name ?? 'the Controller' }}.
@else
{{ $request->requester?->name }} submitted inventory request {{ $request->request_code }}. It needs a decision.
@endif

Reference: {{ $request->request_code }}
Request type: Inventory restock request
Branch: {{ $branch }}
Requested by: {{ $request->requester?->name }}
Submitted: {{ $request->created_at?->timezone(config('lemongrass.timezone'))->format('M j, Y g:i A') }}
@if($approved || $rejected)
{{ $approved ? 'Approved' : 'Rejected' }}: {{ $request->reviewed_at?->timezone(config('lemongrass.timezone'))->format('M j, Y g:i A') }}
@endif
@if($observer)
Decided by: {{ $request->reviewer?->name ?? 'Controller' }}
@endif

Items:
@foreach($request->items as $line)
- {{ $line->item?->name }}: {{ rtrim(rtrim(number_format((float) ($approved ? ($line->quantity_approved ?? $line->quantity_requested) : $line->quantity_requested), 2, '.', ''), '0'), '.') }} {{ $line->item?->unit }}{{ $approved && $line->wasAdjusted() ? ' (requested '.$line->quantity_requested.')' : '' }}
@endforeach
@if(($approved || $rejected) && $remarks)

{{ $rejected ? 'Reason for rejection' : 'Controller remarks' }}: {{ $remarks }}
@endif

@if($observer && $approved)
Next step: wait for the delivery. Stock is added when Staff mark it as received.
@elseif($observer)
Next step: {{ $request->requester?->name ?? 'The requester' }} can open the request and choose "Edit and resubmit" to send a corrected request.
@elseif($approved)
Next step: wait for the delivery. Stock is added when Staff mark it as received.
@elseif($rejected)
Next step: open the request and choose "Edit and resubmit" to send a corrected request.
@else
Next step: open the request, review the items, then approve or reject it.
@endif

{{ $url }}

This is an automated notification. Please do not reply.
