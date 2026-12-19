<x-mail::message>
# Payment confirmed

Pesapal has confirmed payment for order **{{ $order->reference }}**.

@foreach ($order->items as $item)
- {{ $item->product_name }}@if ($item->option_label) ({{ $item->option_label }})@endif × {{ $item->quantity }} — {{ $order->currency }} {{ number_format((float) $item->line_total, 2) }}
@endforeach

Paid total: **{{ $order->currency }} {{ number_format((float) $order->total, 2) }}**

Our team will follow up about fulfilment if needed.

Thanks,<br>
Nasenyi Jewish Community
</x-mail::message>
