<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@minierp.test'],
            [
                'name' => 'AR Finance Manager',
                'password' => Hash::make('password'),
            ]
        );

        $products = collect([
            ['sku' => 'IND-VALVE-01', 'title' => 'Industrial Brass Ball Valve 2"', 'unit_price' => '145.00', 'stock_quantity' => 250],
            ['sku' => 'SNS-TEMP-04', 'title' => 'IoT Temperature & Humidity Sensor', 'unit_price' => '89.50', 'stock_quantity' => 420],
            ['sku' => 'CAB-CAT6-305', 'title' => 'Shielded Cat6A Plenum Cable (305m)', 'unit_price' => '210.00', 'stock_quantity' => 85],
            ['sku' => 'PSU-DIN-24V', 'title' => '24V 10A DIN-Rail Power Supply', 'unit_price' => '64.00', 'stock_quantity' => 190],
        ])->map(fn (array $item, int $i) => Product::firstOrCreate(
            ['sku' => $item['sku']],
            [
                ...$item,
                'shopify_product_id' => 900100 + $i,
                'shopify_variant_id' => 800100 + $i,
            ]
        ));

        $customers = collect([
            ['name' => 'Aarav Mehta', 'company_name' => 'Apex Manufacturing Pvt Ltd', 'email' => 'accounts@apexmfg.test', 'credit_limit' => '25000.00'],
            ['name' => 'Elena Rostova', 'company_name' => 'Northstar Logistics Group', 'email' => 'ap@northstarlogistics.test', 'credit_limit' => '40000.00'],
            ['name' => 'Marcus Vance', 'company_name' => 'Vance Automation Systems', 'email' => 'finance@vanceauto.test', 'credit_limit' => '15000.00'],
            ['name' => 'Priya Nair', 'company_name' => 'Kaveri Precision Tools', 'email' => 'billing@kaveritools.test', 'credit_limit' => '30000.00'],
        ])->map(fn (array $c, int $i) => Customer::firstOrCreate(
            ['email' => $c['email']],
            [
                ...$c,
                'shopify_customer_id' => 700100 + $i,
                'phone' => '+1-555-010' . $i,
                'payment_terms_days' => 30,
                'billing_address' => [
                    'line1' => ($i + 10) . ' Industrial Estate, Phase II',
                    'city' => 'Austin',
                    'state' => 'TX',
                    'postal_code' => '78701',
                    'country' => 'US',
                ],
            ]
        ));

        $scenarios = [
            // Current (not yet due)
            ['customer' => $customers[0], 'days_ago' => 10, 'due_offset' => 20, 'status' => InvoiceStatus::UNPAID, 'paid_ratio' => '0.00'],
            // 0-30 Days Overdue (with partial payment)
            ['customer' => $customers[1], 'days_ago' => 45, 'due_offset' => -15, 'status' => InvoiceStatus::PARTIAL, 'paid_ratio' => '0.40'],
            // 31-60 Days Overdue
            ['customer' => $customers[2], 'days_ago' => 72, 'due_offset' => -42, 'status' => InvoiceStatus::OVERDUE, 'paid_ratio' => '0.00'],
            // 60+ Days Overdue (prime target for AI collection reminder)
            ['customer' => $customers[3], 'days_ago' => 105, 'due_offset' => -75, 'status' => InvoiceStatus::OVERDUE, 'paid_ratio' => '0.25'],
            // Fully Paid Invoice
            ['customer' => $customers[0], 'days_ago' => 40, 'due_offset' => -10, 'status' => InvoiceStatus::PAID, 'paid_ratio' => '1.00'],
        ];

        foreach ($scenarios as $index => $scene) {
            $product = $products[$index % $products->count()];
            $qty = ($index + 2) * 5;
            $subtotal = bcmul((string) $product->unit_price, (string) $qty, 2);
            $tax = bcmul($subtotal, '0.10', 2);
            $total = bcadd($subtotal, $tax, 2);
            $orderedAt = now()->subDays($scene['days_ago']);

            $order = Order::firstOrCreate(
                ['shopify_order_id' => 5001000 + $index],
                [
                    'order_number' => '#SH-' . (1001 + $index),
                    'customer_id' => $scene['customer']->id,
                    'status' => $scene['paid_ratio'] === '1.00' ? OrderStatus::PAID : OrderStatus::PENDING,
                    'financial_status' => $scene['paid_ratio'] === '1.00' ? 'paid' : 'pending',
                    'currency' => 'USD',
                    'subtotal_amount' => $subtotal,
                    'tax_amount' => $tax,
                    'discount_amount' => '0.00',
                    'total_amount' => $total,
                    'ordered_at' => $orderedAt,
                ]
            );

            OrderItem::firstOrCreate(
                ['order_id' => $order->id, 'shopify_line_item_id' => 6001000 + $index],
                [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'title' => $product->title,
                    'quantity' => $qty,
                    'unit_price' => $product->unit_price,
                    'tax_amount' => $tax,
                    'discount_amount' => '0.00',
                    'line_total' => $total,
                ]
            );

            $amountPaid = bcmul($total, $scene['paid_ratio'], 2);
            $balanceDue = bcsub($total, $amountPaid, 2);

            $invoice = Invoice::firstOrCreate(
                ['order_id' => $order->id],
                [
                    'invoice_number' => 'INV-' . now()->year . '-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'customer_id' => $scene['customer']->id,
                    'status' => $scene['status'],
                    'currency' => 'USD',
                    'total_amount' => $total,
                    'amount_paid' => $amountPaid,
                    'balance_due' => $balanceDue,
                    'issued_date' => $orderedAt->toDateString(),
                    'due_date' => now()->addDays($scene['due_offset'])->toDateString(),
                    'paid_at' => $scene['status'] === InvoiceStatus::PAID ? now()->subDays(5) : null,
                ]
            );

            if (bccomp($amountPaid, '0.00', 2) === 1 && $invoice->payments()->doesntExist()) {
                Payment::create([
                    'payment_reference' => 'PAY-' . strtoupper(Str::random(10)),
                    'invoice_id' => $invoice->id,
                    'customer_id' => $scene['customer']->id,
                    'recorded_by' => $admin->id,
                    'amount' => $amountPaid,
                    'payment_method' => $scene['status'] === InvoiceStatus::PAID
                        ? PaymentMethod::SHOPIFY_GATEWAY
                        : PaymentMethod::BANK_TRANSFER,
                    'external_transaction_id' => 'TXN-' . random_int(100000, 999999),
                    'paid_at' => now()->subDays(5),
                    'notes' => 'Seeded historical payment record',
                ]);
            }
        }
    }
}