<x-mail::message>
# Order confirmed — {{ $order->order_number }}

Hi {{ $order->customer_first_name }},

Thanks for shopping at **Heyraki**. Your Cash on Delivery order is confirmed.

**Total:** {{ $order->formattedTotal() }}  
**Payment:** Cash on Delivery  
**Deliver to:** {{ $order->customer_address }}, {{ $order->customer_city }}  
**Phone:** {{ $order->customer_phone }}

## Items
@foreach ($order->items as $item)
- {{ $item->product_name }} ({{ $item->size }}) × {{ $item->quantity }} — Rs. {{ number_format($item->line_total, 2) }}
@endforeach

We'll contact you if we need anything before delivery.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
