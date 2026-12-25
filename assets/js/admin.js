document.addEventListener('DOMContentLoaded', function () {
	if (typeof aryaSutraAdmin === 'undefined') return;
	var i18n = aryaSutraAdmin.i18n || {};

	document.querySelectorAll('.aryasutra-copy-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var text = btn.getAttribute('data-copy') || '';
			if (!text) return;
			if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(text);
			var orig = btn.textContent;
			btn.textContent = i18n.copied || 'Copied!';
			setTimeout(function () { btn.textContent = orig; }, 1500);
		});
	});

	var testBtn = document.getElementById('arya-test-conn');
	if (testBtn) {
		testBtn.addEventListener('click', function () {
			var provEl = document.getElementById('arya-default-provider');
			var provider = provEl ? provEl.value : '';
			var resEl = document.getElementById('arya-test-result');
			testBtn.disabled = true;
			if (resEl) { resEl.style.color = '#64748b'; resEl.textContent = i18n.testing || 'Testing...'; }
			fetch(aryaSutraAdmin.testConnUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': aryaSutraAdmin.nonce }, body: JSON.stringify({ provider: provider }) })
				.then(function (r) { return r.json(); })
				.then(function (data) {
					if (!resEl) return;
					if (data && data.ok) { resEl.style.color = '#166534'; resEl.textContent = (i18n.connected || 'Connected') + ' (' + (data.model || provider) + ')'; }
					else { resEl.style.color = '#991b1b'; resEl.textContent = (i18n.failed || 'Failed') + ': ' + ((data && data.message) ? data.message : (i18n.checkKey || 'Check API key and model.')); }
				})
				.catch(function () { if (resEl) { resEl.style.color = '#991b1b'; resEl.textContent = i18n.netError || 'Network error.'; } })
				.finally(function () { testBtn.disabled = false; });
		});
	}

	var titleIn = document.getElementById('arya-chat-title-input'), prevTitle = document.getElementById('arya-prev-title');
	if (titleIn && prevTitle) titleIn.addEventListener('input', function () { prevTitle.textContent = titleIn.value || 'AryaSutra Assistant'; });
	var welIn = document.getElementById('arya-chat-welcome-input'), prevWel = document.getElementById('arya-prev-welcome');
	if (welIn && prevWel) welIn.addEventListener('input', function () { prevWel.textContent = welIn.value || 'Hi!'; });
	var phIn = document.getElementById('arya-chat-placeholder-input'), prevPh = document.getElementById('arya-prev-placeholder');
	if (phIn && prevPh) phIn.addEventListener('input', function () { prevPh.placeholder = phIn.value || 'Type your message...'; });
	var gdprIn = document.getElementById('arya-chat-gdpr-input'), prevGdpr = document.getElementById('arya-prev-gdpr');
	if (gdprIn && prevGdpr) gdprIn.addEventListener('input', function () { prevGdpr.textContent = gdprIn.value; });

	var loadTplBtn = document.getElementById('arya-load-support-prompt'), promptArea = document.getElementById('arya-chat-prompt');
	if (loadTplBtn && promptArea) {
		loadTplBtn.addEventListener('click', function () {
			var siteName = aryaSutraAdmin.siteName || '[Your Brand Name]';
			var siteUrl  = aryaSutraAdmin.siteUrl || 'https://example.com/';
			var email    = aryaSutraAdmin.adminEmail || 'support@example.com';
			promptArea.value =
				'You are the official customer care assistant for ' + siteName + ' (' + siteUrl + ').\n\n' +
				'=== 1. VERIFIED BUSINESS KNOWLEDGE ===\n' +
				'- Website: ' + siteUrl + '\n' +
				'- Customer Care Email: ' + email + '\n\n' +
				'=== 2. ACCURACY & FALLBACK RULES ===\n' +
				'- Prioritize the "Relevant website content" provided to you.\n' +
				'- Never invent prices, policies, or links.\n' +
				'- If an answer is unavailable, direct the visitor politely to ' + email + '.\n\n' +
				'=== 3. TONE & STYLE ===\n' +
				'- Be warm, professional, concise, and reply in the visitor\'s language.';
		});
	}

	var runBtn = document.getElementById('arya-studio-run');
	if (runBtn) {
		runBtn.addEventListener('click', function () {
			var topicEl = document.getElementById('arya-studio-topic');
			var toneEl  = document.getElementById('arya-studio-tone');
			var provEl  = document.getElementById('arya-studio-provider');
			var draftEl = document.getElementById('arya-studio-draft');
			var out     = document.getElementById('arya-studio-output');
			var topic   = topicEl ? topicEl.value.trim() : '';
			if (!topic || !out) return;
			runBtn.disabled = true;
			out.textContent = i18n.generating || 'Generating article...';
			fetch(aryaSutraAdmin.genPostUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': aryaSutraAdmin.nonce },
				body: JSON.stringify({ topic: topic, tone: toneEl ? toneEl.value.trim() : '', provider: provEl ? provEl.value : '', save_draft: Boolean(draftEl && draftEl.checked) })
			})
				.then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
				.then(function (res) {
					var data = res.data || {};
					out.textContent = '';
					if (res.ok && data.content) {
						if (data.edit_link && /^https?:\/\//i.test(data.edit_link)) {
							var p = document.createElement('p'), a = document.createElement('a');
							a.className = 'button'; a.href = data.edit_link; a.target = '_blank'; a.rel = 'noopener noreferrer'; a.textContent = i18n.editDraft || 'Edit Saved Draft';
							p.appendChild(a); out.appendChild(p);
						}
						var bodyBox = document.createElement('div');
						bodyBox.className = 'aryasutra-generated-preview';
						var doc = new DOMParser().parseFromString(String(data.content), 'text/html');
						var allowedTags = { H2: 1, H3: 1, H4: 1, P: 1, UL: 1, OL: 1, LI: 1, STRONG: 1, EM: 1, CODE: 1, BLOCKQUOTE: 1, BR: 1 };
						function cloneSafe(node) {
							if (node.nodeType === 3) return document.createTextNode(node.textContent);
							if (node.nodeType !== 1) return null;
							var tag = node.tagName.toUpperCase();
							var target = allowedTags[tag] ? document.createElement(tag.toLowerCase()) : document.createDocumentFragment();
							node.childNodes.forEach(function (ch) { var c = cloneSafe(ch); if (c) target.appendChild(c); });
							return target;
						}
						doc.body.childNodes.forEach(function (n) { var sn = cloneSafe(n); if (sn) bodyBox.appendChild(sn); });
						out.appendChild(bodyBox);
					} else { out.textContent = data.message || (i18n.genFailed || 'Generation failed.'); }
				})
				.catch(function () { out.textContent = i18n.netError || 'Network error.'; })
				.finally(function () { runBtn.disabled = false; });
		});
	}

	var wsForm = document.getElementById('arya-ws-form');
	if (wsForm) {
		var wsHistory = [];
		wsForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var input = document.getElementById('arya-ws-input'), log = document.getElementById('arya-ws-log'), provEl = document.getElementById('arya-ws-provider');
			var submitBtn = wsForm.querySelector('button[type="submit"]');
			var text = input ? input.value.trim() : '';
			if (!text || !log) return;
			input.value = ''; if (submitBtn) submitBtn.disabled = true;
			wsHistory.push({ role: 'user', content: text });
			var uEl = document.createElement('div'); uEl.className = 'arya-ws-msg arya-ws-user'; uEl.textContent = text;
			log.appendChild(uEl); log.scrollTop = log.scrollHeight;

			fetch(aryaSutraAdmin.adminChatUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': aryaSutraAdmin.nonce }, body: JSON.stringify({ messages: wsHistory.slice(-15), provider: provEl ? provEl.value : '' }) })
				.then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
				.then(function (res) {
					var data = res.data || {}, reply = data.reply || data.message || (i18n.wsError || 'Unable to get a response.');
					if (res.ok && data.reply) wsHistory.push({ role: 'assistant', content: reply }); else wsHistory.pop();
					var aEl = document.createElement('div'); aEl.className = 'arya-ws-msg arya-ws-ai'; aEl.textContent = reply;
					log.appendChild(aEl); log.scrollTop = log.scrollHeight;
				})
				.catch(function () {
					wsHistory.pop();
					var errEl = document.createElement('div'); errEl.className = 'arya-ws-msg arya-ws-ai'; errEl.textContent = i18n.netError || 'Network error.';
					log.appendChild(errEl); log.scrollTop = log.scrollHeight;
				})
				.finally(function () { if (submitBtn) submitBtn.disabled = false; input.focus(); });
		});
	}

	var mascotUploadBtn = document.getElementById('arya-upload-mascot-btn'), mascotResetBtn = document.getElementById('arya-reset-mascot-btn');
	var mascotInput = document.getElementById('arya-chat-mascot-input'), mascotThumb = document.getElementById('arya-mascot-thumb');
	if (mascotUploadBtn && mascotInput && mascotThumb) {
		var mascotFrame, mascotFileIn = document.getElementById('arya-chat-mascot-file');
		if (mascotFileIn) {
			mascotFileIn.addEventListener('change', function () {
				if (mascotFileIn.files && mascotFileIn.files[0]) {
					var reader = new FileReader(); reader.onload = function (ev) { mascotThumb.src = ev.target.result; }; reader.readAsDataURL(mascotFileIn.files[0]);
				}
			});
		}
		mascotUploadBtn.addEventListener('click', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) { if (mascotFileIn) mascotFileIn.click(); return; }
			if (mascotFrame) { mascotFrame.open(); return; }
			mascotFrame = wp.media({ title: i18n.mediaTitle || 'Select AI Assistant Mascot / Logo', button: { text: i18n.mediaBtn || 'Use as Mascot' }, library: { type: 'image' }, multiple: false });
			mascotFrame.on('select', function () { var att = mascotFrame.state().get('selection').first().toJSON(); if (att && att.url) { mascotInput.value = att.url; mascotThumb.src = att.url; } });
			mascotFrame.open();
		});
		mascotInput.addEventListener('input', function () { mascotThumb.src = mascotInput.value.trim() || mascotThumb.getAttribute('data-default') || ''; });
		if (mascotResetBtn) mascotResetBtn.addEventListener('click', function () { mascotInput.value = ''; mascotThumb.src = mascotThumb.getAttribute('data-default') || ''; });
	}
});
