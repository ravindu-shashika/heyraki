<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(): View|RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty.');
        }

        return view('storefront.checkout', [
            'items' => $items,
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your bag is empty.');
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = DB::transaction(function () use ($data, $items) {
            $subtotal = (float) $items->sum('line_total');

            $order = Order::query()->create([
                'order_number' => 'HRK-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -5)),
                'customer_first_name' => $data['first_name'],
                'customer_last_name' => $data['last_name'],
                'customer_email' => $data['email'],
                'customer_phone' => $data['phone'],
                'customer_address' => $data['address'],
                'customer_city' => $data['city'],
                'payment_method' => 'cod',
                'status' => 'pending',
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'size' => $item['size'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);
            }

            return $order;
        });

        $this->cart->clear();

        try {
            Mail::to($order->customer_email)->send(new OrderPlacedMail($order));

            if ($admin = config('mail.admin_address')) {
                Mail::to($admin)->send(new OrderPlacedMail($order));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('checkout.thankyou', $order)->with('success', 'Order placed. Pay cash on delivery.');
    }

    public function thankYou(Order $order): View
    {
        $order->load('items');

        return view('storefront.thankyou', compact('order'));
    }
}
