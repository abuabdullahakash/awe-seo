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

		$('#awe-ai-preview-btn').on('click', function () {
			var parsed = parseClientAiJson($('#awe-ai-json-input').val());
			var $wrap = $('#awe-ai-preview-wrap').empty();
			if (parsed.error) {
				$('#awe-ai-apply-btn').prop('disabled', true);
				$wrap.addClass('is-hidden');
				$('#awe-preview-empty').removeClass('is-hidden');
				$('#awe-preview-count').addClass('is-hidden').text('');
				showAiStatus(parsed.error, true);
				return;
			}

			var $table = $('<table class="widefat striped"><thead><tr><th>Type</th><th>ID / Key</th><th>Title / Target</th><th>Details</th></tr></thead><tbody></tbody></table>');
			var $tbody = $table.find('tbody');
			var settingsCount = 0;

			if (parsed.siteSettings) {
				$.each(parsed.siteSettings, function (key, val) {
					var displayVal = Array.isArray(val) ? val.join(', ') : String(val || '');
					if (!displayVal) {
						return;
					}
					settingsCount++;
					var $tr = $('<tr/>');
					$tr.append($('<td/>').text('Site Setting'));
					$tr.append($('<td/>').text(String(key)));
					$tr.append($('<td/>').text('Global SEO'));
					$tr.append($('<td/>').text(displayVal));
					$tbody.append($tr);
				});
			}

			$.each(parsed.posts, function (_, item) {
				var $tr = $('<tr/>');
				$tr.append($('<td/>').text('Post/CPT'));
				$tr.append($('<td/>').text(String(item.id || '')));
				$tr.append($('<td/>').text(String(item.seo_title || '—')));
				$tr.append($('<td/>').text(String(item.seo_description || '—')));
				$tbody.append($tr);
			});

			$.each(parsed.images, function (_, item) {
				var $tr = $('<tr/>');
				$tr.append($('<td/>').text('Image Alt'));
				$tr.append($('<td/>').text(String(item.id || '')));
				$tr.append($('<td/>').text('—'));
				$tr.append($('<td/>').text(String(item.alt_text || '—')));
				$tbody.append($tr);
			});

			$('#awe-preview-empty').addClass('is-hidden');
			$('#awe-preview-count')
				.removeClass('is-hidden')
				.text(settingsCount + ' setting(s) · ' + parsed.posts.length + ' post(s) · ' + parsed.images.length + ' image(s)');

			$wrap.append($table).removeClass('is-hidden');
			$('#awe-ai-apply-btn').prop('disabled', false);
			showAiStatus('Preview ready on the right panel: ' + settingsCount + ' global setting(s), ' + parsed.posts.length + ' post(s), and ' + parsed.images.length + ' image(s). Click "Apply All Changes" to save.', false);

			if (window.innerWidth < 1200) {
				var $card = $('.awe-preview-card');
				if ($card.length) {
					$('html, body').animate({ scrollTop: $card.offset().top - 42 }, 250);
				}
			}
		});

		$('#awe-ai-apply-btn').on('click', function () {
			if (!window.aweSeoAdmin || !aweSeoAdmin.ajaxUrl) {
				return;
			}
			var raw = $('#awe-ai-json-input').val() || '';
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
					showAiStatus(
						'Saved! Updated ' + (res.data.updated_settings || 0) + ' global setting(s), ' + (res.data.updated_posts || 0) + ' post(s)/CPT(s), and ' + (res.data.updated_images || 0) + ' image alt(s).' +
						(res.data.skipped ? ' (Skipped: ' + res.data.skipped + ')' : ''),
						false
					);
				} else {
					var msg = (res && res.data && res.data.message) || 'Apply failed.';
					showAiStatus(msg, true);
					$btn.prop('disabled', false);
				}
			}).fail(function (xhr) {
				var msg = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Apply request failed.';
				showAiStatus(msg, true);
				$btn.prop('disabled', false);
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
