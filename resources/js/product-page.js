// Product page: option buttons → the matching variant (price, stock, picture)
window.productPage = function productPage(page) {
    const hasVariants = page.options.length > 0;
    const selected = Object.fromEntries(page.options.map((o) => [o.name, null]));

    return {
        active: 0,
        qty: page.qty,
        low: page.low,
        selected,

        init() {
            const old = page.variants.find((v) => String(v.id) === String(page.oldVariant));
            if (old) Object.assign(this.selected, old.options);
            // An option with one value is chosen already
            page.options.forEach((o) => { if (o.values.length === 1) this.selected[o.name] ??= o.values[0]; });

            this.$watch('variant', (v) => {
                if (v && v.image !== null) this.active = v.image;
                this.qty = Math.max(1, Math.min(this.qty, this.max));
            });
        },
        get variant() {
            if (!hasVariants || page.options.some((o) => !this.selected[o.name])) return null;
            return page.variants.find((v) => page.options.every((o) => v.options[o.name] === this.selected[o.name])) ?? null;
        },
        get max() {
            return Math.max(1, Math.min(page.max, hasVariants ? (this.variant?.stock ?? page.max) : page.stock));
        },
        stockLeft() {
            return this.variant ? this.variant.stock : page.stock;
        },
        canBuy() {
            return !hasVariants || (this.variant !== null && this.variant.stock > 0);
        },
        // A value can be picked when some variant with it, and with the other chosen values, is in stock
        available(name, value) {
            return page.variants.some((v) => v.stock > 0 && v.options[name] === value
                && page.options.every((o) => o.name === name || !this.selected[o.name] || v.options[o.name] === this.selected[o.name]));
        },
        choose(name, value) {
            this.selected[name] = this.selected[name] === value ? null : value;
        },
        money(amount) {
            return page.symbol + Math.round(amount).toLocaleString('en-US');
        },
    };
};
