/**
 * Automated Node VM regression test suite for assets/js/frontend.js
 * Covers:
 * - P0-01: Deterministic order-independent max() variation pricing
 * - P0-04: Safe localStorage error handling + persisted idempotency_key across reloads
 * - P0-05: Zero double-binding on native/Elementor single-product scopes
 * - P0-06 + Re-audit #3: Live /quote, disabled submit on pending/invalid quote,
 *   quote_hash sent on checkout, and 409 quote_changed reconfirmation flow.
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
    getAttribute: (k) => (Object.prototype.hasOwnProperty.call(el.attrs, k) ? el.attrs[k] : null),
    setAttribute: (k, v) => { el.attrs[k] = String(v); if (k === 'hidden') el.hidden = true; },
    removeAttribute: (k) => { delete el.attrs[k]; if (k === 'hidden') el.hidden = false; },
    hasAttribute: (k) => Object.prototype.hasOwnProperty.call(el.attrs, k),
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

function createHarness(sharedStorage, fetchHandler, uuidSeq) {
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

  const openCheckoutBtn = makeEl('button', { id: 'pingc-open-checkout-btn' });
  const byId = {
    'pingc-cart-drawer': drawer,
    'pingc-open-checkout-btn': openCheckoutBtn,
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
  let uuidIdx = 0;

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
    crypto: { randomUUID: () => uuidSeq[uuidIdx++ % uuidSeq.length] },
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
      getItem: (k) => (Object.prototype.hasOwnProperty.call(sharedStorage, k) ? sharedStorage[k] : null),
      setItem: (k, v) => {
        if (throwOnSet) throw new Error('QuotaExceededError');
        sharedStorage[k] = String(v);
      },
      removeItem: (k) => {
        if (throwOnSet) throw new Error('QuotaExceededError');
        delete sharedStorage[k];
      },
    },
    fetch: fetchHandler,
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

  return {
    addBtn, buyBtn, priceEl, pillBlue, countBadge, totalEl, couponBtn, submitBtn,
    openCheckoutBtn, checkoutForm, confirmWrap, confirmNum, errEl,
    setThrowOnSet: (v) => { throwOnSet = v; },
  };
}

const HASH_V1 = 'a'.repeat(64);
const HASH_V2 = 'b'.repeat(64);

(async function run() {
  const storage = {};
  const orderPayloads = [];
  let failQuote = false;
  let returnQuoteChanged = false;
  let quoteCalls = 0;

  const mockFetch = async (url, opts) => {
    if (url.endsWith('/quote')) {
      quoteCalls++;
      if (failQuote) {
        return { ok: false, status: 400, json: async () => ({ message: 'Out of stock' }) };
      }
      const body = JSON.parse(opts.body);
      const qty = body.items[0].qty;
      const sub = qty * 200;
      const disc = body.coupon_code === 'SAVE10' ? Math.round(sub * 0.1) : 0;
      return {
        ok: true,
        status: 200,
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
          quote_hash: HASH_V1,
        }),
      };
    }
    if (url.endsWith('/orders')) {
      const body = JSON.parse(opts.body);
      orderPayloads.push(body);
      if (returnQuoteChanged) {
        returnQuoteChanged = false;
        return {
          ok: false,
          status: 409,
          json: async () => ({
            code: 'quote_changed',
            message: 'Price changed. Please review and confirm.',
            quote: {
              items: [{ product_id: 42, product_name: 'Test Shirt', variation: 'Large / Blue', qty: 2, unit_price: 250, line_total: 500 }],
              subtotal: 500,
              delivery_fee: 60,
              discount: 50,
              total: 510,
              coupon_code: 'SAVE10',
              coupon_valid: true,
              coupon_entered: true,
              discount_fmt: '৳50',
              quote_hash: HASH_V2,
            },
          }),
        };
      }
      return {
        ok: true,
        status: 200,
        json: async () => ({
          order_number: 'PC-1001',
          summary_text: 'Order #PC-1001',
          wa_url: 'https://wa.me/8801712345678?text=Order',
        }),
      };
    }
    return { ok: true, status: 200, json: async () => [] };
  };

  const h1 = createHarness(storage, mockFetch, ['idem-key-11111111', 'idem-key-22222222', 'idem-key-33333333']);

  // TEST 1 (P0-05): Single listener
  assert.strictEqual(h1.addBtn.getListenerCount('click'), 1, 'P0-05 FAIL: Expected 1 listener');
  assert.strictEqual(h1.buyBtn.getListenerCount('click'), 1, 'P0-05 FAIL: Expected 1 listener');

  // TEST 2 (P0-01): Order-independent max price
  h1.pillBlue.dispatchEvent('click');
  assert.strictEqual(h1.addBtn.getAttribute('data-price'), '160', 'P0-01 FAIL: Expected max price 160');

  // TEST 3 (P0-05): Single click = 1 unit
  h1.addBtn.dispatchEvent('click');
  assert.strictEqual(h1.countBadge.textContent, '1', 'P0-05 FAIL: Expected count 1');
  h1.addBtn.dispatchEvent('click');
  assert.strictEqual(h1.countBadge.textContent, '2', 'Expected count 2');

  // TEST 4 (Re-audit #3): Failed quote MUST disable submit
  failQuote = true;
  h1.couponBtn.dispatchEvent('click');
  await new Promise((r) => setTimeout(r, 40));
  assert.strictEqual(h1.submitBtn.disabled, true, 'Re-audit #3 FAIL: Submit must stay disabled on failed quote');

  // TEST 5 (P0-06): Valid quote re-enables submit & computes 420
  failQuote = false;
  h1.couponBtn.dispatchEvent('click');
  await new Promise((r) => setTimeout(r, 40));
  assert.strictEqual(h1.submitBtn.disabled, false, 'Expected submit enabled after valid quote');
  assert.strictEqual(h1.totalEl.textContent, '৳420', 'P0-06 FAIL: Expected ৳420');

  // TEST 6 (Re-audit #3): 409 quote_changed updates UI, keeps confirmation hidden, requires reconfirm with HASH_V2
  returnQuoteChanged = true;
  h1.checkoutForm.dispatchEvent('submit');
  await new Promise((r) => setTimeout(r, 40));
  assert.strictEqual(orderPayloads[0].quote_hash, HASH_V1, 'Re-audit #3 FAIL: Expected displayed quote_hash sent');
  assert.strictEqual(h1.confirmWrap.hidden, true, 'Re-audit #3 FAIL: Confirmation must stay hidden on 409 quote_changed');
  assert.strictEqual(h1.totalEl.textContent, '৳510', 'Re-audit #3 FAIL: UI must update to fresh ৳510 quote');
  assert.strictEqual(h1.submitBtn.disabled, false, 'Expected submit re-enabled for explicit reconfirm');

  // TEST 7 (Re-audit #1): Network error during submit MUST persist idempotency_key across simulated page reload!
  let dropNextOrder = true;
  const origMockFetch = mockFetch;
  const flakyFetch = async (url, opts) => {
    if (url.endsWith('/orders') && dropNextOrder) {
      dropNextOrder = false;
      orderPayloads.push(JSON.parse(opts.body));
      throw new Error('Simulated timeout after commit');
    }
    return origMockFetch(url, opts);
  };
  const hFlaky = createHarness(storage, flakyFetch, ['persisted-key-999999']);
  hFlaky.couponBtn.dispatchEvent('click');
  await new Promise((r) => setTimeout(r, 40));
  hFlaky.checkoutForm.dispatchEvent('submit');
  await new Promise((r) => setTimeout(r, 40));
  const keyBeforeReload = storage['pingc_idem_v1_abc123'];
  assert.strictEqual(keyBeforeReload, 'persisted-key-999999', 'Re-audit #1 FAIL: idempotency_key must persist in localStorage after network failure');

  const h2 = createHarness(storage, origMockFetch, ['should-not-use-new-key']);
  // On reload, customer re-opens checkout (NOT changing cart or coupon!) -> must reuse persisted key!
  h2.openCheckoutBtn.dispatchEvent('click');
  await new Promise((r) => setTimeout(r, 40));
  h2.setThrowOnSet(true); // Also test P0-04 throwing localStorage after commit!
  h2.checkoutForm.dispatchEvent('submit');
  await new Promise((r) => setTimeout(r, 40));
  const lastPayload = orderPayloads[orderPayloads.length - 1];
  assert.strictEqual(lastPayload.idempotency_key, keyBeforeReload, 'Re-audit #1 FAIL: Reload must reuse persisted idempotency_key');
  assert.strictEqual(h2.confirmWrap.hidden, false, 'P0-04 FAIL: Confirmation must render even if localStorage throws');
  assert.strictEqual(h2.confirmNum.textContent, '#PC-1001', 'P0-04 FAIL: Order number must render');
  assert.strictEqual(h2.errEl.hidden, true, 'P0-04 FAIL: Error must stay hidden on successful commit');

  console.log('ALL 7 FRONTEND REGRESSION TESTS PASSED! (quotes=' + quoteCalls + ', submits=' + orderPayloads.length + ')');
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
