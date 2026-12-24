/**
 * Automated Node VM test harness for assets/js/frontend.js
 * Verifies P0-01 (deterministic max variation price), P0-04 (safe localStorage after commit),
 * P0-05 (single listener, no double add on Elementor/native scope), and P0-06 (live /quote coupon sync).
 */
const fs = require('fs');
const vm = require('vm');
const path = require('path');
const assert = require('assert');

const jsCode = fs.readFileSync(path.join(__dirname, '..', 'assets', 'js', 'frontend.js'), 'utf8');

function makeEl(tag, attrs = {}) {
  const listeners = {};
  const classSet = new Set((attrs.class || '').split(/\s+/).filter(Boolean));
  const el = {
    tagName: tag.toUpperCase(),
    id: attrs.id || '',
    attrs: { ...attrs },
    children: [],
    style: {},
    value: attrs.value || '',
    textContent: attrs.textContent || '',
    disabled: false,
    hidden: !!attrs.hidden,
    classList: {
      add: (c) => classSet.add(c),
      remove: (c) => classSet.delete(c),
      contains: (c) => classSet.has(c),
      toggle: (c, force) => (force === undefined ? (classSet.has(c) ? classSet.delete(c) : classSet.add(c)) : (force ? classSet.add(c) : classSet.delete(c))),
    },
    getAttribute: (k) => (el.attrs.hasOwnProperty(k) ? el.attrs[k] : null),
    setAttribute: (k, v) => { el.attrs[k] = String(v); if (k === 'hidden') el.hidden = true; },
    removeAttribute: (k) => { delete el.attrs[k]; if (k === 'hidden') el.hidden = false; },
    hasAttribute: (k) => el.attrs.hasOwnProperty(k),
    addEventListener: (ev, fn) => {
      if (!listeners[ev]) listeners[ev] = [];
      listeners[ev].push(fn);
    },
    dispatchEvent: (ev, payload = {}) => {
      (listeners[ev] || []).forEach((fn) => fn({ preventDefault: () => {}, target: el, key: payload.key }));
    },
    getListenerCount: (ev) => (listeners[ev] || []).length,
    appendChild: (child) => { el.children.push(child); return child; },
    querySelector: () => null,
    querySelectorAll: () => [],
    closest: () => null,
    contains: () => false,
  };
  return el;
}

