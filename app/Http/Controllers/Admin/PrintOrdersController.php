<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Printable packing slips (one per page) for one or more orders.
 * Registered inside the admin panel, so only signed-in staff reach it.
 */
class PrintOrdersController extends Controller
{
    public function __invoke(Request $request): View
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->take(100);

        $orders = Order::query()
            ->with('items')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get()
            ->filter(fn (Order $order) => $request->user()->can('view', $order));

        abort_if($orders->isEmpty(), 404);

        return view('admin.print-orders', ['orders' => $orders]);
    }
}
