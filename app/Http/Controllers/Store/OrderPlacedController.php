<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

/**
 * "Thank you" page. Only the browser that placed the order can see it;
 * anyone else must use order tracking with the phone number.
 */
class OrderPlacedController extends Controller
{
    public function __invoke(Order $order): View
    {
        abort_unless(in_array($order->id, session('placed_orders', []), true), 404);

        $order->load('items');

        return view('store.order-placed', compact('order'));
    }
}
