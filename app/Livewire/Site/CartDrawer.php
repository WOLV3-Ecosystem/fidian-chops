<?php

namespace App\Livewire\Site;

use App\Exceptions\OrderException;
use App\Services\CheckoutService;
use App\Support\Cart;
use App\Support\CurrentBranch;
use App\Support\SiteContent;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    public bool $open = false;
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $mode = 'Delivery';
    public string $address = '';
    public string $note = '';
    public ?string $error = null;

    private function cart(): ?Cart
    {
        $b = CurrentBranch::get();

        return $b ? new Cart($b) : null;
    }

    private function announce(): void
    {
        $this->dispatch('cart-count', n: $this->cart()?->count() ?? 0);
    }

    #[On('cart-add')]
    public function add(int $item, ?int $size = null): void
    {
        $cart = $this->cart();
        if (! $cart) {
            $this->dispatch('open-branch-picker');

            return;
        }
        if ($cart->add($item, $size)) {
            $this->dispatch('toast', message: 'Added to your order');
        } else {
            $this->dispatch('toast', message: 'Sorry, that dish is not available right now');
        }
        $this->announce();
    }

    #[On('cart-open')]
    public function openDrawer(): void
    {
        if (! CurrentBranch::get()) {
            $this->dispatch('open-branch-picker');

            return;
        }
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function inc(string $key): void
    {
        $this->cart()?->change($key, 1);
        $this->announce();
    }

    public function dec(string $key): void
    {
        $this->cart()?->change($key, -1);
        $this->announce();
    }

    public function remove(string $key): void
    {
        $this->cart()?->remove($key);
        $this->announce();
    }

    /** Starts the Paystack payment. The server re-prices everything; nothing the browser says about money is trusted. */
    public function pay(CheckoutService $checkout): void
    {
        $this->error = null;
        $branch = CurrentBranch::get();
        $cart = $this->cart();
        if (! $branch || ! $cart || $cart->count() === 0) {
            $this->error = 'Your order is empty.';

            return;
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^[0-9+()\s-]{7,25}$/'],
            'email' => ['required', 'email:rfc', 'max:120'],
            'mode' => ['required', 'in:Delivery,Pickup'],
            'address' => ['nullable', 'string', 'max:240', 'required_if:mode,Delivery'],
            'note' => ['nullable', 'string', 'max:240'],
        ], ['address.required_if' => 'Please enter your delivery address.']);

        $lines = $cart->lines();
        if ($lines->contains(fn ($l) => $l['problem'])) {
            $this->error = 'Some dishes in your order are no longer available. Please remove them.';

            return;
        }
        if ($lines->contains(fn ($l) => $l['ranged'])) {
            $this->error = 'Some items come in sizes, so the branch confirms the price. Please order this one on WhatsApp.';

            return;
        }

        try {
            $result = $checkout->start(
                $branch,
                ['name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'], 'mode' => $data['mode'], 'address' => $data['address'] ?? null, 'note' => $data['note'] ?? null],
                $lines->map(fn ($l) => ['name' => $l['item']->name, 'qty' => $l['qty'], 'size' => $l['size']?->label])->all(),
            );
        } catch (OrderException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $this->redirect($result['url']);
    }

    public function render()
    {
        $branch = CurrentBranch::get();
        $lines = $branch ? (new Cart($branch))->lines() : collect();
        $ranged = $lines->contains(fn ($l) => $l['ranged']);
        $subtotal = $lines->sum('total');
        $fee = ($this->mode === 'Delivery' && $branch) ? $branch->delivery_fee_ngn : 0;
        $canPay = $lines->isNotEmpty() && ! $ranged && ! $lines->contains(fn ($l) => $l['problem']);

        $wa = null;
        if ($branch && $lines->isNotEmpty()) {
            $text = "New order for Fidian Chops, {$branch->name}\n"
                .$lines->map(fn ($l) => "{$l['qty']} x {$l['name']} (".($l['ranged'] ? 'from ' : '').SiteContent::naira($l['unit']).')')->implode("\n")
                ."\nTotal: ".($ranged ? 'from ' : '').SiteContent::naira($subtotal + $fee)
                ."\nName: {$this->name}\nPhone: {$this->phone}\n{$this->mode}".($this->mode === 'Delivery' ? ": {$this->address}" : '')
                .($this->note !== '' ? "\nNote: {$this->note}" : '');
            $wa = SiteContent::whatsapp($branch->whatsapp, $text);
        }

        return view('livewire.site.cart-drawer', compact('branch', 'lines', 'ranged', 'subtotal', 'fee', 'canPay', 'wa'));
    }
}
