/**
 * Size / colour / quantity picker on the product page.
 * Choosing happens here in the browser; only "add" goes to the server.
 */
export default (p) => ({
    hasVariants: p.hasVariants,
    basePrice: p.price,
    compare: p.compare,
    stock: p.stock,
    variants: p.variants,
    sizes: p.sizes,
    colors: p.colors,
    currency: p.currency,
    name: p.name,
    url: p.url,
    whatsapp: p.whatsapp,
    lowAt: p.lowAt,
    tracked: p.tracked,

    size: p.sizes.length === 1 ? p.sizes[0].id : null,
    color: p.colors.length === 1 ? p.colors[0].id : null,
    qty: 1,
    error: '',

    money(n) {
        return this.currency + ' ' + Math.round(n).toLocaleString('en-US');
    },
    sizeName() {
        return this.sizes.find((s) => s.id === this.size)?.name ?? '';
    },
    colorName() {
        return this.colors.find((c) => c.id === this.color)?.name ?? '';
    },

    complete() {
        return (!this.sizes.length || this.size !== null) && (!this.colors.length || this.color !== null);
    },
    missing() {
        return [
            !this.sizes.length || this.size !== null ? null : 'a size',
            !this.colors.length || this.color !== null ? null : 'a colour',
        ]
            .filter(Boolean)
            .join(' and ');
    },
    variant() {
        if (!this.hasVariants || !this.complete()) return null;

        return (
            this.variants.find(
                (v) => (!this.sizes.length || v.size === this.size) && (!this.colors.length || v.color === this.color),
            ) ?? null
        );
    },
    // Whether this size/colour can be bought together with the other choice made so far.
    inStock(type, id) {
        const other = type === 'size' ? 'color' : 'size';

        return this.variants.some(
            (v) => v[type] === id && v.stock > 0 && (this[other] === null || v[other] === this[other]),
        );
    },
    max() {
        if (!this.hasVariants) return this.stock;

        return this.variant()?.stock ?? 0;
    },
    price() {
        return this.variant()?.price ?? this.basePrice;
    },

    pickSize(id) {
        this.size = id;
        this.error = '';
        this.clampQty();
    },
    pickColor(id) {
        this.color = id;
        this.error = '';
        this.clampQty();
    },
    clampQty() {
        this.qty = Math.max(1, Math.min(this.qty, this.max() || 1));
    },

    submit(buyNow) {
        if (this.hasVariants && !this.complete()) {
            this.error = 'Please choose ' + this.missing() + '.';
            return;
        }
        if (this.max() === 0) return;

        this.error = '';
        this.$wire.add(this.variant()?.id ?? null, this.qty, buyNow);
    },

    whatsappLink() {
        const parts = ['Hi! I would like to order:', this.name];
        if (this.sizeName()) parts.push('Size: ' + this.sizeName());
        if (this.colorName()) parts.push('Colour: ' + this.colorName());
        parts.push('Quantity: ' + this.qty, this.url);

        return this.whatsapp + '?text=' + encodeURIComponent(parts.join('\n'));
    },
});
