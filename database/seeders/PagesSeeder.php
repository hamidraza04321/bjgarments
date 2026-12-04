<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Starter info pages every shop needs. The {placeholders} fill themselves
 * in from Store settings. Safe to run again: existing pages are kept.
 */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'title' => 'About us',
                'slug' => 'about-us',
                'meta_description' => 'Who we are and how we make our clothes.',
                'content' => <<<'HTML'
                    <p><strong>{store}</strong> makes comfortable, good-quality clothing for the whole family – kurtas, shalwar kameez, lawn suits and everyday basics.</p>
                    <h2>What we promise</h2>
                    <ul>
                        <li>Fabric and stitching we check ourselves before a parcel leaves.</li>
                        <li>Honest pictures and sizes, so what arrives is what you saw.</li>
                        <li>Cash on Delivery all over Pakistan – no advance payment.</li>
                        <li>Real people on WhatsApp at {whatsapp} to help you choose.</li>
                    </ul>
                    <p>Thank you for shopping with us.</p>
                    HTML,
            ],
            [
                'title' => 'Delivery information',
                'slug' => 'delivery',
                'meta_description' => 'Delivery time and charges across Pakistan.',
                'content' => <<<'HTML'
                    <h2>How long does delivery take?</h2>
                    <p>Orders arrive in <strong>{delivery_days}</strong> anywhere in Pakistan. Big cities are usually quicker.</p>
                    <h2>How much is delivery?</h2>
                    <p>Delivery costs {delivery_charge}. Orders of {free_delivery} or more ship free.</p>
                    <h2>Before we send your parcel</h2>
                    <p>We confirm every order with a short call or WhatsApp message. Please keep your phone on after ordering.</p>
                    <h2>Track your order</h2>
                    <p>Use <a href="/track-order">Track your order</a> with your order number and mobile number, or message us on WhatsApp at {whatsapp}.</p>
                    HTML,
            ],
            [
                'title' => 'Exchange & return policy',
                'slug' => 'returns',
                'meta_description' => 'How to exchange or return an item.',
                'content' => <<<'HTML'
                    <h2>Exchanges</h2>
                    <p>Wrong size? You can exchange an item within <strong>7 days</strong> of delivery. It must be unused, unwashed and have its tags.</p>
                    <h2>Damaged or wrong item</h2>
                    <p>If something arrives damaged or is not what you ordered, send us a picture on WhatsApp at {whatsapp} within 48 hours. We will replace it at no cost to you.</p>
                    <h2>Refunds</h2>
                    <p>When a replacement is not possible, we refund the item price by bank transfer, JazzCash or EasyPaisa within 7 working days of receiving it back.</p>
                    <h2>Not accepted</h2>
                    <ul>
                        <li>Items that were worn, washed or altered.</li>
                        <li>Sale items, unless they arrived damaged.</li>
                    </ul>
                    HTML,
            ],
            [
                'title' => 'Privacy policy',
                'slug' => 'privacy-policy',
                'meta_description' => 'How we use and protect your details.',
                'content' => <<<'HTML'
                    <p>{store} only asks for the details needed to deliver your order: your name, mobile number, address and, if you choose, your email.</p>
                    <h2>How we use them</h2>
                    <ul>
                        <li>To confirm, pack and deliver your order.</li>
                        <li>To share your address and number with the courier company.</li>
                        <li>To reply to your messages.</li>
                    </ul>
                    <p>We never sell your details. Questions? Email {email} or WhatsApp {whatsapp}.</p>
                    HTML,
            ],
            [
                'title' => 'Terms & conditions',
                'slug' => 'terms',
                'meta_description' => 'Terms for shopping on our website.',
                'content' => <<<'HTML'
                    <p>By placing an order with {store} you agree to these terms.</p>
                    <ul>
                        <li>Prices are in Pakistani Rupees and include tax where it applies.</li>
                        <li>We may cancel an order if it cannot be confirmed by phone or the item sold out.</li>
                        <li>Colours can look slightly different on different screens.</li>
                        <li>Exchanges and returns follow our <a href="/pages/returns">exchange & return policy</a>.</li>
                    </ul>
                    <p>{store}, {address}.</p>
                    HTML,
            ],
        ];

        foreach ($pages as $order => $page) {
            Page::query()->firstOrCreate(['slug' => $page['slug']], [...$page, 'sort_order' => $order + 1]);
        }
    }
}
