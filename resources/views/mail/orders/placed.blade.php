<x-mail::message>
# Order received

We’ve received order **{{ $order->reference }}**. Payment is pending until Pesapal confirms it.

@foreach ($order->items as $item)
- {{ $item->product_name }}@if ($item->option_label) ({{ $item->option_label }})@endif × {{ $item->quantity }} — {{ $order->currency }} {{ number_format((float) $item->line_total, 2) }}
@endforeach

Subtotal: {{ $order->currency }} {{ number_format((float) $order->subtotal, 2) }}  
Delivery: {{ $order->currency }} {{ number_format((float) $order->delivery_fee, 2) }}  
Total: **{{ $order->currency }} {{ number_format((float) $order->total, 2) }}**

Delivery area: {{ $order->delivery_zone }}, {{ $order->city }}

Thanks,<br>
Nasenyi Jewish Community
</x-mail::message>
