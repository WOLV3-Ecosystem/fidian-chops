NEW PAID ORDER {{ $order->reference }}
Branch: {{ $order->branch->name }}
{{ $order->fulfilment->value === 'delivery' ? 'DELIVERY to: '.$order->address : 'PICKUP' }}

@foreach ($order->items as $i)
{{ $i->qty }} x {{ $i->name }}{{ $i->size_label ? ' ('.$i->size_label.')' : '' }}  - N{{ number_format($i->line_total_ngn) }}
@endforeach

Total paid: N{{ number_format($order->total_ngn) }}
Customer: {{ $order->customer_name }}, {{ $order->customer_phone }}
@if ($order->note)
Note: {{ $order->note }}
@endif

Open the order board to accept it.
