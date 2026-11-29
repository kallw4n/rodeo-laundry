<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Customer;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        Payment::where('status', 'pending')
            ->whereHas('order', fn ($oq) => $oq->where('status', 'cancelled'))
            ->update(['status' => 'failed']);

        $tab = $request->get('tab', 'active');
        if (!in_array($tab, ['active', 'cancelled'], true)) {
            $tab = 'active';
        }

        $query = Payment::with(['order.customer', 'order.items.service']);

        if ($tab === 'cancelled') {
            $query->whereHas('order', function ($oq) {
                $oq->where('status', 'cancelled');
            });
        } else {
            $query->whereHas('order', function ($oq) {
                $oq->where('status', '!=', 'cancelled');
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($oq) use ($search) {
                      $oq->where('customer_name', 'like', "%{$search}%")
                         ->orWhereHas('customer', function ($cq) use ($search) {
                             $cq->where('name', 'like', "%{$search}%");
                         });
                  });
            });
        }

        if ($tab === 'active' && $request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $sort = $request->get('sort', 'latest');
        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'amount_desc') {
            $query->orderBy('amount', 'desc');
        } elseif ($sort === 'amount_asc') {
            $query->orderBy('amount', 'asc');
        } else {
            $query->latest();
        }

        $payments = $query->paginate(10)->withQueryString();

        $activePaymentsCount = Payment::whereHas('order', fn ($oq) => $oq->where('status', '!=', 'cancelled'))->count();
        $cancelledPaymentsCount = Payment::whereHas('order', fn ($oq) => $oq->where('status', 'cancelled'))->count();
        $totalPayments = $tab === 'cancelled' ? $cancelledPaymentsCount : $activePaymentsCount;

        // Data for Add Payment Modal (kecualikan order yang sudah dibatalkan)
        $unpaidOrders = Order::with('customer', 'items.service')
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('payment', function ($pq) {
                $pq->where('status', 'completed');
            })
            ->latest()
            ->get();

        $allCustomers = Customer::orderBy('name')->get();
        $allServices = ServiceType::all();

        return view('admin.payments.index', compact(
            'payments',
            'totalPayments',
            'tab',
            'activePaymentsCount',
            'cancelledPaymentsCount',
            'unpaidOrders',
            'allCustomers',
            'allServices'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'order_id'           => 'required|exists:orders,id',
            'amount'             => 'required|numeric|min:0',
            'method'             => 'required|in:cash,transfer,e-wallet,credit_card',
            'status'             => 'required|in:pending,completed,failed',
            'items'              => 'nullable|array',
            'items.*.id'         => 'nullable|exists:order_items,id',
            'items.*.service_id' => 'required_without:items.*.id|nullable|exists:service_types,id',
            'items.*.quantity'   => 'required_with:items|numeric|min:0.01',
        ]);

        $services = ServiceType::whereIn('id', collect($request->items ?? [])->pluck('service_id')->filter())->get()->keyBy('id');

        $payment = DB::transaction(function () use ($request, $services) {
            $order = Order::whereKey($request->order_id)->lockForUpdate()->first();
            if ($order && $order->status === 'cancelled') {
                return null;
            }

            if ($order && $request->has('items') && is_array($request->items)) {
                $this->syncOrderItems($order, $request->items, $services);
            }

            if ($order) {
                $order->update(['total_price' => (float) $request->amount]);
            }

            $payment = Payment::create([
                'order_id' => $request->order_id,
                'amount'   => (float) $request->amount,
                'method'   => $request->method,
                'status'   => $request->status,
            ]);

            if ($request->status === 'completed' && $order && $order->status === 'pending') {
                $order->update(['status' => 'processing']);
            }

            return $payment;
        });

        if (!$payment) {
            return redirect()->route('admin.payments.index')->with('error', 'Pesanan Nota #' . $request->order_id . ' sudah dibatalkan sehingga pembayaran tidak dapat dicatat.');
        }

        if ($request->input('submit_action') === 'print') {
            session()->flash('print_receipt_order_id', $payment->order_id);
        }

        return redirect()->route('admin.payments.index')->with('success', 'Penerimaan pembayaran Nota #' . $request->order_id . ' berhasil dicatat!');
    }

    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'amount'             => 'required|numeric|min:0',
            'method'             => 'required|in:cash,transfer,e-wallet,credit_card',
            'status'             => 'required|in:pending,completed,failed',
            'items'              => 'nullable|array',
            'items.*.id'         => 'nullable|exists:order_items,id',
            'items.*.service_id' => 'required_without:items.*.id|nullable|exists:service_types,id',
            'items.*.quantity'   => 'required_with:items|numeric|min:0.01',
        ]);

        $services = ServiceType::whereIn('id', collect($request->items ?? [])->pluck('service_id')->filter())->get()->keyBy('id');

        $updated = DB::transaction(function () use ($request, $payment, $services) {
            $order = $payment->order_id ? Order::whereKey($payment->order_id)->lockForUpdate()->first() : null;
            if ($order && $order->status === 'cancelled') {
                return false;
            }

            if ($order && $request->has('items') && is_array($request->items)) {
                $this->syncOrderItems($order, $request->items, $services);
            }

            if ($order) {
                $order->update([
                    'total_price' => (float) $request->amount,
                ]);
            }

            $payment->update([
                'amount' => (float) $request->amount,
                'method' => $request->method,
                'status' => $request->status,
            ]);

            if ($request->status === 'completed' && $order && $order->status === 'pending') {
                $order->update(['status' => 'processing']);
            }

            return true;
        });

        if (!$updated) {
            return redirect()->route('admin.payments.index')->with('error', 'Pesanan Nota #' . $payment->order_id . ' sudah dibatalkan oleh pelanggan sehingga tidak dapat diperbarui.');
        }

        if ($request->input('submit_action') === 'print') {
            session()->flash('print_receipt_order_id', $payment->order_id);
        }

        return redirect()->route('admin.payments.index')->with('success', 'Status & rincian pembayaran Nota #' . $payment->order_id . ' berhasil diperbarui!');
    }

    private function syncOrderItems(Order $order, array $items, $services): void
    {
        $keptIds = collect($items)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        OrderItem::where('order_id', $order->id)
            ->when(!empty($keptIds), fn ($q) => $q->whereNotIn('id', $keptIds))
            ->when(empty($keptIds), fn ($q) => $q)
            ->delete();

        foreach ($items as $row) {
            if (!empty($row['id'])) {
                OrderItem::where('order_id', $order->id)
                    ->where('id', $row['id'])
                    ->update(['quantity' => (float) $row['quantity']]);
            } elseif (!empty($row['service_id']) && isset($services[$row['service_id']])) {
                $svc = $services[$row['service_id']];
                OrderItem::create([
                    'order_id'   => $order->id,
                    'service_id' => $svc->id,
                    'quantity'   => (float) $row['quantity'],
                    'price'      => (float) $svc->price,
                ]);
            }
        }
    }

    public function destroy(Payment $payment)
    {
        $order = $payment->order;
        $orderId = $payment->order_id;

        DB::transaction(function () use ($payment, $order) {
            if ($order) {
                $order->items()->delete();
                $order->deliveries()->delete();
                $order->payments()->delete();
                $order->delete();
            } else {
                $payment->delete();
            }
        });

        return redirect()->route('admin.payments.index')->with('success', 'Data pembayaran & pesanan Nota #RD-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT) . ' berhasil dihapus.');
    }
}
