(function ($) {
	'use strict';

	function updateCounter($el) {
		var limit = parseInt($el.data('limit'), 10) || 155;
		var val = $el.val() || '';
		var len = val.length;
		var $counter = $el.closest('td, .awe-field').find('.awe-char-count');

		if ($counter.length) {
			$counter.text(len + ' / ' + limit);
			$counter.removeClass('is-warn is-over');
			if (len > limit) {
				$counter.addClass('is-over');
			} else if (len > Math.round(limit * 0.85)) {
				$counter.addClass('is-warn');
			}
		}

		var previewSel = $el.data('preview');
		if (previewSel) {
			var $preview = $(previewSel);
			if ($preview.length) {
				var fallback = $preview.data('fallback') || '';
				$preview.text(val.trim() !== '' ? val : fallback);
			}
		}
	}

	$(function () {
		// Settings tabs switching without nested forms.
		$('.awe-seo-tabs .nav-tab').on('click', function (e) {
			e.preventDefault();
			var tab = $(this).data('awe-tab');
			$('.awe-seo-tabs .nav-tab').removeClass('nav-tab-active');
			$(this).addClass('nav-tab-active');
			$('.awe-seo-panel').removeClass('is-active');
			$('#awe-tab-' + tab).addClass('is-active');

			if (tab === 'redirects') {
				$('.awe-seo-submit-row').addClass('is-hidden');
			} else {
				$('.awe-seo-submit-row').removeClass('is-hidden');
			}

			if (window.history && window.history.replaceState) {
				var url = new URL(window.location.href);
				url.searchParams.set('tab', tab);
				url.searchParams.delete('redirects_saved');
				window.history.replaceState({}, '', url.toString());
			}
		});

		// Live SERP preview & character counter.
		$('.awe-count-input').each(function () {
			updateCounter($(this));
		}).on('input change', function () {
			updateCounter($(this));
		});

		// WP Media picker for OG Image & Schema Logo.
		$(document).on('click', '.awe-media-upload', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) {
				return;
			}
			var target = $(this).data('target');
			var $input = $(target);
			var frame = wp.media({
				title: (window.aweSeoAdmin && window.aweSeoAdmin.mediaTitle) || 'Select Image',
				button: { text: (window.aweSeoAdmin && window.aweSeoAdmin.mediaButton) || 'Use Image' },
				multiple: false,
				library: { type: 'image' }
			});
			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (attachment && attachment.url && $input.length) {
					$input.val(attachment.url).trigger('change');
				}
			});
			frame.open();
		});

		// Dynamic redirect rule rows.
		$('#awe-add-redirect').on('click', function () {
			var row = '<tr class="awe-redirect-row">' +
				'<td><input type="text" name="awe_redirects[from][]" class="regular-text code" placeholder="/old-slug" /></td>' +
				'<td><input type="text" name="awe_redirects[to][]" class="regular-text code" placeholder="/new-slug" /></td>' +
				'<td><select name="awe_redirects[code][]"><option value="301">301 (Permanent)</option><option value="302">302 (Temporary)</option></select></td>' +
				'<td><button type="button" class="button awe-remove-redirect">&times;</button></td>' +
				'</tr>';
			$('#awe-redirects-table tbody').append(row);
		});

		$(document).on('click', '.awe-remove-redirect', function () {
			var $tbody = $('#awe-redirects-table tbody');
			if ($tbody.find('tr').length > 1) {
				$(this).closest('tr').remove();
			} else {
				$(this).closest('tr').find('input').val('');
			}
		});
	});
})(jQuery);
