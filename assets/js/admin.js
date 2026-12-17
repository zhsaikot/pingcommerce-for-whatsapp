(function () {
	'use strict';

	// Product Gallery Media Uploader (wp.media)
	var galleryBtn = document.getElementById('pingc-gallery-upload');
	var galleryInput = document.getElementById('pingc_gallery');
	var galleryThumbs = document.getElementById('pingc-gallery-thumbs');
	if (galleryBtn && galleryInput && galleryThumbs && typeof wp !== 'undefined' && wp.media) {
		var syncGalleryIds = function () {
			var ids = [];
			galleryThumbs.querySelectorAll('.pingc-gallery-item').forEach(function (el) {
				var id = el.getAttribute('data-id');
				if (id) {
					ids.push(id);
				}
			});
			galleryInput.value = ids.join(',');
		};

		galleryThumbs.addEventListener('click', function (e) {
			if (e.target && e.target.classList.contains('pingc-gallery-remove')) {
				var item = e.target.closest('.pingc-gallery-item');
				if (item) {
					item.remove();
					syncGalleryIds();
				}
			}
		});

		var mediaFrame;
		galleryBtn.addEventListener('click', function (e) {
			e.preventDefault();
			if (mediaFrame) {
				mediaFrame.open();
				return;
			}
			mediaFrame = wp.media({
				title: (typeof pingcAdmin !== 'undefined' && pingcAdmin.i18n.mediaTitle) || 'Select Product Gallery Images',
				button: { text: (typeof pingcAdmin !== 'undefined' && pingcAdmin.i18n.mediaBtn) || 'Add to Gallery' },
				multiple: true,
				library: { type: 'image' },
			});
			mediaFrame.on('select', function () {
				var selection = mediaFrame.state().get('selection');
				selection.each(function (attachment) {
					var data = attachment.toJSON();
					if (!data || !data.id) {
						return;
					}
					if (galleryThumbs.querySelector('[data-id="' + data.id + '"]')) {
						return;
					}
					var wrap = document.createElement('div');
					wrap.className = 'pingc-gallery-item';
					wrap.setAttribute('data-id', String(data.id));

					var img = document.createElement('img');
					img.src = (data.sizes && data.sizes.thumbnail) ? data.sizes.thumbnail.url : data.url;
					img.alt = '';

					var rm = document.createElement('button');
					rm.type = 'button';
					rm.className = 'pingc-gallery-remove';
					rm.textContent = '×';

					wrap.appendChild(img);
					wrap.appendChild(rm);
					galleryThumbs.appendChild(wrap);
				});
				syncGalleryIds();
			});
			mediaFrame.open();
		});
	}

	// Visual Variation Repeater
	var addVarBtn = document.getElementById('pingc-add-variation');
	var varRows = document.getElementById('pingc-var-rows');
	var varEmpty = document.getElementById('pingc-var-empty');
	var varTpl = document.getElementById('pingc-variation-row-tpl');
	if (addVarBtn && varRows && varTpl) {
		var toggleVarEmpty = function () {
			if (!varEmpty) {
				return;
			}
			var hasRows = varRows.querySelectorAll('.pingc-var-row').length > 0;
			if (hasRows) {
				varEmpty.setAttribute('hidden', 'hidden');
			} else {
				varEmpty.removeAttribute('hidden');
			}
		};

		addVarBtn.addEventListener('click', function () {
			var clone = varTpl.content.cloneNode(true);
			varRows.appendChild(clone);
			toggleVarEmpty();
			var rows = varRows.querySelectorAll('.pingc-var-row');
			var lastRow = rows[rows.length - 1];
			var labelInput = lastRow ? lastRow.querySelector('input[name="pingc_var_label[]"]') : null;
			if (labelInput) {
				labelInput.focus();
			}
		});

		varRows.addEventListener('change', function (e) {
			if (e.target && e.target.classList.contains('pingc-var-type')) {
				var row = e.target.closest('.pingc-var-row');
				var colorInput = row ? row.querySelector('.pingc-var-color') : null;
				if (colorInput) {
					if (e.target.value === 'Color') {
						colorInput.removeAttribute('hidden');
					} else {
						colorInput.setAttribute('hidden', 'hidden');
					}
				}
			}
		});

		varRows.addEventListener('click', function (e) {
			if (e.target && e.target.classList.contains('pingc-var-remove')) {
				var row = e.target.closest('.pingc-var-row');
				if (row) {
					row.remove();
					toggleVarEmpty();
				}
			}
		});
	}

	// Appearance Custom Dashboard Logo Picker
	var logoUploadBtn = document.getElementById('pingc-logo-upload');
	var logoResetBtn = document.getElementById('pingc-logo-reset');
	var logoUrlInput = document.getElementById('dashboard_logo_url');
	if (logoUploadBtn && logoUrlInput && typeof wp !== 'undefined' && wp.media) {
		var logoFrame;
		logoUploadBtn.addEventListener('click', function (e) {
			e.preventDefault();
			if (logoFrame) {
				logoFrame.open();
				return;
			}
			logoFrame = wp.media({
				title: (typeof pingcAdmin !== 'undefined' && pingcAdmin.i18n.logoTitle) || 'Select Dashboard Logo',
				button: { text: (typeof pingcAdmin !== 'undefined' && pingcAdmin.i18n.logoBtn) || 'Use Logo' },
				multiple: false,
				library: { type: 'image' },
			});
			logoFrame.on('select', function () {
				var att = logoFrame.state().get('selection').first();
				var data = att ? att.toJSON() : null;
				if (data && data.url) {
					logoUrlInput.value = data.url;
				}
			});
			logoFrame.open();
		});
	}
	if (logoResetBtn && logoUrlInput) {
		logoResetBtn.addEventListener('click', function () {
			logoUrlInput.value = '';
		});
	}

	// Coupon Repeater in Settings
	var addCouponBtn = document.getElementById('pingc-add-coupon');
	var couponRows = document.getElementById('pingc-coupon-rows');
	var couponTpl = document.getElementById('pingc-coupon-tpl');
	if (addCouponBtn && couponRows && couponTpl) {
		addCouponBtn.addEventListener('click', function () {
			couponRows.appendChild(couponTpl.content.cloneNode(true));
		});
		couponRows.addEventListener('click', function (e) {
			if (e.target && e.target.classList.contains('pingc-coupon-rm')) {
				var row = e.target.closest('.pingc-var-row');
				if (row) { row.remove(); }
			}
		});
	}

	if (typeof pingcAdmin === 'undefined') {
		return;
	}

	var demoBtn = document.getElementById('pingc-demo-import-btn');
	var demoMsg = document.getElementById('pingc-demo-msg');
	if (demoBtn) {
		demoBtn.addEventListener('click', function () {
			demoBtn.disabled = true;
			if (demoMsg) {
				demoMsg.textContent = pingcAdmin.i18n.importing;
			}
			fetch(pingcAdmin.restUrl + '/demo-import', {
				method: 'POST',
				headers: {
					'X-WP-Nonce': pingcAdmin.nonce,
					'Content-Type': 'application/json',
				},
			})
				.then(function (r) { return r.json(); })
				.then(function (data) {
					if (demoMsg) {
						demoMsg.textContent = data.message || 'Done';
					}
					demoBtn.disabled = false;
				})
				.catch(function () {
					if (demoMsg) {
						demoMsg.textContent = pingcAdmin.i18n.error;
					}
					demoBtn.disabled = false;
				});
		});
	}

	var modal = document.getElementById('pingc-order-modal');
	if (!modal) {
		return;
	}

	var modalBody = document.getElementById('pingc-modal-body');
	var modalTitle = document.getElementById('pingc-modal-title');
	var statusSelect = document.getElementById('pingc-modal-status');
	var saveStatusBtn = document.getElementById('pingc-modal-save-status');
	var waReplyBtn = document.getElementById('pingc-modal-wa-reply');
	var printBtn = document.getElementById('pingc-modal-print');
	var currentOrderId = 0;

	function closeModal() {
		modal.setAttribute('hidden', 'hidden');
	}

	modal.querySelectorAll('.pingc-modal__close, .pingc-modal__backdrop').forEach(function (el) {
		el.addEventListener('click', closeModal);
	});

	document.querySelectorAll('.pingc-view-order').forEach(function (btn) {
		btn.addEventListener('click', function () {
			currentOrderId = parseInt(btn.getAttribute('data-order-id'), 10);
			modal.removeAttribute('hidden');
			modalBody.textContent = pingcAdmin.i18n.loading || 'Loading...';

			fetch(pingcAdmin.restUrl + '/orders/' + currentOrderId, {
				headers: { 'X-WP-Nonce': pingcAdmin.nonce },
			})
				.then(function (r) { return r.json(); })
				.then(function (order) {
					modalTitle.textContent = 'Order #' + order.order_number;
					statusSelect.value = order.status;
					waReplyBtn.href = order.reply_wa_url;
					printBtn.href = pingcAdmin.i18n.invoiceBase + order.id;

					modalBody.textContent = '';
					var info = document.createElement('p');
					info.textContent = order.customer_name + ' · ' + order.phone + ' · ' + order.address;
					modalBody.appendChild(info);

					var meta = document.createElement('p');
					meta.textContent = order.delivery_label + ' (' + order.delivery_fmt + ') · ' + order.payment_method.toUpperCase() + (order.trxid ? ' · TrxID: ' + order.trxid : '');
					modalBody.appendChild(meta);

					var list = document.createElement('ul');
					list.className = 'pingc-modal-items';
					(order.items || []).forEach(function (it) {
						var li = document.createElement('li');
						li.className = 'pingc-order-prod';
						if (it.thumb_url) {
							var img = document.createElement('img');
							img.src = it.thumb_url;
							img.alt = '';
							img.className = 'pingc-order-thumb';
							li.appendChild(img);
						}
						var span = document.createElement('span');
						span.textContent = it.qty + 'x ' + it.product_name + (it.variation ? ' (' + it.variation + ')' : '') + ' — ' + it.line_total_fmt;
						li.appendChild(span);
						list.appendChild(li);
					});
					modalBody.appendChild(list);

					var totalP = document.createElement('p');
					var strong = document.createElement('strong');
					strong.textContent = 'Total: ' + order.total_fmt;
					totalP.appendChild(strong);
					modalBody.appendChild(totalP);
				});
		});
	});

	// Manual Order Entry Modal
	var manualModal = document.getElementById('pingc-manual-order-modal');
	var openManualBtn = document.getElementById('pingc-open-manual-order');
	var manualForm = document.getElementById('pingc-manual-order-form');
	var manualItems = document.getElementById('pingc-manual-items');
	var manualItemTpl = document.getElementById('pingc-manual-item-tpl');
	var addManualItemBtn = document.getElementById('pingc-manual-add-item');
	var manualDeliverySel = document.getElementById('pingc_m_delivery');
	var manualTotalEl = document.getElementById('pingc-manual-total-val');
	var manualErrEl = document.getElementById('pingc-manual-error');

	if (manualModal && openManualBtn && manualForm && manualItems && manualItemTpl) {
		var closeManualModal = function () {
			manualModal.setAttribute('hidden', 'hidden');
		};

		var updateManualTotal = function () {
			var subtotal = 0;
			manualItems.querySelectorAll('.pingc-manual-item-row').forEach(function (row) {
				var prodSel = row.querySelector('.pingc-m-prod');
				var varSel = row.querySelector('.pingc-m-var');
				var qtyInput = row.querySelector('.pingc-m-qty');
				if (!prodSel || !prodSel.value) {
					return;
				}
				var prodOpt = prodSel.options[prodSel.selectedIndex];
				var unitPrice = Number((prodOpt && prodOpt.getAttribute('data-price')) || 0);
				if (varSel && !varSel.hidden && varSel.selectedIndex >= 0) {
					var vOpt = varSel.options[varSel.selectedIndex];
					if (vOpt && vOpt.getAttribute('data-price')) {
						unitPrice = Number(vOpt.getAttribute('data-price'));
					}
				}
				var qty = Math.max(1, parseInt((qtyInput && qtyInput.value) || '1', 10));
				subtotal += unitPrice * qty;
			});
			var delOpt = manualDeliverySel ? manualDeliverySel.options[manualDeliverySel.selectedIndex] : null;
			var fee = Number((delOpt && delOpt.getAttribute('data-fee')) || 0);
			if (manualTotalEl) {
				manualTotalEl.textContent = (subtotal + fee).toLocaleString();
			}
		};

		var addManualRow = function () {
			manualItems.appendChild(manualItemTpl.content.cloneNode(true));
			updateManualTotal();
		};

		openManualBtn.addEventListener('click', function () {
			if (manualItems.querySelectorAll('.pingc-manual-item-row').length === 0) {
				addManualRow();
			}
			if (manualErrEl) {
				manualErrEl.setAttribute('hidden', 'hidden');
			}
			manualModal.removeAttribute('hidden');
		});

		manualModal.querySelectorAll('.pingc-modal__close, .pingc-modal__backdrop, .pingc-manual-cancel').forEach(function (el) {
			el.addEventListener('click', closeManualModal);
		});

		if (addManualItemBtn) {
			addManualItemBtn.addEventListener('click', addManualRow);
		}
		if (manualDeliverySel) {
			manualDeliverySel.addEventListener('change', updateManualTotal);
		}

		manualItems.addEventListener('change', function (e) {
			if (e.target && e.target.classList.contains('pingc-m-prod')) {
				var row = e.target.closest('.pingc-manual-item-row');
				var varSel = row ? row.querySelector('.pingc-m-var') : null;
				var opt = e.target.options[e.target.selectedIndex];
				if (varSel) {
					varSel.textContent = '';
					var rawVars = opt ? opt.getAttribute('data-vars') : '';
					var parsed = [];
					if (rawVars) {
						try { parsed = JSON.parse(rawVars); } catch (err) { parsed = []; }
					}
					if (Array.isArray(parsed) && parsed.length > 0) {
						parsed.forEach(function (v) {
							var o = document.createElement('option');
							o.value = v.label || '';
							o.setAttribute('data-price', String(v.price || 0));
							o.textContent = (v.label || '') + ' (' + v.price + ')';
							varSel.appendChild(o);
						});
						varSel.removeAttribute('hidden');
					} else {
						varSel.setAttribute('hidden', 'hidden');
					}
				}
			}
			updateManualTotal();
		});

		manualItems.addEventListener('input', updateManualTotal);
		manualItems.addEventListener('click', function (e) {
			if (e.target && e.target.classList.contains('pingc-manual-rm-item')) {
				var row = e.target.closest('.pingc-manual-item-row');
				if (row && manualItems.querySelectorAll('.pingc-manual-item-row').length > 1) {
					row.remove();
					updateManualTotal();
				}
			}
		});

		manualForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var submitBtn = document.getElementById('pingc-manual-submit');
			if (manualErrEl) {
				manualErrEl.setAttribute('hidden', 'hidden');
			}

			var items = [];
			manualItems.querySelectorAll('.pingc-manual-item-row').forEach(function (row) {
				var prodSel = row.querySelector('.pingc-m-prod');
				var varSel = row.querySelector('.pingc-m-var');
				var qtyInput = row.querySelector('.pingc-m-qty');
				if (prodSel && prodSel.value) {
					items.push({
						product_id: parseInt(prodSel.value, 10),
						variation: (varSel && !varSel.hidden) ? varSel.value : '',
						qty: Math.max(1, parseInt((qtyInput && qtyInput.value) || '1', 10)),
					});
				}
			});

			if (items.length === 0) {
				if (manualErrEl) {
					manualErrEl.textContent = pingcAdmin.i18n.selectProduct || 'Please select at least one product.';
					manualErrEl.removeAttribute('hidden');
				}
				return;
			}

			var fd = new FormData(manualForm);
			if (submitBtn) {
				submitBtn.disabled = true;
			}

			fetch(pingcAdmin.restUrl + '/admin/orders', {
				method: 'POST',
				headers: {
					'X-WP-Nonce': pingcAdmin.nonce,
					'Content-Type': 'application/json',
				},
				body: JSON.stringify({
					customer_name: fd.get('customer_name'),
					phone: fd.get('phone'),
					address: fd.get('address'),
					delivery_method: fd.get('delivery_method'),
					payment_method: fd.get('payment_method'),
					status: fd.get('status'),
					trxid: fd.get('trxid'),
					order_note: fd.get('order_note'),
					items: items,
				}),
			})
				.then(function (r) {
					return r.json().then(function (d) { return { ok: r.ok, data: d }; });
				})
				.then(function (res) {
					if (submitBtn) {
						submitBtn.disabled = false;
					}
					if (!res.ok) {
						if (manualErrEl) {
							manualErrEl.textContent = (res.data && res.data.message) ? res.data.message : pingcAdmin.i18n.error;
							manualErrEl.removeAttribute('hidden');
						}
						return;
					}
					window.location.reload();
				})
				.catch(function () {
					if (submitBtn) {
						submitBtn.disabled = false;
					}
					if (manualErrEl) {
						manualErrEl.textContent = pingcAdmin.i18n.error;
						manualErrEl.removeAttribute('hidden');
					}
				});
		});
	}

	// Click toggle for "+N more" order items popover
	document.addEventListener('click', function (e) {
		var btn = e.target && e.target.closest ? e.target.closest('.pingc-more-items-btn') : null;
		if (btn) {
			e.stopPropagation();
			var wrap = btn.closest('.pingc-more-wrap');
			if (wrap) {
				var wasOpen = wrap.classList.contains('is-open');
				document.querySelectorAll('.pingc-more-wrap.is-open').forEach(function (el) { el.classList.remove('is-open'); });
				if (!wasOpen) {
					wrap.classList.add('is-open');
				}
			}
			return;
		}
		if (!e.target.closest || !e.target.closest('.pingc-more-wrap')) {
			document.querySelectorAll('.pingc-more-wrap.is-open').forEach(function (el) { el.classList.remove('is-open'); });
		}
	});

	// Inline Status Dropdown in Orders Table
	document.querySelectorAll('.pingc-status-select').forEach(function (sel) {
		sel.addEventListener('change', function () {
			var oid = parseInt(sel.getAttribute('data-order-id'), 10);
			var newStatus = sel.value;
			if (!oid) {
				return;
			}
			sel.disabled = true;
			fetch(pingcAdmin.restUrl + '/orders/' + oid + '/status', {
				method: 'POST',
				headers: {
					'X-WP-Nonce': pingcAdmin.nonce,
					'Content-Type': 'application/json',
				},
				body: JSON.stringify({ status: newStatus }),
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					sel.disabled = false;
					if (res.success) {
						sel.className = 'pingc-status-select pingc-status-select--' + newStatus;
					}
				})
				.catch(function () {
					sel.disabled = false;
				});
		});
	});

	if (saveStatusBtn) {
		saveStatusBtn.addEventListener('click', function () {
			if (!currentOrderId) {
				return;
			}
			var newStatus = statusSelect.value;
			fetch(pingcAdmin.restUrl + '/orders/' + currentOrderId + '/status', {
				method: 'POST',
				headers: {
					'X-WP-Nonce': pingcAdmin.nonce,
					'Content-Type': 'application/json',
				},
				body: JSON.stringify({ status: newStatus }),
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res.success) {
						var rowSel = document.querySelector('.pingc-status-select[data-order-id="' + currentOrderId + '"]');
						if (rowSel) {
							rowSel.value = newStatus;
							rowSel.className = 'pingc-status-select pingc-status-select--' + newStatus;
						}
						closeModal();
					}
				});
		});
	}

	var deleteOrderBtn = document.getElementById('pingc-modal-delete');
	if (deleteOrderBtn) {
		deleteOrderBtn.addEventListener('click', function () {
			if (!currentOrderId || !window.confirm(pingcAdmin.i18n.confirmDeleteOrder || 'Delete this order permanently?')) {
				return;
			}
			deleteOrderBtn.disabled = true;
			fetch(pingcAdmin.restUrl + '/orders/' + currentOrderId, {
				method: 'DELETE',
				headers: { 'X-WP-Nonce': pingcAdmin.nonce },
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					deleteOrderBtn.disabled = false;
					if (res && res.deleted) {
						var row = document.querySelector('[data-order-row="' + currentOrderId + '"]');
						if (row) { row.remove(); }
						closeModal();
					}
				})
				.catch(function () {
					deleteOrderBtn.disabled = false;
				});
		});
	}
})();
