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
				title: 'Select Product Gallery Images',
				button: { text: 'Add to Gallery' },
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
			modalBody.textContent = 'Loading...';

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
					(order.items || []).forEach(function (it) {
						var li = document.createElement('li');
						li.textContent = it.qty + 'x ' + it.product_name + (it.variation ? ' (' + it.variation + ')' : '') + ' — ' + it.line_total_fmt;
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
						var badge = document.querySelector('[data-row-badge="' + currentOrderId + '"]');
						if (badge) {
							badge.className = 'pingc-badge pingc-badge--' + newStatus;
							badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
						}
						closeModal();
					}
				});
		});
	}
})();
