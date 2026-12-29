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

			if (tab === 'redirects' || tab === 'ai' || tab === 'import') {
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

		// Zero-API-Key AI Auto-SEO & Live Health Score Workflow.
		var latestAuditJson = null;
		var activePreviewPayload = null;

		function renderHealthCard(health) {
			if (!health || typeof health.score === 'undefined') {
				return;
			}
			var score = Math.max(0, Math.min(100, parseInt(health.score, 10) || 0));
			var grade = String(health.grade || '');
			var cls = score >= 90 ? 'is-excellent' : (score >= 70 ? 'is-good' : 'is-poor');

			$('#awe-health-score-pill')
				.removeClass('is-excellent is-good is-poor')
				.addClass(cls)
				.text(score + '/100 · ' + grade);

			$('#awe-health-bar-fill')
				.removeClass('is-excellent is-good is-poor')
				.addClass(cls)
				.css('width', score + '%');

			var $list = $('#awe-health-list').empty();
			if (Array.isArray(health.checks)) {
				$.each(health.checks, function (_, chk) {
					var st = (chk.status === 'pass' || chk.status === 'warn' || chk.status === 'fail') ? chk.status : 'warn';
					var $li = $('<li/>').addClass('awe-health-item is-' + st);
					var $top = $('<span/>').addClass('awe-health-item-top');
					$top.append($('<strong/>').text(String(chk.label || '')));
					$top.append($('<span/>').addClass('awe-health-pts').text(String(chk.points || 0) + '/' + String(chk.max || 0)));
					$li.append($top);
					$li.append($('<span/>').addClass('awe-health-detail').text(String(chk.detail || '')));
					$list.append($li);
				});
			}
		}

		$('#awe-health-refresh-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var $btn = $(this);
			$btn.prop('disabled', true);

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_health_check',
				nonce: aweSeoAdmin.aiNonce
			}).done(function (res) {
				if (res && res.success && res.data) {
					renderHealthCard(res.data);
				}
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});

		function showAiStatus(msg, isError) {
			var $st = $('#awe-ai-status');
			$st.removeClass('is-hidden is-success is-error')
				.addClass(isError ? 'is-error' : 'is-success')
				.text(msg);
		}

		function parseClientAiJson(raw) {
			var trimmed = $.trim(raw || '');
			if (!trimmed) {
				return { error: 'Please paste the JSON returned by your AI assistant.' };
			}
			var clean = trimmed
				.replace(/^\s*```(?:json)?\s*/i, '')
				.replace(/\s*```\s*$/, '');
			try {
				var obj = JSON.parse(clean);
				if (!obj || typeof obj !== 'object') {
					return { error: 'JSON root must be an object with "site_settings", "posts", and/or "images".' };
				}
				var siteSettings = (obj.site_settings && typeof obj.site_settings === 'object' && !Array.isArray(obj.site_settings)) ? obj.site_settings : null;
				var posts = Array.isArray(obj.posts) ? obj.posts : [];
				var images = Array.isArray(obj.images) ? obj.images : [];
				if (!siteSettings && !posts.length && !images.length) {
					return { error: 'No "site_settings", "posts", or "images" entries found in the JSON.' };
				}
				return { siteSettings: siteSettings, posts: posts, images: images };
			} catch (err) {
				return { error: 'Invalid JSON syntax: ' + err.message };
			}
		}

		$('#awe-ai-scan-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var $btn = $(this);
			var scope = $('input[name="awe_ai_scope"]:checked').val() || 'missing';
			$btn.prop('disabled', true);
			$('#awe-ai-copy-msg').text('');

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_ai_scan',
				nonce: aweSeoAdmin.aiNonce,
				scope: scope
			}).done(function (res) {
				if (!res || !res.success || !res.data) {
					showAiStatus('Scan failed. Please reload and try again.', true);
					return;
				}
				var st = res.data.stats || {};
				latestAuditJson = res.data.audit || {};
				$('#awe-ai-stats').removeClass('is-hidden').text(
					'Posts/CPTs scanned: ' + (st.total_posts || 0) + ' (missing SEO: ' + (st.missing_posts || 0) + ', queued: ' + (st.queued_posts || 0) + ')  |  ' +
					'Images scanned: ' + (st.total_images || 0) + ' (missing alt: ' + (st.missing_images || 0) + ', queued: ' + (st.queued_images || 0) + ')'
				);
				$('#awe-ai-prompt-box').val(res.data.prompt || '');
				$('#awe-ai-prompt-wrap').removeClass('is-hidden');
			}).fail(function (xhr) {
				var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Scan request failed.';
				showAiStatus(msg, true);
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});

		$('#awe-ai-copy-btn').on('click', function () {
			var text = $('#awe-ai-prompt-box').val() || '';
			if (!text) {
				return;
			}
			function markCopied() {
				$('#awe-ai-copy-msg').text('Copied! Now paste into Antigravity, ChatGPT, Gemini, or Muse AI.');
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(markCopied).catch(function () {
					$('#awe-ai-prompt-box').trigger('focus').trigger('select');
					document.execCommand('copy');
					markCopied();
				});
			} else {
				$('#awe-ai-prompt-box').trigger('focus').trigger('select');
				document.execCommand('copy');
				markCopied();
			}
		});

		$('#awe-ai-download-btn').on('click', function () {
			if (!latestAuditJson) {
				return;
			}
			var blob = new Blob([JSON.stringify(latestAuditJson, null, 2)], { type: 'application/json' });
			var url = URL.createObjectURL(blob);
			var a = document.createElement('a');
			a.href = url;
			a.download = 'awe-seo-audit.json';
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
			URL.revokeObjectURL(url);
		});

		function renderBatchHistory(items) {
			var $empty = $('#awe-history-empty');
			var $list = $('#awe-history-list').empty();
			if (!Array.isArray(items) || !items.length) {
				$list.addClass('is-hidden');
				$empty.removeClass('is-hidden');
				return;
			}
			$.each(items, function (_, entry) {
				var sum = entry.summary || {};
				var rolled = !!entry.rolled_back;
				var parts = [
					(sum.settings || 0) + ' setting(s)',
					(sum.posts || 0) + ' post(s)',
					(sum.images || 0) + ' image(s)'
				];
				if (sum.decorative) {
					parts.push(sum.decorative + ' decorative');
				}

				var $li = $('<li/>').addClass('awe-history-item' + (rolled ? ' is-rolled' : ''));
				var $info = $('<div/>').addClass('awe-history-info');
				$info.append($('<strong/>').text(String(entry.created_at || entry.id || '')));
				$info.append($('<span/>').addClass('awe-history-meta').text(parts.join(' · ')));

				var $act = $('<div/>').addClass('awe-history-action');
				if (rolled) {
					$act.append($('<span/>').addClass('awe-history-rolled').text('Rolled Back'));
				} else {
					$act.append(
						$('<button type="button"/>')
							.addClass('button button-small awe-rollback-btn')
							.attr('data-batch-id', String(entry.id || ''))
							.text('Rollback Batch')
					);
				}

				$li.append($info, $act);
				$list.append($li);
			});
			$empty.addClass('is-hidden');
			$list.removeClass('is-hidden');
		}

		function showHistoryStatus(msg, isError) {
			$('#awe-history-status')
				.removeClass('is-hidden is-success is-error')
				.addClass(isError ? 'is-error' : 'is-success')
				.text(msg);
		}

		function countApprovedItems() {
			if (!activePreviewPayload) {
				return 0;
			}
			var total = 0;
			if (Array.isArray(activePreviewPayload.site_settings_rows)) {
				$.each(activePreviewPayload.site_settings_rows, function (_, r) {
					if (r._approved) {
						total++;
					}
				});
			}
			$.each(activePreviewPayload.posts || [], function (_, p) {
				if (p._approved) {
					total++;
				}
			});
			$.each(activePreviewPayload.images || [], function (_, img) {
				if (img._approved) {
					total++;
				}
			});
			return total;
		}

		function updateApplyButtonLabel() {
			var $btn = $('#awe-ai-apply-btn');
			if (!activePreviewPayload) {
				$btn.text('Apply All Changes').prop('disabled', true);
				return;
			}
			var approvedCount = countApprovedItems();
			$btn.text('Apply Approved Changes (' + approvedCount + ')').prop('disabled', approvedCount === 0);
		}

		function buildApprovedPayload() {
			if (!activePreviewPayload) {
				return null;
			}
			var out = {
				posts: [],
				images: []
			};
			var ss = {};
			var hasSs = false;
			$.each(activePreviewPayload.site_settings_rows || [], function (_, r) {
				if (!r._approved) {
					return;
				}
				ss[r.key] = r.value;
				hasSs = true;
			});
			if (hasSs) {
				out.site_settings = ss;
			}
			$.each(activePreviewPayload.posts || [], function (_, p) {
				if (!p._approved) {
					return;
				}
				out.posts.push({
					id: p.id,
					seo_title: p.seo_title,
					seo_description: p.seo_description
				});
			});
			$.each(activePreviewPayload.images || [], function (_, img) {
				if (!img._approved) {
					return;
				}
				out.images.push({
					id: img.id,
					alt_text: img.decorative ? '' : img.alt_text,
					decorative: !!img.decorative
				});
			});
			return out;
		}

		function renderPreviewDiffTable(parsed, diff) {
			var $wrap = $('#awe-ai-preview-wrap').empty();
			diff = diff || { site_settings: {}, posts: {}, images: {} };

			var ssRows = [];
			if (parsed.siteSettings) {
				$.each(parsed.siteSettings, function (key, val) {
					var displayVal = Array.isArray(val) ? val.join(', ') : String(val || '');
					if (!displayVal) {
						return;
					}
					ssRows.push({
						key: String(key),
						value: val,
						display: displayVal,
						_approved: true
					});
				});
			}

			activePreviewPayload = {
				site_settings_rows: ssRows,
				posts: $.map(parsed.posts, function (p) {
					return {
						id: p.id,
						seo_title: String(p.seo_title || ''),
						seo_description: String(p.seo_description || ''),
						_approved: true
					};
				}),
				images: $.map(parsed.images, function (img) {
					var isDec = !!img.decorative;
					return {
						id: img.id,
						alt_text: isDec ? '' : String(img.alt_text || ''),
						decorative: isDec,
						_approved: true
					};
				})
			};

			var $table = $('<table class="widefat striped awe-preview-table"><thead><tr><th style="width:34px;"><input type="checkbox" id="awe-preview-select-all" checked="checked" aria-label="Approve all rows" /></th><th>Item</th><th>Before (Current)</th><th>After (Editable)</th></tr></thead><tbody></tbody></table>');
			var $tbody = $table.find('tbody');

			function syncSelectAll() {
				var $boxes = $tbody.find('.awe-row-approve');
				var checkedCount = $boxes.filter(':checked').length;
				$table.find('#awe-preview-select-all').prop('checked', $boxes.length > 0 && checkedCount === $boxes.length);
			}

			function makeRowCheckbox(record, $tr) {
				var $cb = $('<input type="checkbox" class="awe-row-approve" />').prop('checked', !!record._approved);
				$cb.on('change', function () {
					record._approved = $(this).is(':checked');
					$tr.toggleClass('is-skipped', !record._approved);
					syncSelectAll();
					updateApplyButtonLabel();
				});
				return $('<td/>').append($cb);
			}

			$.each(activePreviewPayload.site_settings_rows, function (_, row) {
				var $tr = $('<tr class="awe-preview-row"/>');
				var curVal = (diff.site_settings && diff.site_settings[row.key]) ? String(diff.site_settings[row.key]) : '';
				var $itemCell = $('<td/>').append(
					$('<strong/>').text('Site Setting'),
					$('<div class="awe-preview-sub"/>').text(row.key)
				);
				var $beforeCell = $('<td class="awe-diff-before"/>').append(
					$('<span class="awe-diff-source"/>').text(curVal ? 'AWE SEO' : 'Empty'),
					$('<div class="awe-diff-text"/>').text(curVal || 'Not set')
				);
				var $afterCell = $('<td/>').text(row.display);

				$tr.append(makeRowCheckbox(row, $tr), $itemCell, $beforeCell, $afterCell);
				$tbody.append($tr);
			});

			$.each(activePreviewPayload.posts, function (_, item) {
				var $tr = $('<tr class="awe-preview-row"/>');
				var info = (diff.posts && diff.posts[String(item.id)]) || {};
				var srcLabel = info.source && info.source !== 'None' ? String(info.source) : 'Empty';
				var curTitle = String(info.current_title || '');
				var curDesc = String(info.current_desc || '');

				var $itemCell = $('<td/>').append(
					$('<strong/>').text('Post #' + String(item.id)),
					$('<div class="awe-preview-sub"/>').text(String(info.post_title || ''))
				);

				var $beforeCell = $('<td class="awe-diff-before"/>').append(
					$('<span class="awe-diff-source' + (srcLabel === 'Yoast SEO' || srcLabel === 'Rank Math' || srcLabel === 'AIOSEO' ? ' is-external' : '') + '"/>').text(srcLabel),
					$('<div class="awe-diff-line"/>').append($('<span class="awe-diff-k"/>').text('T: '), document.createTextNode(curTitle || 'Empty')),
					$('<div class="awe-diff-line"/>').append($('<span class="awe-diff-k"/>').text('D: '), document.createTextNode(curDesc || 'Empty'))
				);

				var $titleInput = $('<input type="text" class="regular-text awe-preview-title-input" />').val(item.seo_title);
				var $titleCnt = $('<span class="awe-preview-len"/>').text(item.seo_title.length + ' chars');
				var $descInput = $('<textarea rows="2" class="regular-text awe-preview-desc-input"></textarea>').val(item.seo_description);
				var $descCnt = $('<span class="awe-preview-len"/>').text(item.seo_description.length + ' chars');

				$titleInput.on('input', function () {
					item.seo_title = String($(this).val() || '');
					$titleCnt.text(item.seo_title.length + ' chars');
				});
				$descInput.on('input', function () {
					item.seo_description = String($(this).val() || '');
					$descCnt.text(item.seo_description.length + ' chars');
				});

				var $afterCell = $('<td class="awe-preview-post-cell"/>').append(
					$('<div class="awe-preview-field-head"/>').append($('<span/>').text('Title'), $titleCnt),
					$titleInput,
					$('<div class="awe-preview-field-head"/>').append($('<span/>').text('Description'), $descCnt),
					$descInput
				);

				$tr.append(makeRowCheckbox(item, $tr), $itemCell, $beforeCell, $afterCell);
				$tbody.append($tr);
			});

			$.each(activePreviewPayload.images, function (_, item) {
				var $tr = $('<tr class="awe-preview-row"/>');
				var info = (diff.images && diff.images[String(item.id)]) || {};
				var curAlt = String(info.current_alt || '');
				var curDec = !!info.current_decorative;

				var $itemCell = $('<td/>').append(
					$('<strong/>').text('Image #' + String(item.id)),
					$('<div class="awe-preview-sub"/>').text(String(info.filename || ''))
				);

				var $beforeCell = $('<td class="awe-diff-before"/>').append(
					$('<span class="awe-diff-source"/>').text(curDec ? 'Decorative' : (curAlt ? 'Current Alt' : 'Empty')),
					$('<div class="awe-diff-text"/>').text(curDec ? 'alt="" (ignored)' : (curAlt || 'No alt text'))
				);

				var $editCell = $('<td/>').addClass('awe-preview-alt-cell');
				var $input = $('<input type="text"/>')
					.addClass('regular-text awe-preview-alt-input')
					.attr('placeholder', item.decorative ? 'Decorative (alt="")' : 'Enter descriptive alt text...')
					.val(item.decorative ? '' : String(item.alt_text || ''))
					.prop('disabled', !!item.decorative);

				var $toggleLabel = $('<label/>').addClass('awe-dec-toggle');
				var $checkbox = $('<input type="checkbox"/>')
					.addClass('awe-preview-dec-checkbox')
					.prop('checked', !!item.decorative);
				$toggleLabel.append($checkbox).append($('<span/>').text('Decorative (alt="")'));

				$input.on('input', function () {
					item.alt_text = String($(this).val() || '');
				});

				$checkbox.on('change', function () {
					var isDec = $(this).is(':checked');
					item.decorative = isDec;
					if (isDec) {
						item.alt_text = '';
						$input.val('').attr('placeholder', 'Decorative (alt="")').prop('disabled', true);
					} else {
						$input.attr('placeholder', 'Enter descriptive alt text...').prop('disabled', false).trigger('focus');
					}
				});

				$editCell.append($input, $toggleLabel);
				$tr.append(makeRowCheckbox(item, $tr), $itemCell, $beforeCell, $editCell);
				$tbody.append($tr);
			});

			$table.find('#awe-preview-select-all').on('change', function () {
				var checked = $(this).is(':checked');
				$.each(activePreviewPayload.site_settings_rows, function (_, r) { r._approved = checked; });
				$.each(activePreviewPayload.posts, function (_, p) { p._approved = checked; });
				$.each(activePreviewPayload.images, function (_, img) { img._approved = checked; });
				$tbody.find('.awe-row-approve').prop('checked', checked);
				$tbody.find('.awe-preview-row').toggleClass('is-skipped', !checked);
				updateApplyButtonLabel();
			});

			$('#awe-preview-empty').addClass('is-hidden');
			$('#awe-preview-count')
				.removeClass('is-hidden')
				.text(ssRows.length + ' setting(s) · ' + activePreviewPayload.posts.length + ' post(s) · ' + activePreviewPayload.images.length + ' image(s)');

			$wrap.append($table).removeClass('is-hidden');
			updateApplyButtonLabel();
			showAiStatus('Before vs. After preview ready: ' + ssRows.length + ' setting(s), ' + activePreviewPayload.posts.length + ' post(s), and ' + activePreviewPayload.images.length + ' image(s). Edit inline or uncheck any row to skip it before applying.', false);

			if (window.innerWidth < 1200) {
				var $card = $('.awe-preview-card');
				if ($card.length) {
					$('html, body').animate({ scrollTop: $card.offset().top - 42 }, 250);
				}
			}
		}

		$('#awe-ai-json-input').on('input', function () {
			activePreviewPayload = null;
			updateApplyButtonLabel();
		});

		$('#awe-ai-preview-btn').on('click', function () {
			var rawInput = $('#awe-ai-json-input').val() || '';
			var parsed = parseClientAiJson(rawInput);
			var $wrap = $('#awe-ai-preview-wrap').empty();
			if (parsed.error) {
				activePreviewPayload = null;
				updateApplyButtonLabel();
				$wrap.addClass('is-hidden');
				$('#awe-preview-empty').removeClass('is-hidden');
				$('#awe-preview-count').addClass('is-hidden').text('');
				showAiStatus(parsed.error, true);
				return;
			}

			var $btn = $(this);
			var origText = $btn.text();
			if (window.aweSeoAdmin && aweSeoAdmin.ajaxUrl) {
				$btn.prop('disabled', true).text('Loading Diff...');
				$.post(aweSeoAdmin.ajaxUrl, {
					action: 'awe_seo_ai_preview_diff',
					nonce: aweSeoAdmin.aiNonce,
					payload: rawInput
				}).done(function (res) {
					var diff = (res && res.success && res.data) ? res.data : {};
					renderPreviewDiffTable(parsed, diff);
				}).fail(function () {
					renderPreviewDiffTable(parsed, {});
				}).always(function () {
					$btn.prop('disabled', false).text(origText);
				});
			} else {
				renderPreviewDiffTable(parsed, {});
			}
		});

		$('#awe-ai-apply-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var approved = buildApprovedPayload();
			if (!approved) {
				return;
			}
			var raw = JSON.stringify(approved);
			var $btn = $(this);
			$btn.prop('disabled', true);

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_ai_apply',
				nonce: aweSeoAdmin.aiNonce,
				payload: raw
			}).done(function (res) {
				if (res && res.success && res.data) {
					if (res.data.health) {
						renderHealthCard(res.data.health);
					}
					if (Array.isArray(res.data.batch_history)) {
						renderBatchHistory(res.data.batch_history);
					}
					var decNote = res.data.updated_decorative ? ', ' + res.data.updated_decorative + ' marked decorative' : '';
					var skipNote = res.data.skipped ? ' (Skipped: ' + res.data.skipped + ')' : '';
					showAiStatus(
						'Saved! Updated ' + (res.data.updated_settings || 0) + ' global setting(s), ' + (res.data.updated_posts || 0) + ' post(s)/CPT(s), and ' + (res.data.updated_images || 0) + ' image alt(s)' +
						decNote + '.' + skipNote + ' Rollback snapshot recorded.',
						false
					);
				} else {
					var msg = (res && res.data && res.data.message) || 'Apply failed.';
					showAiStatus(msg, true);
					updateApplyButtonLabel();
				}
			}).fail(function (xhr) {
				var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Apply request failed.';
				showAiStatus(msg, true);
				updateApplyButtonLabel();
			});
		});

		// On-Demand Deep Site Audit (Fast Duplicate Check, Orphan Pages, WooCommerce Overlaps).
		function renderDeepAudit(data) {
			var $results = $('#awe-deep-results').empty();
			var dup = (data && data.duplicates) || { scanned_titled: 0, duplicate_count: 0, groups: [] };
			var orp = (data && data.orphans) || { scanned_posts: 0, capped: false, orphan_count: 0, orphans: [], note: '' };
			var wc = (data && data.wc_overlaps) || { active: false, overlap_count: 0, overlaps: [] };

			var issueTotal = (dup.duplicate_count || 0) + (orp.orphan_count || 0) + (wc.active ? (wc.overlap_count || 0) : 0);
			$('#awe-deep-pill')
				.removeClass('is-hidden')
				.text(issueTotal === 0 ? '0 Deep Issues' : issueTotal + ' Item(s) to Review');

			// 1. Duplicates block.
			var $dupSec = $('<div class="awe-deep-section"/>');
			$dupSec.append(
				$('<div class="awe-deep-head"/>').append(
					$('<strong/>').text('Duplicate SEO Titles (' + (dup.scanned_titled || 0) + ' titled posts/products scanned)'),
					$('<span class="awe-health-pts"/>').text((dup.duplicate_count || 0) === 0 ? 'Pass' : dup.duplicate_count + ' Duplicate(s)')
				)
			);
			if (Array.isArray(dup.groups) && dup.groups.length) {
				var $dul = $('<ul class="awe-deep-list"/>');
				$.each(dup.groups, function (_, g) {
					$dul.append($('<li/>').text('"' + g.title + '" (' + g.count + 'x, IDs: ' + (g.post_ids || []).join(', ') + ')'));
				});
				$dupSec.append($dul);
			} else {
				$dupSec.append($('<p class="awe-deep-note"/>').text('No duplicate custom SEO titles found across published items.'));
			}
			$results.append($dupSec);

			// 2. Orphans block.
			var $orpSec = $('<div class="awe-deep-section"/>');
			var capText = orp.capped ? ' (first 250)' : '';
			$orpSec.append(
				$('<div class="awe-deep-head"/>').append(
					$('<strong/>').text('Potential Orphan Pages (' + (orp.scanned_posts || 0) + ' scanned' + capText + ')'),
					$('<span class="awe-health-pts"/>').text((orp.orphan_count || 0) === 0 ? 'Pass' : orp.orphan_count + ' Potential')
				)
			);
			if (Array.isArray(orp.orphans) && orp.orphans.length) {
				var $oul = $('<ul class="awe-deep-list"/>');
				$.each(orp.orphans, function (_, o) {
					var $li = $('<li/>');
					var label = (o.title || '(Untitled)') + ' [' + (o.type || 'post') + ' #' + o.id + ']';
					if (o.edit_url) {
						$li.append($('<a/>').attr('href', o.edit_url).attr('target', '_blank').attr('rel', 'noopener noreferrer').text(label));
					} else {
						$li.text(label);
					}
					$oul.append($li);
				});
				$orpSec.append($oul);
			} else {
				$orpSec.append($('<p class="awe-deep-note"/>').text('No unlinked orphan pages detected.'));
			}
			if (orp.note) {
				$orpSec.append($('<p class="awe-deep-note is-muted"/>').text(orp.note));
			}
			$results.append($orpSec);

			// 3. WooCommerce overlaps block.
			var $wcSec = $('<div class="awe-deep-section"/>');
			if (!wc.active) {
				$wcSec.append(
					$('<div class="awe-deep-head"/>').append(
						$('<strong/>').text('WooCommerce Category vs. Product Overlap'),
						$('<span class="awe-health-pts"/>').text('N/A')
					),
					$('<p class="awe-deep-note"/>').text('WooCommerce is not active on this site.')
				);
			} else {
				$wcSec.append(
					$('<div class="awe-deep-head"/>').append(
						$('<strong/>').text('WooCommerce Category vs. Product Exact Title Overlap (Informational)'),
						$('<span class="awe-health-pts"/>').text((wc.overlap_count || 0) === 0 ? '0 Overlaps' : wc.overlap_count + ' Exact Match(es)')
					)
				);
				if (Array.isArray(wc.overlaps) && wc.overlaps.length) {
					var $wul = $('<ul class="awe-deep-list"/>');
					$.each(wc.overlaps, function (_, w) {
						$wul.append($('<li/>').text('Category "' + w.category_name + '" matches Product #' + w.product_id + ' ("' + w.product_title + '")'));
					});
					$wcSec.append($wul);
				} else {
					$wcSec.append($('<p class="awe-deep-note"/>').text('No exact category-vs-product title overlaps detected.'));
				}
			}
			$results.append($wcSec);

			$('#awe-deep-empty').addClass('is-hidden');
			$results.removeClass('is-hidden');
		}

		$('#awe-deep-audit-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var $btn = $(this);
			var origText = $btn.text();
			$btn.prop('disabled', true).text('Scanning...');

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_deep_audit',
				nonce: aweSeoAdmin.aiNonce
			}).done(function (res) {
				if (res && res.success && res.data) {
					renderDeepAudit(res.data);
				}
			}).always(function () {
				$btn.prop('disabled', false).text(origText);
			});
		});

		$(document).on('click', '.awe-rollback-btn', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			if (!window.confirm('Restore previous SEO titles, descriptions, alt text, and settings from before this batch?')) {
				return;
			}
			var $btn = $(this);
			var batchId = $btn.attr('data-batch-id') || '';
			if (!batchId) {
				return;
			}
			$btn.prop('disabled', true).text('Restoring...');

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_rollback_batch',
				nonce: aweSeoAdmin.aiNonce,
				batch_id: batchId
			}).done(function (res) {
				if (res && res.success && res.data) {
					if (res.data.health) {
						renderHealthCard(res.data.health);
					}
					if (Array.isArray(res.data.batch_history)) {
						renderBatchHistory(res.data.batch_history);
					}
					var skipNote = res.data.skipped ? ' (Skipped: ' + res.data.skipped + ')' : '';
					showHistoryStatus(
						'Rolled back! Restored ' + (res.data.restored_settings ? 'global settings, ' : '') +
						(res.data.restored_posts || 0) + ' post(s) and ' + (res.data.restored_images || 0) + ' image(s).' + skipNote,
						false
					);
				} else {
					var msg = (res && res.data && res.data.message) || 'Rollback failed.';
					showHistoryStatus(msg, true);
					$btn.prop('disabled', false).text('Rollback Batch');
				}
			}).fail(function (xhr) {
				var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Rollback request failed.';
				showHistoryStatus(msg, true);
				$btn.prop('disabled', false).text('Rollback Batch');
			});
		});

		// Browser-Based Live Frontend DOM Audit (works even behind free-host anti-bot cookies).
		function renderDomAudit(checks) {
			var $list = $('#awe-dom-list').empty();
			var passed = 0;
			$.each(checks, function (_, chk) {
				if (chk.status === 'pass') {
					passed++;
				}
				var $li = $('<li/>').addClass('awe-health-item is-' + chk.status);
				var $top = $('<span/>').addClass('awe-health-item-top');
				$top.append($('<strong/>').text(chk.label));
				$top.append($('<span/>').addClass('awe-health-pts').text(chk.badge));
				$li.append($top);
				$li.append($('<span/>').addClass('awe-health-detail').text(chk.detail));
				$list.append($li);
			});

			$('#awe-dom-empty').addClass('is-hidden');
			$list.removeClass('is-hidden');
			$('#awe-dom-pill')
				.removeClass('is-hidden')
				.text(passed + '/' + checks.length + ' Live Checks Passed');
		}

		$('#awe-dom-check-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.homeUrl || typeof window.fetch !== 'function' || typeof window.DOMParser !== 'function') {
				return;
			}
			var $btn = $(this);
			var origText = $btn.text();
			$btn.prop('disabled', true).text('Checking...');

			var homeReq = window.fetch(aweSeoAdmin.homeUrl, { credentials: 'same-origin' })
				.then(function (r) { return r.text(); });

			var usersReq = window.fetch(aweSeoAdmin.usersSitemapUrl, { credentials: 'same-origin' })
				.then(function (r) {
					return r.text().then(function (txt) {
						return { status: r.status, text: txt };
					});
				})
				.catch(function () {
					return { status: 0, text: '' };
				});

			Promise.all([homeReq, usersReq]).then(function (results) {
				var html = results[0] || '';
				var usersRes = results[1] || { status: 0, text: '' };
				var parser = new window.DOMParser();
				var doc = parser.parseFromString(html, 'text/html');

				// Strip logged-in WP admin bar and non-visual nodes before auditing.
				var removeNodes = doc.querySelectorAll('#wpadminbar, script, style, noscript, template');
				for (var r = 0; r < removeNodes.length; r++) {
					removeNodes[r].remove();
				}

				var h1s = doc.querySelectorAll('h1');
				var h1Count = h1s.length;
				var h1Check;
				if (h1Count === 1) {
					var h1Text = $.trim(h1s[0].textContent || '').slice(0, 60);
					h1Check = {
						label: 'Homepage H1 Tag',
						status: 'pass',
						badge: '1 H1',
						detail: 'Single H1 detected: "' + h1Text + '"'
					};
				} else if (h1Count === 0) {
					h1Check = {
						label: 'Homepage H1 Tag',
						status: 'fail',
						badge: '0 H1',
						detail: 'No H1 found on homepage. Set your main hero headline HTML tag to H1.'
					};
				} else {
					h1Check = {
						label: 'Homepage H1 Tag',
						status: 'warn',
						badge: h1Count + ' H1s',
						detail: 'Multiple H1 tags found (' + h1Count + '). Keep one primary H1 per page.'
					};
				}

				var anchors = doc.querySelectorAll('a');
				var uncrawlable = [];
				var unnamed = 0;

				for (var i = 0; i < anchors.length; i++) {
					var a = anchors[i];
					var rawHref = a.getAttribute('href');
					var hrefTrim = rawHref === null ? '' : $.trim(rawHref);
					var txt = $.trim(a.textContent || '');
					var aria = $.trim(a.getAttribute('aria-label') || a.getAttribute('aria-labelledby') || a.getAttribute('title') || '');
					var imgWithAlt = a.querySelector('img[alt]:not([alt=""])');

					if (rawHref === null || hrefTrim === '' || hrefTrim === '#' || /^javascript:/i.test(hrefTrim)) {
						uncrawlable.push(txt || aria || '(icon link)');
					}
					if (!txt && !aria && !imgWithAlt) {
						unnamed++;
					}
				}

				var crawlCheck = uncrawlable.length === 0
					? {
						label: 'Crawlable Links',
						status: 'pass',
						badge: '0 Issues',
						detail: 'All ' + anchors.length + ' links have valid crawlable href URLs.'
					}
					: {
						label: 'Crawlable Links',
						status: 'fail',
						badge: uncrawlable.length + ' Found',
						detail: 'Found ' + uncrawlable.length + ' uncrawlable link(s) (missing/empty/# href), e.g.: ' + uncrawlable.slice(0, 3).join(', ')
					};

				var a11yCheck = unnamed === 0
					? {
						label: 'Accessible Icon Links',
						status: 'pass',
						badge: '0 Unnamed',
						detail: 'Every anchor link has visible text, alt text, or an aria-label.'
					}
					: {
						label: 'Accessible Icon Links',
						status: 'warn',
						badge: unnamed + ' Unnamed',
						detail: unnamed + ' icon/overlay link(s) have no discernible label. Add aria-label for Lighthouse Accessibility.'
					};

				var usersExposed = usersRes.status === 200 && usersRes.text.indexOf('<urlset') !== -1;
				var usersCheck = usersExposed
					? {
						label: 'Author Sitemap Hygiene',
						status: 'warn',
						badge: 'Exposed',
						detail: '/wp-sitemap-users-1.xml is public. Enable "Noindex author archives" in Indexing & Sitemap to hide it.'
					}
					: {
						label: 'Author Sitemap Hygiene',
						status: 'pass',
						badge: 'Protected',
						detail: '/wp-sitemap-users-1.xml is disabled or not publicly exposing author URLs.'
					};

				renderDomAudit([h1Check, crawlCheck, a11yCheck, usersCheck]);
			}).catch(function () {
				renderDomAudit([{
					label: 'Live DOM Fetch',
					status: 'warn',
					badge: 'Blocked',
					detail: 'Could not fetch homepage HTML from this browser session. Reload and retry.'
				}]);
			}).finally(function () {
				$btn.prop('disabled', false).text(origText);
			});
		});

		// 1-Click Yoast / Rank Math / AIOSEO Importer.
		function showImportStatus(msg, isError) {
			$('#awe-import-status')
				.removeClass('is-hidden is-success is-error')
				.addClass(isError ? 'is-error' : 'is-success')
				.text(msg);
		}

		$('#awe-import-rescan-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var $btn = $(this);
			$btn.prop('disabled', true);

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_import_scan',
				nonce: aweSeoAdmin.aiNonce
			}).done(function (res) {
				if (!res || !res.success || !res.data || !res.data.sources) {
					showImportStatus('Database scan failed. Please reload and try again.', true);
					return;
				}
				$.each(res.data.sources, function (slug, src) {
					var cnt = parseInt(src.count, 10) || 0;
					var $card = $('.awe-import-item[data-source="' + slug + '"]');
					$card.toggleClass('has-data', cnt > 0);
					$card.find('.awe-import-count').text(cnt + (cnt === 1 ? ' post found' : ' posts found'));
					$card.find('.awe-import-run-btn')
						.prop('disabled', cnt === 0)
						.toggleClass('button-primary', cnt > 0)
						.toggleClass('button-secondary', cnt === 0);
				});
				showImportStatus('Database rescanned cleanly.', false);
			}).fail(function () {
				showImportStatus('Database scan request failed.', true);
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});

		$(document).on('click', '.awe-import-run-btn', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var $btn = $(this);
			var source = $btn.data('source');
			var overwrite = $('#awe-import-overwrite').is(':checked') ? '1' : '0';
			$btn.prop('disabled', true);

			$.post(aweSeoAdmin.ajaxUrl, {
				action: 'awe_seo_import_run',
				nonce: aweSeoAdmin.aiNonce,
				source: source,
				overwrite: overwrite
			}).done(function (res) {
				if (res && res.success && res.data) {
					if (res.data.health) {
						renderHealthCard(res.data.health);
					}
					showImportStatus(
						'Imported from ' + (res.data.source_label || source) + ': ' +
						(res.data.imported_posts || 0) + ' post(s) updated (' + (res.data.imported_fields || 0) + ' field(s)), ' +
						(res.data.skipped_posts || 0) + ' skipped. Original plugin data was left untouched.',
						false
					);
				} else {
					var msg = (res && res.data && res.data.message) || 'Import failed.';
					showImportStatus(msg, true);
				}
			}).fail(function (xhr) {
				var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Import request failed.';
				showImportStatus(msg, true);
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});
	});
})(jQuery);
