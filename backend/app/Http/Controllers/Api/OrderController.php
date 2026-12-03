<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Mail\OrderPlacedMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    public function store(Request $request): OrderResource
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.size' => ['required', 'string', 'max:10'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $order = DB::transaction(function () use ($data) {
            $lineItems = [];
            $subtotal = 0;

            foreach ($data['items'] as $row) {
                $product = Product::query()->active()->findOrFail($row['product_id']);
                $sizes = $product->sizes ?? [];

                if (! in_array($row['size'], $sizes, true)) {
                    abort(422, "Size {$row['size']} unavailable for {$product->name}");
                }

                $qty = (int) $row['quantity'];
                $unit = (float) $product->price;
                $line = $unit * $qty;
                $subtotal += $line;

                $lineItems[] = [
                    'product' => $product,
                    'size' => $row['size'],
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $line,
                ];
            }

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

            foreach ($lineItems as $item) {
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

            return $order->load('items');
        });

        try {
            Mail::to($order->customer_email)->send(new OrderPlacedMail($order));

            if ($admin = config('mail.admin_address')) {
                Mail::to($admin)->send(new OrderPlacedMail($order));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return new OrderResource($order);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load('items'));
    }
}