(async function run() {
  // Build synthetic single product scope simulating Elementor/native unified DOM
  const addBtn = makeEl('button', {
    class: 'pingc-single-add',
    'data-id': '42',
    'data-title': 'Test Shirt',
    'data-price': '160',
    'data-var': 'Large / Blue',
    'data-thumb': '',
  });
  const buyBtn = makeEl('button', {
    class: 'pingc-single-buy',
    'data-id': '42',
    'data-title': 'Test Shirt',
    'data-price': '160',
    'data-var': 'Large / Blue',
    'data-thumb': '',
  });
  const priceEl = makeEl('strong', { class: 'pingc-js-price', textContent: '৳160' });
  const pillLarge = makeEl('button', { class: 'pingc-var-pill is-active', 'data-label': 'Large', 'data-price': '160' });
  const pillBlue = makeEl('button', { class: 'pingc-var-pill is-active', 'data-label': 'Blue', 'data-price': '120' });
  const grp1 = makeEl('div', { class: 'pingc-var-pills' });
  grp1.querySelector = (s) => (s === '.pingc-var-pill.is-active' ? pillLarge : null);
  grp1.querySelectorAll = () => [pillLarge];
  const grp2 = makeEl('div', { class: 'pingc-var-pills' });
  grp2.querySelector = (s) => (s === '.pingc-var-pill.is-active' ? pillBlue : null);
  grp2.querySelectorAll = () => [pillBlue];
  pillLarge.closest = (s) => (s === '.pingc-var-pills' ? grp1 : null);
  pillBlue.closest = (s) => (s === '.pingc-var-pills' ? grp2 : null);

  const scope = makeEl('div', { class: 'pingc-js-product-scope', 'data-product-id': '42' });
  scope.closest = () => scope;
  scope.querySelector = (s) => {
    if (s === '.pingc-js-price') return priceEl;
    if (s === '.pingc-single-add') return addBtn;
    if (s === '.pingc-single-buy') return buyBtn;
    return null;
  };
  scope.querySelectorAll = (s) => {
    if (s === '.pingc-var-pill') return [pillLarge, pillBlue];
    if (s === '.pingc-var-pills') return [grp1, grp2];
    return [];
  };

  const countBadge = makeEl('span', { class: 'pingc-cart-count', textContent: '0' });
  const drawer = makeEl('div', { id: 'pingc-cart-drawer', hidden: true });
  const formWrap = makeEl('div', { id: 'pingc-checkout-form-wrap' });
  const confirmWrap = makeEl('div', { id: 'pingc-confirmation-wrap', hidden: true });
  const confirmNum = makeEl('strong', { id: 'pingc-confirm-number' });
  const confirmSum = makeEl('pre', { id: 'pingc-confirm-summary' });
  const confirmWa = makeEl('a', { id: 'pingc-confirm-wa-btn' });
  const errEl = makeEl('p', { id: 'pingc-checkout-error', hidden: true });
  const submitBtn = makeEl('button', { id: 'pingc-submit-order' });
  const checkoutForm = makeEl('form', { id: 'pingc-checkout-form' });
  const checkoutModal = makeEl('div', { id: 'pingc-checkout-modal', hidden: true });
  const totalEl = makeEl('strong', { id: 'pingc-checkout-total' });
  const couponInput = makeEl('input', { id: 'pingc_coupon', value: 'SAVE10' });
  const couponBtn = makeEl('button', { id: 'pingc-apply-coupon' });

  const byId = {
    'pingc-cart-drawer': drawer,
    'pingc-checkout-modal': checkoutModal,
    'pingc-checkout-form-wrap': formWrap,
    'pingc-confirmation-wrap': confirmWrap,
    'pingc-confirm-number': confirmNum,
    'pingc-confirm-summary': confirmSum,
    'pingc-confirm-wa-btn': confirmWa,
    'pingc-checkout-error': errEl,
    'pingc-submit-order': submitBtn,
    'pingc-checkout-form': checkoutForm,
    'pingc-checkout-total': totalEl,
    'pingc_coupon': couponInput,
    'pingc-apply-coupon': couponBtn,
  };

  let throwOnSet = false;
  let storageData = {};
  let quoteCalls = 0;

  const sandbox = {
    console,
    setTimeout,
    clearTimeout,
    AbortController: undefined,
    FormData: function () {
      this.get = (k) => ({
        customer_name: 'Test',
        phone: '01712345678',
        address: 'Dhaka',
        delivery_method: 'inside_dhaka',
        payment_method: 'cod',
      }[k] || '');
    },
    URL: { createObjectURL: () => 'blob:x', revokeObjectURL: () => {} },
    crypto: { randomUUID: () => 'test-uuid-1234' },
    pingcStore: {
      restUrl: 'http://localhost/wp-json/pingc/v1',
      currencySymbol: '৳',
      siteKey: 'abc123',
      waConfigured: true,
      enabledPays: ['cod'],
      deliveryFees: { inside_dhaka: 60, outside_dhaka: 120, pickup: 0 },
      i18n: {
        emptyCart: 'Empty',
        submitting: 'Submitting...',
        placeOrder: 'Place Order',
        networkError: 'Network error',
        genericError: 'Error',
        couponApplied: 'Applied %1$s -%2$s',
        youSaved: 'Saved %s',
      },
    },
    localStorage: {
      getItem: (k) => (storageData.hasOwnProperty(k) ? storageData[k] : null),
      setItem: (k, v) => {
        if (throwOnSet) throw new Error('QuotaExceededError');
        storageData[k] = String(v);
      },
    },
    fetch: async (url, opts) => {
      if (url.endsWith('/quote')) {
        quoteCalls++;
        const body = JSON.parse(opts.body);
        const qty = body.items[0].qty;
        const sub = qty * 200;
        const disc = body.coupon_code === 'SAVE10' ? Math.round(sub * 0.1) : 0;
        return {
          ok: true,
          json: async () => ({
            items: [{ product_id: 42, product_name: 'Test Shirt', variation: 'Large / Blue', qty, unit_price: 200, line_total: sub }],
            subtotal: sub,
            delivery_fee: 60,
            discount: disc,
            total: sub + 60 - disc,
            coupon_code: disc > 0 ? 'SAVE10' : '',
            coupon_valid: disc > 0,
            coupon_entered: !!body.coupon_code,
            discount_fmt: '৳' + disc,
          }),
        };
      }
      if (url.endsWith('/orders')) {
        return {
          ok: true,
          json: async () => ({
            order_number: 'PC-1001',
            summary_text: 'Order #PC-1001',
            wa_url: 'https://wa.me/8801712345678?text=Order',
          }),
        };
      }
      return { ok: true, json: async () => [] };
    },
    document: {
      getElementById: (id) => byId[id] || null,
      querySelector: () => null,
      querySelectorAll: (sel) => {
        if (sel === '.pingc-js-product-scope') return [scope];
        if (sel === '#pingc-cart-count, .pingc-cart-count') return [countBadge];
        return [];
      },
      addEventListener: () => {},
      createElement: (tag) => makeEl(tag),
    },
  };
  sandbox.window = sandbox;
  vm.runInNewContext(jsCode, sandbox);

  // TEST 1 (P0-05): Exactly ONE click listener attached to Add to Cart button
  assert.strictEqual(addBtn.getListenerCount('click'), 1, 'P0-05 FAIL: Expected exactly 1 click listener on .pingc-single-add');
  assert.strictEqual(buyBtn.getListenerCount('click'), 1, 'P0-05 FAIL: Expected exactly 1 click listener on .pingc-single-buy');

  // TEST 2 (P0-01): Clicking Blue (120) when Large (160) is active MUST keep price = 160 (max, order-independent!)
  pillBlue.dispatchEvent('click');
  assert.strictEqual(addBtn.getAttribute('data-price'), '160', 'P0-01 FAIL: Expected max price 160 after clicking lower-priced Blue pill');
  assert.strictEqual(priceEl.textContent, '৳160', 'P0-01 FAIL: Expected displayed price ৳160');

  // TEST 3 (P0-05): Clicking Add to Cart once adds EXACTLY 1 unit (not 2!)
  addBtn.dispatchEvent('click');
  assert.strictEqual(countBadge.textContent, '1', 'P0-05 FAIL: Expected cart count 1 after single click');

  // TEST 4 (P0-06): Re-quoting 10% coupon on doubled qty (2 * 200 = 400 -> -40 + 60 = 420)
  addBtn.dispatchEvent('click');
  assert.strictEqual(countBadge.textContent, '2', 'Expected cart count 2');
  couponBtn.dispatchEvent('click');
  await new Promise((r) => setTimeout(r, 50));
  assert.ok(quoteCalls >= 1, 'P0-06 FAIL: Expected /quote endpoint call');
  assert.strictEqual(totalEl.textContent, '৳420', 'P0-06 FAIL: Expected total ৳420 (400 - 40 + 60), got ' + totalEl.textContent);

  // TEST 5 (P0-04): Throwing localStorage.setItem() after server commit MUST still show confirmation (NOT network error!)
  throwOnSet = true;
  checkoutForm.dispatchEvent('submit');
  await new Promise((r) => setTimeout(r, 50));
  assert.strictEqual(confirmWrap.hidden, false, 'P0-04 FAIL: Confirmation screen MUST display even if localStorage throws');
  assert.strictEqual(confirmNum.textContent, '#PC-1001', 'P0-04 FAIL: Order number must populate on confirmation screen');
  assert.strictEqual(errEl.hidden, true, 'P0-04 FAIL: Network error must NOT show after successful server commit');

  console.log('ALL 5 FRONTEND VM INVARIANT TESTS PASSED!');
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
