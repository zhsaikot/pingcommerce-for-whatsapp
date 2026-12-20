(function () {
	'use strict';

	if (typeof pingcStore === 'undefined') {
		return;
	}

	var STORAGE_KEY = 'pingc_cart_v1';
	var cart = [];
	var appliedCoupon = { code: '', discount: 0 };

	try {
		cart = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
		if (!Array.isArray(cart)) {
			cart = [];
		}
	} catch (e) {
		cart = [];
	}

	function saveCart() {
		localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
		renderCart();
	}

	function fmt(amount) {
		return pingcStore.currencySymbol + Number(amount || 0).toLocaleString();
	}

	function getSubtotal() {
		return cart.reduce(function (sum, item) {
			return sum + Number(item.price) * Number(item.qty);
		}, 0);
	}

	function renderCart() {
		var totalQty = cart.reduce(function (s, i) { return s + Number(i.qty); }, 0);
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
				plus.addEventListener('click', function () {
					item.qty += 1;
					saveCart();
				});

				ctrl.appendChild(minus);
				ctrl.appendChild(qtySpan);
				ctrl.appendChild(plus);

				var priceSpan = document.createElement('strong');
				priceSpan.textContent = fmt(item.price * item.qty);

				bot.appendChild(ctrl);
				bot.appendChild(priceSpan);
				row.appendChild(bot);
				itemsEl.appendChild(row);
			});
		}

		if (subEl) {
			subEl.textContent = fmt(getSubtotal());
		}
		updateCheckoutTotal();
	}

	function updateCheckoutTotal() {
		var totalEl = document.getElementById('pingc-checkout-total');
		if (!totalEl) {
			return;
		}

		var itemsWrap = document.getElementById('pingc-checkout-items');
		if (itemsWrap) {
			itemsWrap.textContent = '';
			cart.forEach(function (item) {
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
				nameEl.textContent = item.title + (item.variation ? ' (' + item.variation + ')' : '');
				var qtyEl = document.createElement('small');
				qtyEl.textContent = item.qty + ' × ' + fmt(item.price);
				txt.appendChild(nameEl);
				txt.appendChild(qtyEl);
				left.appendChild(txt);

				var priceEl = document.createElement('strong');
				priceEl.textContent = fmt(Number(item.price) * Number(item.qty));

				row.appendChild(left);
				row.appendChild(priceEl);
				itemsWrap.appendChild(row);
			});
		}

		var checked = document.querySelector('input[name="delivery_method"]:checked');
		var method = checked ? checked.value : 'inside_dhaka';
		var fee = Number((pingcStore.deliveryFees && pingcStore.deliveryFees[method]) || 0);
		var sub = getSubtotal();
		var disc = Math.min(sub, Number(appliedCoupon.discount || 0));
		var payable = Math.max(0, sub + fee - disc);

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
				if (discLbl && appliedCoupon.code) {
					discLbl.textContent = (pingcStore.i18n.couponLabel || 'Coupon (%s)').replace('%s', appliedCoupon.code);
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
	}

	// Single product gallery thumbnail switcher
	var mainImg = document.getElementById('pingc-main-img');
	if (mainImg) {
		document.querySelectorAll('.pingc-single-thumb').forEach(function (thumb) {
			thumb.addEventListener('click', function () {
				var src = thumb.getAttribute('data-src');
				if (src) {
					mainImg.src = src;
					document.querySelectorAll('.pingc-single-thumb').forEach(function (t) { t.classList.remove('is-active'); });
					thumb.classList.add('is-active');
				}
			});
		});
	}

	// Single product variation pills, qty stepper, Add to Cart & Buy Now
	var singleAddBtn = document.querySelector('.pingc-single-add');
	var singleBuyBtn = document.querySelector('.pingc-single-buy');
	var singleQtyInput = document.getElementById('pingc-single-qty-val');
	var singlePriceEl = document.getElementById('pingc-single-price');
	var qtyMinusBtn = document.getElementById('pingc-qty-minus');
	var qtyPlusBtn = document.getElementById('pingc-qty-plus');

	if (qtyMinusBtn && singleQtyInput) {
		qtyMinusBtn.addEventListener('click', function () {
			var v = parseInt(singleQtyInput.value || '1', 10);
			if (v > 1) {
				singleQtyInput.value = String(v - 1);
			}
		});
	}
	if (qtyPlusBtn && singleQtyInput) {
		qtyPlusBtn.addEventListener('click', function () {
			var v = parseInt(singleQtyInput.value || '1', 10);
			var max = parseInt(singleQtyInput.getAttribute('max') || '99', 10);
			if (v < max) {
				singleQtyInput.value = String(v + 1);
			}
		});
	}

	document.querySelectorAll('.pingc-var-pill').forEach(function (pill) {
		pill.addEventListener('click', function () {
			var group = pill.closest('.pingc-var-pills');
			if (group) {
				group.querySelectorAll('.pingc-var-pill').forEach(function (p) { p.classList.remove('is-active'); });
			}
			pill.classList.add('is-active');

			var attrWrap = pill.closest('.pingc-attr-group');
			var selValEl = attrWrap ? attrWrap.querySelector('.pingc-selected-val') : null;
			if (selValEl) {
				selValEl.textContent = pill.getAttribute('data-label') || '';
			}

			var selectedLabels = [];
			document.querySelectorAll('.pingc-var-pills').forEach(function (g) {
				var act = g.querySelector('.pingc-var-pill.is-active');
				if (act && act.getAttribute('data-label')) {
					selectedLabels.push(act.getAttribute('data-label'));
				}
			});
			var lbl = selectedLabels.join(' / ');
			var prc = pill.getAttribute('data-price') || '0';
			if (singlePriceEl) {
				singlePriceEl.textContent = fmt(prc);
			}
			[singleAddBtn, singleBuyBtn].forEach(function (b) {
				if (b) {
					b.setAttribute('data-var', lbl);
					b.setAttribute('data-price', prc);
				}
			});
		});
	});

	var addSingleItem = function (btn, openCheckout) {
		var pid = parseInt(btn.getAttribute('data-id'), 10);
		var title = btn.getAttribute('data-title');
		var price = Number(btn.getAttribute('data-price'));
		var variation = btn.getAttribute('data-var') || '';
		var thumb = btn.getAttribute('data-thumb') || '';
		var qty = singleQtyInput ? Math.max(1, parseInt(singleQtyInput.value || '1', 10)) : 1;

		var existing = cart.find(function (i) {
			return i.product_id === pid && i.variation === variation;
		});
		if (existing) {
			existing.qty += qty;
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
		saveCart();

		if (openCheckout) {
			var cm = document.getElementById('pingc-checkout-modal');
			if (cm) {
				document.getElementById('pingc-checkout-form-wrap').removeAttribute('hidden');
				document.getElementById('pingc-confirmation-wrap').setAttribute('hidden', 'hidden');
				updateCheckoutTotal();
				cm.removeAttribute('hidden');
			}
		} else {
			var dr = document.getElementById('pingc-cart-drawer');
			if (dr) {
				dr.removeAttribute('hidden');
			}
		}
	};

	if (singleAddBtn) {
		singleAddBtn.addEventListener('click', function () { addSingleItem(singleAddBtn, false); });
	}
	if (singleBuyBtn) {
		singleBuyBtn.addEventListener('click', function () { addSingleItem(singleBuyBtn, true); });
	}

	// Variation price preview on cards
	function bindCardActions(root) {
		(root || document).querySelectorAll('.pingc-var-select').forEach(function (sel) {
			if (sel.getAttribute('data-pingc-bound')) { return; }
			sel.setAttribute('data-pingc-bound', '1');
			sel.addEventListener('change', function () {
				var opt = sel.options[sel.selectedIndex];
				var card = sel.closest('.pingc-card, .pingc-single-box, .e-loop-item, .pingc-js-product-scope');
				if (!card || !opt) {
					return;
				}
				var priceEl = card.querySelector('.pingc-card__price strong, .pingc-js-price');
				if (priceEl) {
					priceEl.textContent = fmt(opt.getAttribute('data-price'));
				}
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

				var pid = parseInt(btn.getAttribute('data-id'), 10);
				var title = btn.getAttribute('data-title');
				var thumb = btn.getAttribute('data-thumb') || '';

				var existing = cart.find(function (i) {
					return i.product_id === pid && i.variation === variation;
				});

				if (existing) {
					existing.qty += 1;
					if (thumb && !existing.thumb) { existing.thumb = thumb; }
				} else {
					cart.push({
						product_id: pid,
						title: title,
						variation: variation,
						price: price,
						thumb: thumb,
						qty: 1,
					});
				}

				saveCart();
				var drw = document.getElementById('pingc-cart-drawer');
				if (drw) {
					drw.removeAttribute('hidden');
				}
			});
		});
	}
	bindCardActions(document);

	// Cart Drawer open/close
	var drawer = document.getElementById('pingc-cart-drawer');
	var openCartBtn = document.getElementById('pingc-open-cart-btn');
	if (openCartBtn && drawer) {
		openCartBtn.addEventListener('click', function () {
			drawer.removeAttribute('hidden');
		});
	}
	['pingc-drawer-close', 'pingc-drawer-close-bg'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el && drawer) {
			el.addEventListener('click', function () {
				drawer.setAttribute('hidden', 'hidden');
			});
		}
	});

	// Checkout Modal open/close
	var checkoutModal = document.getElementById('pingc-checkout-modal');
	var openCheckoutBtn = document.getElementById('pingc-open-checkout-btn');
	if (openCheckoutBtn && checkoutModal) {
		openCheckoutBtn.addEventListener('click', function () {
			if (cart.length === 0) {
				return;
			}
			if (drawer) {
				drawer.setAttribute('hidden', 'hidden');
			}
			document.getElementById('pingc-checkout-form-wrap').removeAttribute('hidden');
			document.getElementById('pingc-confirmation-wrap').setAttribute('hidden', 'hidden');
			updateCheckoutTotal();
			checkoutModal.removeAttribute('hidden');
		});
	}
	['pingc-checkout-close', 'pingc-checkout-close-bg'].forEach(function (id) {
		var el = document.getElementById(id);
		if (el && checkoutModal) {
			el.addEventListener('click', function () {
				checkoutModal.setAttribute('hidden', 'hidden');
			});
		}
	});

	// Delivery & payment radio listeners
	document.querySelectorAll('input[name="delivery_method"]').forEach(function (r) {
		r.addEventListener('change', updateCheckoutTotal);
	});
	document.querySelectorAll('input[name="payment_method"]').forEach(function (r) {
		r.addEventListener('change', function () {
			var infoBox = document.getElementById('pingc-payment-info');
			var inst = document.getElementById('pingc-pay-instruction');
			var trxWrap = document.getElementById('pingc-trxid-wrap');
			if (!infoBox || !inst || !trxWrap) {
				return;
			}
			var val = r.value;
			if (val === 'bkash') {
				inst.textContent = pingcStore.i18n.bkashPrompt + ' ' + (inst.getAttribute('data-bkash') || 'N/A');
				infoBox.removeAttribute('hidden');
				trxWrap.removeAttribute('hidden');
			} else if (val === 'nagad') {
				inst.textContent = pingcStore.i18n.nagadPrompt + ' ' + (inst.getAttribute('data-nagad') || 'N/A');
				infoBox.removeAttribute('hidden');
				trxWrap.removeAttribute('hidden');
			} else if (val === 'bank') {
				inst.textContent = inst.getAttribute('data-bank') || pingcStore.i18n.bankDefault;
				infoBox.removeAttribute('hidden');
				trxWrap.setAttribute('hidden', 'hidden');
			} else {
				infoBox.setAttribute('hidden', 'hidden');
			}
		});
	});

	// Coupon apply
	var couponBtn = document.getElementById('pingc-apply-coupon');
	var couponInput = document.getElementById('pingc_coupon');
	var couponMsg = document.getElementById('pingc-coupon-msg');
	if (couponBtn && couponInput) {
		couponBtn.addEventListener('click', function () {
			var code = couponInput.value.trim();
			if (!code) {
				appliedCoupon = { code: '', discount: 0 };
				if (couponMsg) { couponMsg.setAttribute('hidden', 'hidden'); }
				updateCheckoutTotal();
				return;
			}
			fetch(pingcStore.restUrl + '/coupon-check', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ code: code, subtotal: getSubtotal() }),
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.valid) {
						appliedCoupon = { code: res.code, discount: Number(res.discount || 0) };
						if (couponMsg) {
							couponMsg.textContent = (pingcStore.i18n.couponApplied || 'Coupon %1$s applied: -%2$s').replace('%1$s', res.code).replace('%2$s', res.discount_fmt);
							couponMsg.removeAttribute('hidden');
						}
					} else {
						appliedCoupon = { code: '', discount: 0 };
						if (couponMsg) {
							couponMsg.textContent = pingcStore.i18n.couponInvalid;
							couponMsg.removeAttribute('hidden');
						}
					}
					updateCheckoutTotal();
				});
		});
	}

	// Checkout submit
	var form = document.getElementById('pingc-checkout-form');
	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var errEl = document.getElementById('pingc-checkout-error');
			var submitBtn = document.getElementById('pingc-submit-order');
			errEl.setAttribute('hidden', 'hidden');
			submitBtn.disabled = true;
			submitBtn.textContent = pingcStore.i18n.submitting;

			var fd = new FormData(form);
			var payload = {
				customer_name: fd.get('customer_name'),
				phone: fd.get('phone'),
				address: fd.get('address'),
				delivery_method: fd.get('delivery_method'),
				payment_method: fd.get('payment_method'),
				trxid: fd.get('trxid'),
				order_note: fd.get('order_note'),
				coupon_code: appliedCoupon.code || fd.get('coupon_code') || '',
				pingc_hp_website: fd.get('pingc_hp_website'),
				items: cart.map(function (i) {
					return { product_id: i.product_id, variation: i.variation, qty: i.qty };
				}),
			};

			fetch(pingcStore.restUrl + '/orders', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(payload),
			})
				.then(function (r) {
					return r.json().then(function (d) { return { ok: r.ok, data: d }; });
				})
				.then(function (res) {
					submitBtn.disabled = false;
					submitBtn.textContent = pingcStore.i18n.placeOrder;
					if (!res.ok) {
						errEl.textContent = (res.data && res.data.message) ? res.data.message : pingcStore.i18n.genericError;
						errEl.removeAttribute('hidden');
						return;
					}
					cart = [];
					saveCart();
					document.getElementById('pingc-checkout-form-wrap').setAttribute('hidden', 'hidden');
					document.getElementById('pingc-confirmation-wrap').removeAttribute('hidden');
					document.getElementById('pingc-confirm-number').textContent = '#' + res.data.order_number;
					document.getElementById('pingc-confirm-summary').textContent = res.data.summary_text;
					document.getElementById('pingc-confirm-wa-btn').href = res.data.wa_url;
				})
				.catch(function () {
					submitBtn.disabled = false;
					submitBtn.textContent = pingcStore.i18n.placeOrder;
					errEl.textContent = pingcStore.i18n.networkError;
					errEl.removeAttribute('hidden');
				});
		});
	}

	// Copy summary fallback
	var copyBtn = document.getElementById('pingc-confirm-copy-btn');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			var txt = document.getElementById('pingc-confirm-summary').textContent;
			if (navigator.clipboard && txt) {
				navigator.clipboard.writeText(txt).then(function () {
					document.getElementById('pingc-copy-feedback').textContent = pingcStore.i18n.copied;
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
		if (!grid) {
			return;
		}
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
	if (searchInput) {
		searchInput.addEventListener('input', applyFilters);
	}
	if (sortSelect) {
		sortSelect.addEventListener('change', applyFilters);
	}

	// Elementor Widgets & Loop Grid scoped initialization (zero ID collisions)
	function initElementorScopes(root) {
		var scope = root || document;

		// Standalone / widget Cart Drawer triggers
		scope.querySelectorAll('.pingc-js-open-cart').forEach(function (btn) {
			if (btn.getAttribute('data-pingc-bound')) { return; }
			btn.setAttribute('data-pingc-bound', '1');
			btn.addEventListener('click', function () {
				var drw = document.getElementById('pingc-cart-drawer');
				if (drw) { drw.removeAttribute('hidden'); }
			});
		});

		// Scoped gallery thumbnail switchers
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

		// Scoped Add to Cart / Variations / Qty widgets (Single & Loop Grid safe)
		scope.querySelectorAll('.pingc-js-product-scope').forEach(function (wrap) {
			if (wrap.getAttribute('data-pingc-bound')) { return; }
			wrap.setAttribute('data-pingc-bound', '1');

			var pid = wrap.getAttribute('data-product-id') || '';
			var loopCard = wrap.closest('.e-loop-item, .pingc-el-single-tpl, .elementor-location-single') || wrap;
			var priceEl = pid ? loopCard.querySelector('.pingc-js-price') : wrap.querySelector('.pingc-js-price');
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
					wrap.querySelectorAll('.pingc-var-pills').forEach(function (g) {
						var act = g.querySelector('.pingc-var-pill.is-active');
						if (act && act.getAttribute('data-label')) {
							labels.push(act.getAttribute('data-label'));
						}
					});
					var lbl = labels.join(' / ');
					var prc = pill.getAttribute('data-price') || '0';
					if (priceEl) { priceEl.textContent = fmt(prc); }
					[addBtn, buyBtn].forEach(function (b) {
						if (b) {
							b.setAttribute('data-var', lbl);
							b.setAttribute('data-price', prc);
						}
					});
				});
			});

			var scopedAdd = function (btn, openCheckout) {
				var itemPid = parseInt(btn.getAttribute('data-id'), 10);
				var title = btn.getAttribute('data-title');
				var price = Number(btn.getAttribute('data-price'));
				var variation = btn.getAttribute('data-var') || '';
				var thumb = btn.getAttribute('data-thumb') || '';
				var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value || '1', 10)) : 1;

				var existing = cart.find(function (i) {
					return i.product_id === itemPid && i.variation === variation;
				});
				if (existing) {
					existing.qty += qty;
					if (thumb && !existing.thumb) { existing.thumb = thumb; }
				} else {
					cart.push({ product_id: itemPid, title: title, variation: variation, price: price, thumb: thumb, qty: qty });
				}
				saveCart();

				if (openCheckout) {
					var cm = document.getElementById('pingc-checkout-modal');
					if (cm) {
						document.getElementById('pingc-checkout-form-wrap').removeAttribute('hidden');
						document.getElementById('pingc-confirmation-wrap').setAttribute('hidden', 'hidden');
						updateCheckoutTotal();
						cm.removeAttribute('hidden');
					}
				} else {
					var dr = document.getElementById('pingc-cart-drawer');
					if (dr) { dr.removeAttribute('hidden'); }
				}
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

	// Wishlist (localStorage), Live Search Dropdown & Product Reviews
	var WISHLIST_KEY = 'pingc_wishlist_v1';
	var wishlist = [];
	try {
		wishlist = JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]');
		if (!Array.isArray(wishlist)) { wishlist = []; }
	} catch (e) { wishlist = []; }

	function saveWishlist() {
		localStorage.setItem(WISHLIST_KEY, JSON.stringify(wishlist));
		renderWishlist();
	}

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
			moveBtn.textContent = (pingcStore.i18n && pingcStore.i18n.moveToCart) || 'Move to Cart';
			moveBtn.addEventListener('click', function () {
				var existing = cart.find(function (c) { return c.product_id === item.id && !c.variation; });
				if (existing) { existing.qty += 1; } else {
					cart.push({ product_id: item.id, title: item.title, variation: '', price: Number(item.price), thumb: item.thumb || '', qty: 1 });
				}
				wishlist.splice(idx, 1);
				saveCart();
				saveWishlist();
				var wdr = document.getElementById('pingc-wishlist-drawer');
				var cdr = document.getElementById('pingc-cart-drawer');
				if (wdr) { wdr.setAttribute('hidden', 'hidden'); }
				if (cdr) { cdr.removeAttribute('hidden'); }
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

		// Wishlist toggle buttons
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
					});
				}
				saveWishlist();
			});
		});

		// Wishlist drawer triggers
		scope.querySelectorAll('.pingc-js-open-wishlist').forEach(function (btn) {
			if (btn.getAttribute('data-pingc-wl-open')) { return; }
			btn.setAttribute('data-pingc-wl-open', '1');
			btn.addEventListener('click', function () {
				var dr = document.getElementById('pingc-wishlist-drawer');
				if (dr) { dr.removeAttribute('hidden'); }
			});
		});

		// Debounced Live Search dropdown
		scope.querySelectorAll('.pingc-js-live-search').forEach(function (input) {
			if (input.getAttribute('data-pingc-ls-bound')) { return; }
			input.setAttribute('data-pingc-ls-bound', '1');
			var wrap = input.closest('.pingc-search-wrap');
			var dropdown = wrap ? wrap.querySelector('.pingc-search-dropdown') : null;
			if (!dropdown) { return; }
			var limit = wrap.getAttribute('data-limit') || '6';
			var timer = null;

			input.addEventListener('input', function () {
				var q = input.value.trim();
				if (timer) { clearTimeout(timer); }
				if (q.length < 2) {
					dropdown.setAttribute('hidden', 'hidden');
					dropdown.textContent = '';
					return;
				}
				timer = setTimeout(function () {
					fetch(pingcStore.restUrl + '/search?q=' + encodeURIComponent(q) + '&limit=' + encodeURIComponent(limit))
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
						});
				}, 250);
			});

			document.addEventListener('click', function (e) {
				if (!wrap.contains(e.target)) {
					dropdown.setAttribute('hidden', 'hidden');
				}
			});
		});

		// Interactive Star Picker & Review Form submission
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
			if (fileInput && previewsEl) {
				fileInput.addEventListener('change', function () {
					previewsEl.textContent = '';
					var selected = Array.prototype.slice.call(fileInput.files || []).slice(0, 3);
					if (selected.length === 0) {
						previewsEl.setAttribute('hidden', 'hidden');
						return;
					}
					selected.forEach(function (file) {
						var im = document.createElement('img');
						im.src = URL.createObjectURL(file);
						im.alt = '';
						previewsEl.appendChild(im);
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

	['pingc-wishlist-close', 'pingc-wishlist-close-bg'].forEach(function (id) {
		var el = document.getElementById(id);
		var wdr = document.getElementById('pingc-wishlist-drawer');
		if (el && wdr) {
			el.addEventListener('click', function () { wdr.setAttribute('hidden', 'hidden'); });
		}
	});

	initElementorScopes(document);

	// Re-bind inside Elementor Editor preview & after Loop Grid AJAX updates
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

	renderCart();
})();
