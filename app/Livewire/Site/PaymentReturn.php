<?php

namespace App\Livewire\Site;

use App\Enums\PaymentStatus;
use App\Exceptions\PaystackException;
use App\Services\PaymentProcessor;
use App\Support\Cart;
use App\Support\SiteContent;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Shown when Paystack sends the customer back to the site with ?reference=... : confirms the payment, shows the receipt. */
class PaymentReturn extends Component
{
    #[Locked] public string $state = 'none';   // none | success | pending | failed
    #[Locked] public ?string $reference = null;
    #[Locked] public ?array $receipt = null;

    public function mount(PaymentProcessor $payments): void
    {
        $ref = (string) request()->query('reference', request()->query('trxref', ''));
        if (! preg_match('/^[A-Za-z0-9_-]{6,60}$/', $ref)) {
            return;
        }
        $this->reference = $ref;

        try {
            $order = $payments->confirm($ref);
        } catch (PaystackException) {
            $this->state = 'pending';

            return;
        }

        if (! $order || $order->payment?->status !== PaymentStatus::Success) {
            $this->state = $order?->payment?->status === PaymentStatus::Pending ? 'pending' : 'failed';

            return;
        }

        $order->load(['items', 'branch']);
        (new Cart($order->branch))->clear();
        $first = explode(' ', trim($order->customer_name))[0];
        $text = "PAID ONLINE, ref {$order->reference}\nFidian Chops, {$order->branch->short_name} branch\n"
            .$order->items->map(fn ($i) => "{$i->qty} x {$i->name}".($i->size_label ? " ({$i->size_label})" : ''))->implode("\n")
            ."\nTotal paid: ".SiteContent::naira($order->total_ngn)."\nName: {$order->customer_name}\nPhone: {$order->customer_phone}\n"
            .ucfirst($order->fulfilment->value).($order->address ? ": {$order->address}" : '').($order->note ? "\nNote: {$order->note}" : '');

        $this->state = 'success';
        $this->receipt = [
            'first' => $first, 'reference' => $order->reference, 'branch' => $order->branch->name, 'branchShort' => $order->branch->short_name,
            'lines' => $order->items->map(fn ($i) => ['label' => "{$i->qty} × {$i->name}".($i->size_label ? " ({$i->size_label})" : ''), 'total' => $i->line_total_ngn])->all(),
            'delivery' => $order->delivery_fee_ngn, 'total' => $order->total_ngn, 'isDelivery' => $order->fulfilment->value === 'delivery',
            'wa' => SiteContent::whatsapp($order->branch->whatsapp, $text),
        ];
        $this->js("history.replaceState(null, '', location.pathname)");
    }

    public function close(): void
    {
        $this->state = 'none';
        $this->js('window.location.reload()');   // refresh the header basket count
    }

    public function render()
    {
        return view('livewire.site.payment-return');
    }
}
