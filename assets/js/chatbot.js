document.addEventListener('DOMContentLoaded', function () {
	var STORAGE_KEY = 'aryasutra_chat_history_v1';

	function escapeHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}

	function renderSafeMarkdown(raw) {
		var codeSpans = [];
		var text = String(raw == null ? '' : raw).replace(/`([^`\n]+)`/g, function (_, code) {
			var idx = codeSpans.length;
			codeSpans.push('<code>' + escapeHtml(code) + '</code>');
			return '@@ARYA_CODE_' + idx + '@@';
		});
		var html = escapeHtml(text);
		html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
		html = html.replace(/\*([^*]+)\*/g, '<em>$1</em>');
		html = html.replace(/\[([^\]]+)\]\((https?:\/\/[^\s"'<>)]+)\)/g, function (_, label, url) {
			return '<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + label + '</a>';
		});
		html = html.replace(/\n/g, '<br>');
		codeSpans.forEach(function (snippet, idx) { html = html.replace('@@ARYA_CODE_' + idx + '@@', snippet); });
		return html;
	}

	document.querySelectorAll('.arya-chat-wrap').forEach(function (wrap) {
		var launcher = wrap.querySelector('.arya-chat-launcher');
		var closeBtn = wrap.querySelector('.arya-chat-close');
		var clearBtn = wrap.querySelector('.arya-chat-clear');
		var form     = wrap.querySelector('.arya-chat-form');
		var input    = wrap.querySelector('.arya-chat-input');
		var sendBtn  = wrap.querySelector('.arya-chat-send');
		var log      = wrap.querySelector('.arya-chat-messages');
		if (!form || !log || !input) return;

		var history = [];
		try {
			var saved = localStorage.getItem(STORAGE_KEY);
			if (saved) { var parsed = JSON.parse(saved); if (Array.isArray(parsed)) { history = parsed.slice(-12); while (history.length > 0 && (!history[0] || history[0].role !== 'user')) history.shift(); } }
		} catch (e) {}

		function appendBubble(role, text, isError) {
			var el = document.createElement('div');
			el.className = 'arya-msg arya-msg-' + (role === 'user' ? 'user' : 'assistant') + (isError ? ' arya-msg-error' : '');
			if (role === 'user' || isError) { el.textContent = text; } else { el.innerHTML = renderSafeMarkdown(text); }
			log.appendChild(el);
			log.scrollTop = log.scrollHeight;
			return el;
		}
		function setPopupOpen(isOpen) {
			wrap.classList.toggle('is-open', isOpen);
			if (launcher) launcher.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			try { sessionStorage.setItem('aryasutra_chat_dismissed_v1', isOpen ? '0' : '1'); } catch (e) {}
		}

		if (history.length > 0) { history.forEach(function (m) { if (m && m.role && m.content) appendBubble(m.role, m.content, false); }); }
		if (wrap.getAttribute('data-open-default') === '1' && wrap.getAttribute('data-mode') === 'popup') {
			try { setPopupOpen(sessionStorage.getItem('aryasutra_chat_dismissed_v1') !== '1'); } catch (e) { setPopupOpen(true); }
		}
		if (launcher) { launcher.addEventListener('click', function () { var nowOpen = !wrap.classList.contains('is-open'); setPopupOpen(nowOpen); if (nowOpen) input.focus(); }); }
		if (closeBtn) { closeBtn.addEventListener('click', function () { setPopupOpen(false); if (launcher) launcher.focus(); }); }
		document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && wrap.getAttribute('data-mode') === 'popup' && wrap.classList.contains('is-open')) { setPopupOpen(false); if (launcher) launcher.focus(); } });
		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				history = [];
				try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
				log.textContent = '';
				appendBubble('assistant', (typeof aryaSutraChat !== 'undefined' && aryaSutraChat.welcome) ? aryaSutraChat.welcome : 'Hi!', false);
			});
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (typeof aryaSutraChat === 'undefined' || !aryaSutraChat.endpoint) return;
			var text = input.value.trim();
			if (!text) return;
			input.value = '';
			if (sendBtn) sendBtn.disabled = true;

			history.push({ role: 'user', content: text });
			appendBubble('user', text, false);

			var typing = document.createElement('div');
			typing.className = 'arya-msg arya-msg-assistant arya-msg-typing';
			typing.textContent = (aryaSutraChat.i18n && aryaSutraChat.i18n.typing) ? aryaSutraChat.i18n.typing : 'Typing...';
			log.appendChild(typing);
			log.scrollTop = log.scrollHeight;

			function postChat(useNonce) {
				var hdrs = { 'Content-Type': 'application/json' };
				if (useNonce && aryaSutraChat.nonce) hdrs['X-WP-Nonce'] = aryaSutraChat.nonce;
				return fetch(aryaSutraChat.endpoint, { method: 'POST', headers: hdrs, body: JSON.stringify({ messages: history }) })
					.then(function (r) {
						return r.json().then(function (data) {
							if (useNonce && (r.status === 403 || (data && data.code === 'rest_cookie_invalid_nonce'))) { aryaSutraChat.nonce = ''; return postChat(false); }
							return { ok: r.ok, data: data };
						});
					});
			}

			postChat(Boolean(aryaSutraChat.nonce))
				.then(function (res) {
					if (typing.parentNode) typing.parentNode.removeChild(typing);
					var data  = res.data || {};
					var isErr = (!res.ok || Boolean(data.fallback) || !data.reply);
					var reply = data.reply || data.message || aryaSutraChat.fallback || 'Unable to respond right now.';
					if (!isErr) { history.push({ role: 'assistant', content: reply }); try { var toSave = history.slice(-12); while (toSave.length > 0 && (!toSave[0] || toSave[0].role !== 'user')) toSave.shift(); localStorage.setItem(STORAGE_KEY, JSON.stringify(toSave)); } catch (err) {} }
					else { history.pop(); }
					appendBubble('assistant', reply, isErr);
				})
				.catch(function () {
					if (typing.parentNode) typing.parentNode.removeChild(typing);
					history.pop();
					appendBubble('assistant', aryaSutraChat.fallback || ((aryaSutraChat.i18n && aryaSutraChat.i18n.connError) ? aryaSutraChat.i18n.connError : 'Connection error. Please try again.'), true);
				})
				.finally(function () { if (sendBtn) sendBtn.disabled = false; input.focus(); });
		});
	});
});
