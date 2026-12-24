(function () {
	'use strict';

	if (typeof pingcStore === 'undefined') {
		return;
	}

	var siteKey = pingcStore.siteKey ? '_' + String(pingcStore.siteKey) : '';
	var STORAGE_KEY = 'pingc_cart_v1' + siteKey;
	var WISHLIST_KEY = 'pingc_wishlist_v1' + siteKey;
	var IDEM_STORAGE_KEY = 'pingc_idem_v1' + siteKey;

	var cart = [];
	var wishlist = [];
	var appliedCoupon = { code: '', discount: 0, valid: false };
	var lastQuote = null;
	var quoteState = 'idle'; // idle | loading | ready | error
	var quoteController = null;
	var quoteTimer = null;
	var currentIdempotencyKey = '';
	var previewUrls = [];

	function safeStorageGet(key) {
		try {
			return window.localStorage ? window.localStorage.getItem(key) : null;
		} catch (e) {
			return null;
		}
	}

	function safeStorageSet(key, value) {
		try {
			if (window.localStorage) {
				window.localStorage.setItem(key, value);
			}
			return true;
		} catch (e) {
			return false;
		}
	}

	function loadArray(key) {
		var raw = safeStorageGet(key);
		if (!raw) {
			return [];
		}
		try {
			var parsed = JSON.parse(raw);
			return Array.isArray(parsed) ? parsed : [];
		} catch (e) {
			return [];
		}
	}

	function genIdempotencyKey() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}
		return 'pc-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
	}

	function getIdempotencyKey() {
		if (!currentIdempotencyKey) {
			var persisted = safeStorageGet(IDEM_STORAGE_KEY);
			if (persisted && /^[A-Za-z0-9\-_]{8,64}$/.test(persisted)) {
				currentIdempotencyKey = persisted;
			} else {
				currentIdempotencyKey = genIdempotencyKey();
				safeStorageSet(IDEM_STORAGE_KEY, currentIdempotencyKey);
			}
		}
		return currentIdempotencyKey;
	}

	function resetIdempotencyKey() {
		currentIdempotencyKey = '';
		try {
			if (window.localStorage && typeof window.localStorage.removeItem === 'function') {
				window.localStorage.removeItem(IDEM_STORAGE_KEY);
			} else if (window.localStorage) {
				window.localStorage.setItem(IDEM_STORAGE_KEY, '');
			}
		} catch (e) { /* ignore storage restrictions */ }
	}

	function canEnableSubmit() {
		var waOk = pingcStore.waConfigured !== false;
		var payOk = !Array.isArray(pingcStore.enabledPays) || pingcStore.enabledPays.length > 0;
		return waOk && payOk && quoteState === 'ready' && lastQuote && !!lastQuote.quote_hash;
	}

	function syncSubmitState() {
		var submitBtn = document.getElementById('pingc-submit-order');
		if (submitBtn) {
			submitBtn.disabled = !canEnableSubmit();
		}
	}

	cart = loadArray(STORAGE_KEY);
	wishlist = loadArray(WISHLIST_KEY);

	function saveCart(skipQuote) {
		resetIdempotencyKey();
		safeStorageSet(STORAGE_KEY, JSON.stringify(cart));
		renderCart();
		if (!skipQuote) {
			scheduleServerQuote();
		}
	}

	function saveWishlist() {
		safeStorageSet(WISHLIST_KEY, JSON.stringify(wishlist));
		renderWishlist();
	}

	function fmt(amount) {
		return pingcStore.currencySymbol + Number(amount || 0).toLocaleString();
	}

	function getSubtotal() {
		return cart.reduce(function (sum, item) {
			return sum + Number(item.price || 0) * Number(item.qty || 1);
		}, 0);
	}

	function getSelectedDelivery() {
		var checked = document.querySelector('input[name="delivery_method"]:checked');
		return checked ? checked.value : 'inside_dhaka';
	}

	function syncAddressRequirement() {
		var addrEl = document.getElementById('pingc_address');
		if (!addrEl) {
			return;
		}
		var isPickup = getSelectedDelivery() === 'pickup';
		if (isPickup) {
			addrEl.removeAttribute('required');
		} else {
			addrEl.setAttribute('required', 'required');
		}
	}

	function renderCart() {
		var totalQty = cart.reduce(function (s, i) { return s + Number(i.qty || 0); }, 0);
		document.querySelectorAll('#pingc-cart-count, .pingc-cart-count').forEach(function (countEl) {
			countEl.textContent = String(totalQty);
		});

		var itemsEl = document.getElementById('pingc-cart-items');
		var subEl = document.getElementById('pingc-cart-subtotal');
		if (!itemsEl) {
			return;
		}

		itemsEl.textContent = '';
		if (cart.length === 0) {
			var empty = document.createElement('p');
			empty.className = 'pingc-muted';
			empty.textContent = pingcStore.i18n.emptyCart;
			itemsEl.appendChild(empty);
		} else {
			cart.forEach(function (item, idx) {
				var row = document.createElement('div');
				row.className = 'pingc-cart-item';

				var top = document.createElement('div');
				top.className = 'pingc-cart-item__top';
				if (item.thumb) {
					var thumbImg = document.createElement('img');
					thumbImg.src = item.thumb;
					thumbImg.alt = '';
					thumbImg.className = 'pingc-cart-thumb';
					top.appendChild(thumbImg);
				}
				var title = document.createElement('strong');
				title.textContent = item.title + (item.variation ? ' (' + item.variation + ')' : '');
				top.appendChild(title);
				row.appendChild(top);

				var bot = document.createElement('div');
				bot.className = 'pingc-cart-item__row';

				var ctrl = document.createElement('div');
				ctrl.className = 'pingc-qty-ctrl';

				var minus = document.createElement('button');
				minus.type = 'button';
				minus.textContent = '-';
				minus.setAttribute('aria-label', 'Decrease quantity');
				minus.addEventListener('click', function () {
					if (item.qty > 1) {
						item.qty -= 1;
					} else {
						cart.splice(idx, 1);
					}
					saveCart();
				});

				var qtySpan = document.createElement('span');
				qtySpan.textContent = String(item.qty);

				var plus = document.createElement('button');
				plus.type = 'button';
				plus.textContent = '+';
				plus.setAttribute('aria-label', 'Increase quantity');
				plus.addEventListener('click', function () {
					item.qty += 1;
					saveCart();
				});

				ctrl.appendChild(minus);
				ctrl.appendChild(qtySpan);
				ctrl.appendChild(plus);

				var priceSpan = document.createElement('strong');
				priceSpan.textContent = fmt(Number(item.price) * Number(item.qty));

				bot.appendChild(ctrl);
				bot.appendChild(priceSpan);
				row.appendChild(bot);
				itemsEl.appendChild(row);
			});
		}

		if (subEl) {
			subEl.textContent = fmt(getSubtotal());
		}
		updateCheckoutTotal(null);
	}

	function updateCheckoutTotal(authoritativeQuote) {
		var totalEl = document.getElementById('pingc-checkout-total');
		if (!totalEl) {
			return;
		}

		if (authoritativeQuote) {
			lastQuote = authoritativeQuote;
		}

		var method = getSelectedDelivery();
		var fee = authoritativeQuote
			? Number(authoritativeQuote.delivery_fee || 0)
			: Number((pingcStore.deliveryFees && pingcStore.deliveryFees[method]) || 0);
		var sub = authoritativeQuote ? Number(authoritativeQuote.subtotal || 0) : getSubtotal();
		var disc = authoritativeQuote
			? Number(authoritativeQuote.discount || 0)
			: Math.min(sub, Number(appliedCoupon.discount || 0));
		var activeCode = authoritativeQuote ? (authoritativeQuote.coupon_code || '') : (appliedCoupon.code || '');
		var payable = authoritativeQuote
			? Number(authoritativeQuote.total || 0)
			: Math.max(0, sub + fee - disc);

		var itemsWrap = document.getElementById('pingc-checkout-items');
		if (itemsWrap) {
			itemsWrap.textContent = '';
			var renderItems = authoritativeQuote && Array.isArray(authoritativeQuote.items) ? authoritativeQuote.items : cart;
			renderItems.forEach(function (item) {
				var row = document.createElement('div');
				row.className = 'pingc-summary-item';

				var left = document.createElement('div');
				left.className = 'pingc-summary-item__left';
				if (item.thumb) {
					var im = document.createElement('img');
					im.src = item.thumb;
					im.alt = '';
					im.className = 'pingc-summary-item__thumb';
					left.appendChild(im);
				}
				var txt = document.createElement('div');
				txt.className = 'pingc-summary-item__meta';
				var nameEl = document.createElement('span');
				nameEl.className = 'pingc-summary-item__name';
				var itemTitle = item.product_name || item.title || '';
				nameEl.textContent = itemTitle + (item.variation ? ' (' + item.variation + ')' : '');
				var unitPrice = Number(item.unit_price !== undefined ? item.unit_price : item.price);
				var qtyEl = document.createElement('small');
				qtyEl.textContent = item.qty + ' × ' + fmt(unitPrice);
				txt.appendChild(nameEl);
				txt.appendChild(qtyEl);
				left.appendChild(txt);

				var priceEl = document.createElement('strong');
				priceEl.textContent = fmt(item.line_total !== undefined ? item.line_total : unitPrice * Number(item.qty));

				row.appendChild(left);
				row.appendChild(priceEl);
				itemsWrap.appendChild(row);
			});
		}

		var subEl = document.getElementById('pingc-checkout-subtotal');
		var delEl = document.getElementById('pingc-checkout-delivery');
		var delLbl = document.getElementById('pingc-checkout-delivery-label');
		var discRow = document.getElementById('pingc-checkout-discount-row');
		var discLbl = document.getElementById('pingc-checkout-discount-label');
		var discEl = document.getElementById('pingc-checkout-discount');
		var savedEl = document.getElementById('pingc-checkout-saved');

		if (subEl) { subEl.textContent = fmt(sub); }
		if (delEl) { delEl.textContent = fee > 0 ? '+' + fmt(fee) : fmt(0); }
		if (delLbl) {
			var labels = {
				inside_dhaka: pingcStore.i18n.deliveryInside,
				outside_dhaka: pingcStore.i18n.deliveryOutside,
				pickup: pingcStore.i18n.deliveryPickup,
			};
			delLbl.textContent = labels[method] || pingcStore.i18n.deliveryCharge;
		}
		if (discRow && discEl) {
			if (disc > 0) {
				if (discLbl && activeCode) {
					discLbl.textContent = (pingcStore.i18n.couponLabel || 'Coupon (%s)').replace('%s', activeCode);
				}
				discEl.textContent = '-' + fmt(disc);
				discRow.removeAttribute('hidden');
			} else {
				discRow.setAttribute('hidden', 'hidden');
			}
		}
		if (savedEl) {
			if (disc > 0) {
				savedEl.textContent = (pingcStore.i18n.youSaved || 'You saved %s!').replace('%s', fmt(disc));
				savedEl.removeAttribute('hidden');
			} else {
				savedEl.setAttribute('hidden', 'hidden');
			}
		}
		totalEl.textContent = fmt(payable);
		syncAddressRequirement();
	}

	// Authoritative server-side quote recalculation (P0-06).
	function requestServerQuote(couponOverride) {
		var checkoutModal = document.getElementById('pingc-checkout-modal');
		var errEl = document.getElementById('pingc-checkout-error');
		var submitBtn = document.getElementById('pingc-submit-order');
		if (!checkoutModal || cart.length === 0) {
			return Promise.resolve(null);
		}
		if (typeof fetch !== 'function') {
			return Promise.resolve(null);
		}

		if (quoteController && typeof quoteController.abort === 'function') {
			quoteController.abort();
		}
		quoteController = typeof AbortController === 'function' ? new AbortController() : null;

		quoteState = 'loading';
		syncSubmitState();

		var couponInput = document.getElementById('pingc_coupon');
		var code = couponOverride !== undefined
			? couponOverride
			: (appliedCoupon.code || (couponInput ? couponInput.value.trim() : ''));

		var opts = {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				delivery_method: getSelectedDelivery(),
				coupon_code: code,
				items: cart.map(function (i) {
					return { product_id: i.product_id, variation: i.variation || '', qty: i.qty };
				}),
			}),
		};
		if (quoteController) {
			opts.signal = quoteController.signal;
		}

		return fetch(pingcStore.restUrl + '/quote', opts)
			.then(function (r) {
				return r.json().then(function (d) { return { ok: r.ok, data: d }; });
			})
			.then(function (res) {
				var couponMsg = document.getElementById('pingc-coupon-msg');
				if (!res.ok || !res.data || !res.data.quote_hash) {
					quoteState = 'error';
					lastQuote = null;
					if (errEl) {
						errEl.textContent = (res.data && res.data.message) ? res.data.message : pingcStore.i18n.genericError;
						errEl.removeAttribute('hidden');
					}
					syncSubmitState();
					return null;
				}
				if (errEl) {
					errEl.setAttribute('hidden', 'hidden');
				}
				var q = res.data;
				lastQuote = q;
				quoteState = 'ready';
				syncSubmitState();
				if (q.coupon_valid) {
					appliedCoupon = { code: q.coupon_code, discount: Number(q.discount || 0), valid: true };
					if (couponMsg) {
						couponMsg.textContent = (pingcStore.i18n.couponApplied || 'Coupon %1$s applied: -%2$s').replace('%1$s', q.coupon_code).replace('%2$s', q.discount_fmt);
						couponMsg.removeAttribute('hidden');
					}
				} else {
					appliedCoupon = { code: '', discount: 0, valid: false };
					if (couponMsg) {
						if (q.coupon_entered) {
							couponMsg.textContent = pingcStore.i18n.couponInvalid;
							couponMsg.removeAttribute('hidden');
						} else {
							couponMsg.setAttribute('hidden', 'hidden');
						}
					}
				}
				// Sync unit prices in cart display to authoritative server values.
				if (Array.isArray(q.items) && q.items.length === cart.length) {
					q.items.forEach(function (qi, idx) {
						cart[idx].price = Number(qi.unit_price);
						cart[idx].variation = qi.variation || '';
					});
					safeStorageSet(STORAGE_KEY, JSON.stringify(cart));
				}
				updateCheckoutTotal(q);
				return q;
			})
			.catch(function (err) {
				if (err && err.name === 'AbortError') {
					return null;
				}
				quoteState = 'error';
				lastQuote = null;
				syncSubmitState();
				return null;
			});
	}

	function scheduleServerQuote() {
		quoteState = 'loading';
		syncSubmitState();
		if (quoteTimer) {
			clearTimeout(quoteTimer);
		}
		quoteTimer = setTimeout(function () {
			requestServerQuote();
		}, 200);
	}

	function addToCart(entry, openCheckout) {
		var pid = parseInt(entry.product_id, 10);
		var qty = Math.max(1, parseInt(entry.qty || '1', 10));
		var variation = entry.variation || '';
		var price = Number(entry.price || 0);
		var title = entry.title || '';
		var thumb = entry.thumb || '';

		var existing = cart.find(function (i) {
			return i.product_id === pid && (i.variation || '') === variation;
		});
		if (existing) {
			existing.qty += qty;
			existing.price = price;
			if (thumb && !existing.thumb) { existing.thumb = thumb; }
		} else {
			cart.push({
				product_id: pid,
				title: title,
				variation: variation,
				price: price,
				thumb: thumb,
				qty: qty,
			});
		}

		saveCart(!openCheckout);
		if (openCheckout) {
			openCheckoutModal();
		} else {
			var dr = document.getElementById('pingc-cart-drawer');
			if (dr) { dr.removeAttribute('hidden'); }
		}
	}

	function openCheckoutModal() {
		var checkoutModal = document.getElementById('pingc-checkout-modal');
		var drawer = document.getElementById('pingc-cart-drawer');
		if (!checkoutModal || cart.length === 0) {
			return;
		}
		if (drawer) {
			drawer.setAttribute('hidden', 'hidden');
		}
		var formWrap = document.getElementById('pingc-checkout-form-wrap');
		var confWrap = document.getElementById('pingc-confirmation-wrap');
		if (formWrap) { formWrap.removeAttribute('hidden'); }
		if (confWrap) { confWrap.setAttribute('hidden', 'hidden'); }
		updateCheckoutTotal(null);
		syncAddressRequirement();
		checkoutModal.removeAttribute('hidden');
		requestServerQuote();
	}

	// Single unified card action binder (idempotent via data-pingc-bound).
	function bindCardActions(root) {
		(root || document).querySelectorAll('.pingc-var-select').forEach(function (sel) {
			if (sel.getAttribute('data-pingc-bound')) { return; }
			sel.setAttribute('data-pingc-bound', '1');
			sel.addEventListener('change', function () {
				var opt = sel.options[sel.selectedIndex];
				var card = sel.closest('.pingc-card, .pingc-single-box, .e-loop-item, .pingc-js-product-scope');
				if (!card || !opt) { return; }
				var priceEl = card.querySelector('.pingc-card__price strong, .pingc-js-price');
				if (priceEl) { priceEl.textContent = fmt(opt.getAttribute('data-price')); }
				var addBtn = card.querySelector('.pingc-add-to-cart');
				if (addBtn) {
					addBtn.setAttribute('data-var', sel.value);
					addBtn.setAttribute('data-price', opt.getAttribute('data-price') || '');
				}
			});
		});

		(root || document).querySelectorAll('.pingc-add-to-cart').forEach(function (btn) {
			if (btn.getAttribute('data-pingc-bound')) { return; }
			btn.setAttribute('data-pingc-bound', '1');
			btn.addEventListener('click', function () {
				var card = btn.closest('.pingc-card, .pingc-single-box, .e-loop-item, .pingc-js-product-scope');
				var varSel = card ? card.querySelector('.pingc-var-select') : null;
				var variation = btn.getAttribute('data-var') || '';
				var price = Number(btn.getAttribute('data-price'));
				if (varSel && varSel.options[varSel.selectedIndex]) {
					variation = varSel.value;
					price = Number(varSel.options[varSel.selectedIndex].getAttribute('data-price') || price);
				}
				addToCart({
					product_id: btn.getAttribute('data-id'),
					title: btn.getAttribute('data-title'),
					variation: variation,
					price: price,
					thumb: btn.getAttribute('data-thumb') || '',
					qty: 1,
				}, false);
			});
		});
	}

	// Cart Drawer & Checkout Modal open/close controls
	var drawer = document.getElementById('pingc-cart-drawer');
	var openCartBtn = document.getElementById('pingc-open-cart-btn');
	if (openCartBtn && drawer && !openCartBtn.getAttribute('data-pingc-bound')) {
		openCartBtn.setAttribute('data-pingc-bound', '1');
		openCartBtn.addEventListener('click', function () { drawer.removeAttribute('hidden'); });
	}
	['pingc-drawer-close', 'pingc-drawer-close-bg'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el && drawer) {
			el.addEventListener('click', function () { drawer.setAttribute('hidden', 'hidden'); });
		}
	});

	var checkoutModal = document.getElementById('pingc-checkout-modal');
	var openCheckoutBtn = document.getElementById('pingc-open-checkout-btn');
	if (openCheckoutBtn && checkoutModal) {
		openCheckoutBtn.addEventListener('click', openCheckoutModal);
	}
	['pingc-checkout-close', 'pingc-checkout-close-bg'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el && checkoutModal) {
			el.addEventListener('click', function () { checkoutModal.setAttribute('hidden', 'hidden'); });
		}
	});
	['pingc-wishlist-close', 'pingc-wishlist-close-bg'].forEach(function (id) {
		var el = document.getElementById(id);
		var wdr = document.getElementById('pingc-wishlist-drawer');
		if (el && wdr) {
			el.addEventListener('click', function () { wdr.setAttribute('hidden', 'hidden'); });
		}
	});

	// Escape key closes open drawers/modals (P1-11).
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			['pingc-checkout-modal', 'pingc-cart-drawer', 'pingc-wishlist-drawer'].forEach(function (id) {
				var el = document.getElementById(id);
				if (el && !el.hasAttribute('hidden')) {
					el.setAttribute('hidden', 'hidden');
				}
			});
		}
	});

	// Delivery & Payment radio listeners
	document.querySelectorAll('input[name="delivery_method"]').forEach(function (r) {
		r.addEventListener('change', function () {
			syncAddressRequirement();
			updateCheckoutTotal(null);
			scheduleServerQuote();
		});
	});

	function updatePaymentInfo(selectedVal) {
		var infoBox = document.getElementById('pingc-payment-info');
		var inst = document.getElementById('pingc-pay-instruction');
		var trxWrap = document.getElementById('pingc-trxid-wrap');
		var trxInput = document.getElementById('pingc_trxid');
		if (!infoBox || !inst || !trxWrap) {
			return;
		}
		if (selectedVal === 'bkash') {
			inst.textContent = pingcStore.i18n.bkashPrompt + ' ' + (inst.getAttribute('data-bkash') || '');
			infoBox.removeAttribute('hidden');
			trxWrap.removeAttribute('hidden');
			if (trxInput) { trxInput.setAttribute('required', 'required'); }
		} else if (selectedVal === 'nagad') {
			inst.textContent = pingcStore.i18n.nagadPrompt + ' ' + (inst.getAttribute('data-nagad') || '');
			infoBox.removeAttribute('hidden');
			trxWrap.removeAttribute('hidden');
			if (trxInput) { trxInput.setAttribute('required', 'required'); }
		} else if (selectedVal === 'bank') {
			inst.textContent = inst.getAttribute('data-bank') || pingcStore.i18n.bankDefault;
			infoBox.removeAttribute('hidden');
			trxWrap.setAttribute('hidden', 'hidden');
			if (trxInput) { trxInput.removeAttribute('required'); }
		} else {
			infoBox.setAttribute('hidden', 'hidden');
			trxWrap.setAttribute('hidden', 'hidden');
			if (trxInput) { trxInput.removeAttribute('required'); }
		}
	}

	var initPay = document.querySelector('input[name="payment_method"]:checked');
	if (initPay) {
		updatePaymentInfo(initPay.value);
	}
	document.querySelectorAll('input[name="payment_method"]').forEach(function (r) {
		r.addEventListener('change', function () { updatePaymentInfo(r.value); });
	});

	// Coupon apply button calls authoritative /quote so subtotal, discount & delivery stay synchronized.
	var couponBtn = document.getElementById('pingc-apply-coupon');
	var couponInput = document.getElementById('pingc_coupon');
	if (couponBtn && couponInput) {
		couponBtn.addEventListener('click', function () {
			resetIdempotencyKey();
			requestServerQuote(couponInput.value.trim());
		});
	}

	// Checkout submit with persisted idempotency key, quote_hash validation & safe post-commit storage clear.
	var form = document.getElementById('pingc-checkout-form');
	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var errEl = document.getElementById('pingc-checkout-error');
			var submitBtn = document.getElementById('pingc-submit-order');

			if (!canEnableSubmit()) {
				if (errEl) {
					errEl.textContent = pingcStore.i18n.genericError;
					errEl.removeAttribute('hidden');
				}
				syncSubmitState();
				return;
			}

			if (errEl) { errEl.setAttribute('hidden', 'hidden'); }
			if (submitBtn) {
				submitBtn.disabled = true;
				submitBtn.textContent = pingcStore.i18n.submitting;
			}

			var fd = new FormData(form);
			var payload = {
				customer_name: fd.get('customer_name'),
				phone: fd.get('phone'),
				address: fd.get('address') || '',
				delivery_method: fd.get('delivery_method'),
				payment_method: fd.get('payment_method'),
				trxid: fd.get('trxid') || '',
				order_note: fd.get('order_note') || '',
				coupon_code: appliedCoupon.code || fd.get('coupon_code') || '',
				pingc_hp_website: fd.get('pingc_hp_website') || '',
				idempotency_key: getIdempotencyKey(),
				quote_hash: lastQuote.quote_hash,
				items: cart.map(function (i) {
					return { product_id: i.product_id, variation: i.variation || '', qty: i.qty };
				}),
			};

			fetch(pingcStore.restUrl + '/orders', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(payload),
			})
				.then(function (r) {
					return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; });
				})
				.then(function (res) {
					if (submitBtn) {
						submitBtn.textContent = pingcStore.i18n.placeOrder;
					}
					if (!res.ok) {
						// Handle quote_changed (409): show fresh authoritative quote & require explicit reconfirmation!
						if (res.status === 409 && res.data && res.data.code === 'quote_changed' && res.data.quote && res.data.quote.quote_hash) {
							lastQuote = res.data.quote;
							quoteState = 'ready';
							resetIdempotencyKey();
							updateCheckoutTotal(res.data.quote);
							if (errEl) {
								errEl.textContent = res.data.message || 'Your order total changed. Please review and confirm again.';
								errEl.removeAttribute('hidden');
							}
							syncSubmitState();
							return;
						}
						syncSubmitState();
						if (errEl) {
							errEl.textContent = (res.data && res.data.message) ? res.data.message : pingcStore.i18n.genericError;
							errEl.removeAttribute('hidden');
						}
						return;
					}
					// Always display confirmation FIRST — storage failure must NEVER masquerade as network error!
					var fw = document.getElementById('pingc-checkout-form-wrap');
					var cw = document.getElementById('pingc-confirmation-wrap');
					var numEl = document.getElementById('pingc-confirm-number');
					var sumEl = document.getElementById('pingc-confirm-summary');
					var waEl = document.getElementById('pingc-confirm-wa-btn');
					if (fw) { fw.setAttribute('hidden', 'hidden'); }
					if (cw) { cw.removeAttribute('hidden'); }
					if (numEl) { numEl.textContent = '#' + res.data.order_number; }
					if (sumEl) { sumEl.textContent = res.data.summary_text; }
					if (waEl) { waEl.href = res.data.wa_url; }

					cart = [];
					appliedCoupon = { code: '', discount: 0, valid: false };
					lastQuote = null;
					quoteState = 'idle';
					resetIdempotencyKey();
					safeStorageSet(STORAGE_KEY, JSON.stringify(cart));
					renderCart();
					syncSubmitState();
				})
				.catch(function () {
					if (submitBtn) {
						submitBtn.textContent = pingcStore.i18n.placeOrder;
					}
					syncSubmitState();
					if (errEl) {
						errEl.textContent = pingcStore.i18n.networkError;
						errEl.removeAttribute('hidden');
					}
				});
		});
	}

	// Copy summary fallback (with selection fallback if Clipboard API blocked).
	var copyBtn = document.getElementById('pingc-confirm-copy-btn');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			var sumEl = document.getElementById('pingc-confirm-summary');
			var fb = document.getElementById('pingc-copy-feedback');
			var txt = sumEl ? sumEl.textContent : '';
			if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function' && txt) {
				navigator.clipboard.writeText(txt).then(function () {
					if (fb) { fb.textContent = pingcStore.i18n.copied; }
				}).catch(function () {
					if (sumEl && window.getSelection) {
						var range = document.createRange();
						range.selectNodeContents(sumEl);
						var sel = window.getSelection();
						sel.removeAllRanges();
						sel.addRange(range);
					}
				});
			}
		});
	}

	// Storefront search, category filter & price sort
	var grid = document.getElementById('pingc-product-grid');
	var searchInput = document.getElementById('pingc-store-search');
	var sortSelect = document.getElementById('pingc-store-sort');
	var activeCat = 'all';

	function applyFilters() {
		if (!grid) { return; }
		var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
		var cards = Array.prototype.slice.call(grid.querySelectorAll('.pingc-card'));

		cards.forEach(function (c) {
			var title = c.getAttribute('data-title') || '';
			var cats = (c.getAttribute('data-cats') || '').split(',');
			var matchCat = activeCat === 'all' || cats.indexOf(activeCat) !== -1;
			var matchQ = q === '' || title.indexOf(q) !== -1;
			c.style.display = (matchCat && matchQ) ? '' : 'none';
		});

		if (sortSelect && sortSelect.value !== 'default') {
			var dir = sortSelect.value === 'price-asc' ? 1 : -1;
			cards.sort(function (a, b) {
				return (Number(a.getAttribute('data-price')) - Number(b.getAttribute('data-price'))) * dir;
			});
			cards.forEach(function (c) { grid.appendChild(c); });
		}
	}

	document.querySelectorAll('.pingc-cat-pill').forEach(function (pill) {
		pill.addEventListener('click', function () {
			document.querySelectorAll('.pingc-cat-pill').forEach(function (p) { p.classList.remove('is-active'); });
			pill.classList.add('is-active');
			activeCat = pill.getAttribute('data-cat') || 'all';
			applyFilters();
		});
	});
	if (searchInput) { searchInput.addEventListener('input', applyFilters); }
	if (sortSelect) { sortSelect.addEventListener('change', applyFilters); }

	// Wishlist rendering
	function renderWishlist() {
		document.querySelectorAll('.pingc-wishlist-count').forEach(function (el) {
			el.textContent = String(wishlist.length);
		});
		document.querySelectorAll('.pingc-js-wishlist-toggle').forEach(function (btn) {
			var pid = parseInt(btn.getAttribute('data-id'), 10);
			var active = wishlist.some(function (w) { return w.id === pid; });
			btn.classList.toggle('is-active', active);
			var heart = btn.querySelector('span');
			if (heart) { heart.textContent = active ? '\u2665' : '\u2661'; }
		});

		var listEl = document.getElementById('pingc-wishlist-items');
		if (!listEl) { return; }
		listEl.textContent = '';

		if (wishlist.length === 0) {
			var empty = document.createElement('p');
			empty.className = 'pingc-muted';
			empty.textContent = (pingcStore.i18n && pingcStore.i18n.emptyWishlist) || 'No saved items yet.';
			listEl.appendChild(empty);
			return;
		}

		wishlist.forEach(function (item, idx) {
			var row = document.createElement('div');
			row.className = 'pingc-cart-item';

			var top = document.createElement('div');
			top.className = 'pingc-cart-item__top';
			if (item.thumb) {
				var img = document.createElement('img');
				img.src = item.thumb;
				img.alt = '';
				img.className = 'pingc-cart-thumb';
				top.appendChild(img);
			}
			var link = document.createElement('a');
			link.href = item.url || '#';
			link.style.fontWeight = '600';
			link.style.color = 'inherit';
			link.style.textDecoration = 'none';
			link.textContent = item.title;
			top.appendChild(link);
			row.appendChild(top);

			var bot = document.createElement('div');
			bot.className = 'pingc-cart-item__row';
			var prc = document.createElement('strong');
			prc.textContent = fmt(item.price);
			var acts = document.createElement('div');
			acts.style.display = 'flex';
			acts.style.gap = '6px';

			var moveBtn = document.createElement('button');
			moveBtn.type = 'button';
			moveBtn.className = 'pingc-btn pingc-btn--primary';
			moveBtn.style.padding = '5px 10px';
			moveBtn.style.fontSize = '12px';
			moveBtn.textContent = item.hasVars
				? 'Select Options'
				: ((pingcStore.i18n && pingcStore.i18n.moveToCart) || 'Move to Cart');
			moveBtn.addEventListener('click', function () {
				// Configurable items must open product page to select required options (P0-01).
				if (item.hasVars && item.url) {
					window.location.href = item.url;
					return;
				}
				wishlist.splice(idx, 1);
				saveWishlist();
				var wdr = document.getElementById('pingc-wishlist-drawer');
				if (wdr) { wdr.setAttribute('hidden', 'hidden'); }
				addToCart({
					product_id: item.id,
					title: item.title,
					variation: '',
					price: Number(item.price),
					thumb: item.thumb || '',
					qty: 1,
				}, false);
			});

			var rmBtn = document.createElement('button');
			rmBtn.type = 'button';
			rmBtn.className = 'pingc-btn pingc-btn--outline';
			rmBtn.style.padding = '5px 8px';
			rmBtn.style.fontSize = '12px';
			rmBtn.textContent = '\u00d7';
			rmBtn.setAttribute('aria-label', (pingcStore.i18n && pingcStore.i18n.remove) || 'Remove');
			rmBtn.addEventListener('click', function () {
				wishlist.splice(idx, 1);
				saveWishlist();
			});

			acts.appendChild(moveBtn);
			acts.appendChild(rmBtn);
			bot.appendChild(prc);
			bot.appendChild(acts);
			row.appendChild(bot);
			listEl.appendChild(row);
		});
	}

	function initUXFeatures(root) {
		var scope = root || document;

		scope.querySelectorAll('.pingc-js-wishlist-toggle').forEach(function (btn) {
			if (btn.getAttribute('data-pingc-wl-bound')) { return; }
			btn.setAttribute('data-pingc-wl-bound', '1');
			btn.addEventListener('click', function () {
				var pid = parseInt(btn.getAttribute('data-id'), 10);
				var idx = wishlist.findIndex(function (w) { return w.id === pid; });
				if (idx !== -1) {
					wishlist.splice(idx, 1);
				} else {
					wishlist.push({
						id: pid,
						title: btn.getAttribute('data-title') || '',
						price: Number(btn.getAttribute('data-price') || 0),
						url: btn.getAttribute('data-url') || '',
						thumb: btn.getAttribute('data-thumb') || '',
						hasVars: btn.getAttribute('data-has-vars') === '1',
					});
				}
				saveWishlist();
			});
		});

		scope.querySelectorAll('.pingc-js-open-wishlist').forEach(function (btn) {
			if (btn.getAttribute('data-pingc-wl-open')) { return; }
			btn.setAttribute('data-pingc-wl-open', '1');
			btn.addEventListener('click', function () {
				var dr = document.getElementById('pingc-wishlist-drawer');
				if (dr) { dr.removeAttribute('hidden'); }
			});
		});

		scope.querySelectorAll('.pingc-js-live-search').forEach(function (input) {
			if (input.getAttribute('data-pingc-ls-bound')) { return; }
			input.setAttribute('data-pingc-ls-bound', '1');
			var wrap = input.closest('.pingc-search-wrap');
			var dropdown = wrap ? wrap.querySelector('.pingc-search-dropdown') : null;
			if (!dropdown) { return; }
			var limit = wrap.getAttribute('data-limit') || '6';
			var timer = null;
			var lsController = null;

			input.addEventListener('input', function () {
				var q = input.value.trim();
				if (timer) { clearTimeout(timer); }
				if (lsController && typeof lsController.abort === 'function') { lsController.abort(); }
				if (q.length < 2) {
					dropdown.setAttribute('hidden', 'hidden');
					dropdown.textContent = '';
					return;
				}
				timer = setTimeout(function () {
					lsController = typeof AbortController === 'function' ? new AbortController() : null;
					var fetchOpts = lsController ? { signal: lsController.signal } : {};
					fetch(pingcStore.restUrl + '/search?q=' + encodeURIComponent(q) + '&limit=' + encodeURIComponent(limit), fetchOpts)
						.then(function (r) { return r.json(); })
						.then(function (items) {
							dropdown.textContent = '';
							if (!Array.isArray(items) || items.length === 0) {
								var none = document.createElement('div');
								none.className = 'pingc-search-empty pingc-muted';
								none.textContent = (pingcStore.i18n && pingcStore.i18n.searchNoResults) || 'No matching products found.';
								dropdown.appendChild(none);
							} else {
								items.forEach(function (item) {
									var a = document.createElement('a');
									a.href = item.url;
									a.className = 'pingc-search-item';
									if (item.thumb) {
										var im = document.createElement('img');
										im.src = item.thumb;
										im.alt = '';
										im.className = 'pingc-search-item__thumb';
										a.appendChild(im);
									}
									var meta = document.createElement('div');
									meta.className = 'pingc-search-item__meta';
									var t = document.createElement('strong');
									t.textContent = item.title;
									var p = document.createElement('span');
									p.className = 'pingc-muted';
									p.textContent = (item.category ? item.category + ' \u00b7 ' : '') + item.price_fmt;
									meta.appendChild(t);
									meta.appendChild(p);
									a.appendChild(meta);
									dropdown.appendChild(a);
								});
							}
							dropdown.removeAttribute('hidden');
						})
						.catch(function () { /* ignore aborted fetch */ });
				}, 250);
			});

			document.addEventListener('click', function (e) {
				if (!wrap.contains(e.target)) {
					dropdown.setAttribute('hidden', 'hidden');
				}
			});
		});

		scope.querySelectorAll('.pingc-js-review-form').forEach(function (rform) {
			if (rform.getAttribute('data-pingc-rv-bound')) { return; }
			rform.setAttribute('data-pingc-rv-bound', '1');
			var ratingInput = rform.querySelector('input[name="rating"]');
			var starBtns = rform.querySelectorAll('.pingc-star-btn');
			starBtns.forEach(function (sb) {
				sb.addEventListener('click', function () {
					var val = parseInt(sb.getAttribute('data-rating'), 10);
					if (ratingInput) { ratingInput.value = String(val); }
					starBtns.forEach(function (b) {
						b.classList.toggle('is-active', parseInt(b.getAttribute('data-rating'), 10) <= val);
					});
				});
			});

			var fileInput = rform.querySelector('.pingc-js-review-files');
			var previewsEl = rform.querySelector('.pingc-review-previews');
			function revokePreviews() {
				previewUrls.forEach(function (u) {
					if (window.URL && typeof window.URL.revokeObjectURL === 'function') {
						window.URL.revokeObjectURL(u);
					}
				});
				previewUrls = [];
			}
			if (fileInput && previewsEl) {
				fileInput.addEventListener('change', function () {
					revokePreviews();
					previewsEl.textContent = '';
					var selected = Array.prototype.slice.call(fileInput.files || []).slice(0, 3);
					if (selected.length === 0) {
						previewsEl.setAttribute('hidden', 'hidden');
						return;
					}
					selected.forEach(function (file) {
						if (window.URL && typeof window.URL.createObjectURL === 'function') {
							var u = window.URL.createObjectURL(file);
							previewUrls.push(u);
							var im = document.createElement('img');
							im.src = u;
							im.alt = '';
							previewsEl.appendChild(im);
						}
					});
					previewsEl.removeAttribute('hidden');
				});
			}

			rform.addEventListener('submit', function (e) {
				e.preventDefault();
				var msgEl = rform.querySelector('.pingc-review-msg');
				var btn = rform.querySelector('button[type="submit"]');
				var fd = new FormData(rform);
				fd.append('product_id', String(parseInt(rform.getAttribute('data-product-id'), 10)));
				if (btn) {
					btn.disabled = true;
					btn.textContent = (pingcStore.i18n && pingcStore.i18n.reviewSaving) || 'Submitting...';
				}
				fetch(pingcStore.restUrl + '/reviews', {
					method: 'POST',
					body: fd,
				})
					.then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
					.then(function (res) {
						if (btn) {
							btn.disabled = false;
							btn.textContent = (pingcStore.i18n && pingcStore.i18n.reviewSubmit) || 'Submit Review';
						}
						if (msgEl) {
							msgEl.textContent = (res.data && res.data.message) ? res.data.message : 'Error';
							msgEl.className = 'pingc-review-msg ' + (res.ok ? 'is-ok' : 'is-err');
							msgEl.removeAttribute('hidden');
						}
						if (res.ok) {
							rform.reset();
							revokePreviews();
							if (previewsEl) {
								previewsEl.textContent = '';
								previewsEl.setAttribute('hidden', 'hidden');
							}
						}
					})
					.catch(function () {
						if (btn) {
							btn.disabled = false;
							btn.textContent = (pingcStore.i18n && pingcStore.i18n.reviewSubmit) || 'Submit Review';
						}
					});
			});
		});

		renderWishlist();
	}

	// SINGLE unified initializer for Native Single Product, Elementor Widgets & Loop Grids (fixes P0-05 double-bind!).
	function initElementorScopes(root) {
		var scope = root || document;

		scope.querySelectorAll('.pingc-js-open-cart').forEach(function (btn) {
			if (btn.getAttribute('data-pingc-bound')) { return; }
			btn.setAttribute('data-pingc-bound', '1');
			btn.addEventListener('click', function () {
				var drw = document.getElementById('pingc-cart-drawer');
				if (drw) { drw.removeAttribute('hidden'); }
			});
		});

		scope.querySelectorAll('.pingc-js-gallery').forEach(function (gal) {
			if (gal.getAttribute('data-pingc-bound')) { return; }
			gal.setAttribute('data-pingc-bound', '1');
			var mainEl = gal.querySelector('.pingc-js-main-img');
			if (!mainEl) { return; }
			gal.querySelectorAll('.pingc-single-thumb').forEach(function (thumb) {
				thumb.addEventListener('click', function () {
					var src = thumb.getAttribute('data-src');
					if (src) {
						mainEl.src = src;
						gal.querySelectorAll('.pingc-single-thumb').forEach(function (t) { t.classList.remove('is-active'); });
						thumb.classList.add('is-active');
					}
				});
			});
		});

		scope.querySelectorAll('.pingc-js-product-scope').forEach(function (wrap) {
			if (wrap.getAttribute('data-pingc-bound')) { return; }
			wrap.setAttribute('data-pingc-bound', '1');

			var loopCard = wrap.closest('.e-loop-item, .pingc-el-single-tpl, .elementor-location-single, .pingc-single-box') || wrap;
			var priceEl = loopCard.querySelector('.pingc-js-price') || wrap.querySelector('.pingc-js-price');
			var qtyInput = wrap.querySelector('.pingc-js-qty-val');
			var qMinus = wrap.querySelector('.pingc-js-qty-minus');
			var qPlus = wrap.querySelector('.pingc-js-qty-plus');
			var addBtn = wrap.querySelector('.pingc-single-add');
			var buyBtn = wrap.querySelector('.pingc-single-buy');

			if (qMinus && qtyInput) {
				qMinus.addEventListener('click', function () {
					var v = parseInt(qtyInput.value || '1', 10);
					if (v > 1) { qtyInput.value = String(v - 1); }
				});
			}
			if (qPlus && qtyInput) {
				qPlus.addEventListener('click', function () {
					var v = parseInt(qtyInput.value || '1', 10);
					var max = parseInt(qtyInput.getAttribute('max') || '99', 10);
					if (v < max) { qtyInput.value = String(v + 1); }
				});
			}

			// Canonical multi-attribute variation pricing: max() among selected group options (order-independent!).
			wrap.querySelectorAll('.pingc-var-pill').forEach(function (pill) {
				pill.addEventListener('click', function () {
					var grp = pill.closest('.pingc-var-pills');
					if (grp) {
						grp.querySelectorAll('.pingc-var-pill').forEach(function (p) { p.classList.remove('is-active'); });
					}
					pill.classList.add('is-active');
					var attrWrap = pill.closest('.pingc-attr-group');
					var selVal = attrWrap ? attrWrap.querySelector('.pingc-selected-val') : null;
					if (selVal) { selVal.textContent = pill.getAttribute('data-label') || ''; }

					var labels = [];
					var prices = [];
					wrap.querySelectorAll('.pingc-var-pills').forEach(function (g) {
						var act = g.querySelector('.pingc-var-pill.is-active');
						if (act) {
							if (act.getAttribute('data-label')) {
								labels.push(act.getAttribute('data-label'));
							}
							var ap = Number(act.getAttribute('data-price'));
							if (!isNaN(ap)) {
								prices.push(ap);
							}
						}
					});
					var lbl = labels.join(' / ');
					var prc = prices.length > 0 ? Math.max.apply(null, prices) : 0;
					if (priceEl) { priceEl.textContent = fmt(prc); }
					[addBtn, buyBtn].forEach(function (b) {
						if (b) {
							b.setAttribute('data-var', lbl);
							b.setAttribute('data-price', String(prc));
						}
					});
				});
			});

			var scopedAdd = function (btn, openCheckout) {
				var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value || '1', 10)) : 1;
				addToCart({
					product_id: btn.getAttribute('data-id'),
					title: btn.getAttribute('data-title'),
					variation: btn.getAttribute('data-var') || '',
					price: Number(btn.getAttribute('data-price')),
					thumb: btn.getAttribute('data-thumb') || '',
					qty: qty,
				}, openCheckout);
			};

			if (addBtn) {
				addBtn.addEventListener('click', function () { scopedAdd(addBtn, false); });
			}
			if (buyBtn) {
				buyBtn.addEventListener('click', function () { scopedAdd(buyBtn, true); });
			}
		});

		bindCardActions(scope);
		initUXFeatures(scope);
		renderCart();
	}

	initElementorScopes(document);

	if (window.jQuery && window.elementorFrontend && window.elementorFrontend.hooks) {
		window.jQuery(window).on('elementor/frontend/init', function () {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
				if ($scope && $scope[0]) {
					initElementorScopes($scope[0]);
				}
			});
		});
	}
	if (typeof MutationObserver !== 'undefined') {
		document.querySelectorAll('.elementor-loop-container').forEach(function (loopWrap) {
			var obs = new MutationObserver(function () {
				initElementorScopes(loopWrap);
			});
			obs.observe(loopWrap, { childList: true, subtree: true });
		});
	}
})();
