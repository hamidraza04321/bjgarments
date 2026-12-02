@php
    use App\Support\Brand;
@endphp

<aside class="bj-auth-aside" aria-hidden="true">
    <div class="bj-auth-glow bj-auth-glow-1"></div>
    <div class="bj-auth-glow bj-auth-glow-2"></div>
    <div class="bj-auth-grid"></div>

    <div class="bj-auth-top">
        <span class="bj-brand-mark bj-brand-mark-lg">{{ Brand::initials() }}</span>
        <span class="bj-auth-name">{{ Brand::name() }}</span>
    </div>

    <div class="bj-auth-body">
        <p class="bj-auth-eyebrow">Store admin</p>
        <h1 class="bj-auth-title">Run your whole store<br>from one place.</h1>
        <p class="bj-auth-sub">Orders, products, stock, customers and sales &mdash; all in one dashboard.</p>

        <ul class="bj-auth-points">
            <li>
                <span class="bj-auth-point-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/></svg>
                </span>
                <span><strong>Orders &amp; delivery</strong>Confirm, ship and track every order.</span>
            </li>
            <li>
                <span class="bj-auth-point-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z"/></svg>
                </span>
                <span><strong>Products &amp; stock</strong>Sizes, colours, prices and stock levels.</span>
            </li>
            <li>
                <span class="bj-auth-point-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                </span>
                <span><strong>Sales &amp; profit</strong>See what sells and what you earn.</span>
            </li>
        </ul>
    </div>

    <p class="bj-auth-foot">&copy; {{ date('Y') }} {{ Brand::name() }}</p>
</aside>
