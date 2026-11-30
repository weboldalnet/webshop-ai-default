/*
    A webshop-site.js Kosárba-ágának tesztje (1.2.2, Dr. Juice H12), függőség nélkül: `node --test tests/js`.

    A fájl egy Node `vm` környezetben fut, egy láncolható jQuery-csonkkal (minden metódus önmagát adja vissza); csak az
    a néhány pont valódi, amitől a vizsgált ág függ: a `$.post` visszahívása, a `$.each`, a lapon lévő termékmezők száma
    és a `showToast`. Kötelező termékmező hibájánál a hiba a mező alatt jelenik meg, toast nem kell mellé; ha a lapon
    nincs a hibás mező (pl. árnyékolt termékoldal mezők nélkül), a toast marad, különben a vásárló nem látná a hibát.
*/
const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const SOURCE = fs.readFileSync(path.join(__dirname, '../../public/packages/webshop/site/js/webshop-site.js'), 'utf8');

function loadSite({ lineFieldsOnPage }) {
    const handlers = {};
    const state = { posts: [], toasts: [], fieldErrorsShown: [] };

    const element = { getBoundingClientRect: () => ({ top: 200, bottom: 300 }), scrollIntoView() {} };
    const lengthOf = (selector) => {
        if (typeof selector === 'string' && selector.startsWith('.js-line-field')) return lineFieldsOnPage ? 1 : 0;
        return selector === 'button' ? 1 : 0;
    };

    function wrap(selector) {
        const proxy = new Proxy(function () {}, {
            get(target, prop) {
                if (prop === 'length') return lengthOf(selector);
                if (prop === Symbol.toPrimitive) return (hint) => (hint === 'number' ? 0 : '');
                if (prop === 'get') return () => (lengthOf(selector) ? element : undefined);
                if (prop === 'data') return (key) => (selector === 'button' ? { id: 7, 'with-qty': 1 }[key] : undefined);
                if (prop === 'val') return () => '1';
                if (prop === 'closest') return () => wrap('closest');
                if (prop === 'on') {
                    return (event, delegate, fn) => {
                        if (typeof delegate === 'string' && typeof fn === 'function') handlers[event + ' ' + delegate] = fn;
                        return proxy;
                    };
                }
                return () => proxy;
            },
            apply: () => proxy,
        });
        return proxy;
    }

    const $ = function (arg) {
        if (typeof arg === 'function') return wrap('ready'); // a document-ready init() nem fut: csak az initCart() kell
        if (arg && arg.isButton) return wrap('button');
        return wrap(arg);
    };
    $.ajaxSetup = () => {};
    $.extend = (...objects) => Object.assign(...objects);
    $.each = (items, fn) => { Object.keys(items).forEach((key) => fn(key, items[key])); return items; };
    $.post = (url, data, callback) => { state.posts.push({ url, data, callback }); };
    $.ajax = () => {};
    $.get = () => {};

    const context = {
        $, jQuery: $, URL, console, setTimeout: () => 0, clearTimeout: () => {},
        document: {}, innerHeight: 800,
        location: { href: 'http://shop.test/webshop/termek/ballonos-viz', origin: 'http://shop.test', pathname: '/webshop/termek/ballonos-viz' },
    };
    context.window = context;
    vm.createContext(context);
    vm.runInContext(SOURCE, context);

    const site = context.WebshopSite;
    site.showToast = (type, message) => state.toasts.push({ type, message });
    const showLineFieldErrors = site.showLineFieldErrors;
    site.showLineFieldErrors = function (errors) {
        const shown = showLineFieldErrors.call(this, errors);
        state.fieldErrorsShown.push(shown);
        return shown;
    };
    site.initCart();

    const clickAddToCart = (response) => {
        handlers['click .js-add-to-cart'].call({ isButton: true });
        state.posts[state.posts.length - 1].callback(Object.assign({ count: 0 }, response));
    };

    return { state, clickAddToCart };
}

const MISSING_FIELD = {
    success: false,
    level: 'error',
    message: 'Töltsd ki: Ballon.',
    field_errors: { 3: 'Töltsd ki: Ballon.' },
    redirect_url: null,
};

test('kötelező termékmező hibája csak a mező alatt jelenik meg, toast nélkül', () => {
    const { state, clickAddToCart } = loadSite({ lineFieldsOnPage: true });
    clickAddToCart(MISSING_FIELD);

    assert.strictEqual(state.posts[0].data.line_fields_page, 1, 'a termékoldal jelzi a mezőket');
    assert.deepStrictEqual(state.fieldErrorsShown, [true]);
    assert.deepStrictEqual(state.toasts, []);
});

test('ha a lapon nincs a hibás mező, a hiba toastként jelenik meg', () => {
    const { state, clickAddToCart } = loadSite({ lineFieldsOnPage: false });
    clickAddToCart(MISSING_FIELD);

    assert.deepStrictEqual(state.fieldErrorsShown, [false]);
    assert.deepStrictEqual(state.toasts, [{ type: 'error', message: 'Töltsd ki: Ballon.' }]);
});

test('mezőhiba nélküli elutasításnál (elfogyott termék) marad a toast', () => {
    const { state, clickAddToCart } = loadSite({ lineFieldsOnPage: true });
    clickAddToCart({ success: false, level: 'error', message: 'A termék elfogyott.' });

    assert.deepStrictEqual(state.fieldErrorsShown, []);
    assert.deepStrictEqual(state.toasts, [{ type: 'error', message: 'A termék elfogyott.' }]);
});
