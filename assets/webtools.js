/* TLDers Web Tools front end. */
(function (T) {
	'use strict';
	var esc = T.esc;

	document.querySelectorAll('.tlders-wt-myip').forEach(function (root) {
		T.api('myip', { t: Date.now() }).then(function (d) {
			root.querySelector('.tlders-wt-myip__ip').textContent = d.ip || '—';
			var ua = navigator.userAgentData && navigator.userAgentData.brands
				? navigator.userAgentData.brands.filter(function (b) { return !/Not/.test(b.brand); }).map(function (b) { return b.brand + ' ' + b.version; }).join(', ')
				: navigator.userAgent;
			root.querySelector('.tlders-wt-myip__meta').innerHTML =
				T.badge('IPv' + d.version, 'neutral') + ' ' + (d.kind !== 'public' ? T.badge(d.kind, 'warn') + ' ' : '') +
				'<small>' + esc(ua) + ' · ' + esc(navigator.platform || '') + ' · ' + esc(Intl.DateTimeFormat().resolvedOptions().timeZone || '') + '</small>';
		}).catch(function (e) { root.querySelector('.tlders-wt-myip__ip').textContent = e.message; });
	});

	T.initAll('.tlders-wt-ip', 'ip', function (d) {
		var title = esc(d.ip) + (d.host ? ' <small>(' + esc(d.host) + ')</small>' : '');
		if (d.note) return '<p class="tlders-summary">' + title + ' ' + T.badge(d.kind, 'warn') + '</p><p>' + esc(d.note) + '</p>';
		return '<p class="tlders-summary">' + title + ' ' + T.badge('IPv' + d.version, 'neutral') + '</p>' + T.table([
			['Network', d.network], ['Organisation', d.org], ['Country', d.country], ['Range', d.range], ['CIDR', d.cidr],
			['Reverse DNS', d.rdns], ['Abuse contact', d.abuse], ['Registered', d.registered], ['Registry handle', d.handle]
		]) + (d.rdap_error ? '<p class="tlders-error">' + esc(d.rdap_error) + '</p>' : '');
	});

	T.initAll('.tlders-wt-headers', 'headers', function (d) {
		var html = '<h3 class="tlders-wt__h">Redirect chain</h3><ol class="tlders-wt-chain">' + d.chain.map(function (c) {
			var tone = c.status >= 200 && c.status < 300 ? 'ok' : c.status >= 300 && c.status < 400 ? 'warn' : 'bad';
			return '<li>' + T.badge(c.status || 'error', tone) + ' <code>' + esc(c.url) + '</code> <small>' + esc(c.ms) + ' ms</small></li>';
		}).join('') + '</ol>';
		if (d.loop) html += '<p class="tlders-error">Redirect loop detected.</p>';
		if (d.too_many) html += '<p class="tlders-error">More than 10 redirects.</p>';
		var s = d.security, gradeTone = s.grade === 'A' ? 'ok' : (s.grade === 'B' || s.grade === 'C') ? 'warn' : 'bad';
		html += '<h3 class="tlders-wt__h">Security headers <span class="tlders-wt-grade is-' + gradeTone + '">' + esc(s.grade) + '</span></h3><ul class="tlders-wt-checks">';
		Object.keys(s.checks).forEach(function (k) {
			html += '<li class="' + (s.checks[k].ok ? 'is-ok' : 'is-missing') + '"><b>' + (s.checks[k].ok ? '✓' : '✗') + ' ' + esc(k) + '</b> <small>' + esc(s.checks[k].why) + '</small></li>';
		});
		html += '</ul>';
		if (s.leaks.length) html += '<p class="tlders-wt-leak">Version numbers are exposed in: ' + s.leaks.map(esc).join(', ') + '.</p>';
		var keys = Object.keys(d.headers);
		if (keys.length) html += '<h3 class="tlders-wt__h">Response headers</h3>' + T.table(keys.map(function (k) { return [k, d.headers[k]]; }));
		return html;
	});
})(window.TLDers);
