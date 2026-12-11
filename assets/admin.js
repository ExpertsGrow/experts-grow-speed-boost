(function () {
	'use strict';

	var data = window.egsbData || {};
	var i18n = data.i18n || {};

	// Confirm destructive cleanups.
	var cleanForms = document.querySelectorAll('.egsb-clean-form');
	Array.prototype.forEach.call(cleanForms, function (f) {
		f.addEventListener('submit', function (e) {
			if (!window.confirm(i18n.confirm || 'Continue?')) {
				e.preventDefault();
			}
		});
	});

	var form = document.getElementById('egsb-psi-form');
	if (!form) {
		return;
	}

	var out = document.getElementById('egsb-psi-result');
	var statusEl = document.getElementById('egsb-psi-status');
	var btn = document.getElementById('egsb-psi-run');
	var histBody = document.getElementById('egsb-history-body');

	function el(tag, cls, text) {
		var n = document.createElement(tag);
		if (cls) {
			n.className = cls;
		}
		if (text !== undefined && text !== null) {
			n.textContent = text;
		}
		return n;
	}

	function band(score) {
		if (score === null || score === undefined) {
			return 'na';
		}
		return score >= 90 ? 'good' : (score >= 50 ? 'ok' : 'bad');
	}

	function auditBand(score) {
		if (score === null || score === undefined) {
			return 'na';
		}
		return score >= 0.9 ? 'good' : (score >= 0.5 ? 'ok' : 'bad');
	}

	function ring(score, label) {
		var wrap = el('div', 'egsb-score');
		var r = el('div', 'egsb-ring egsb-' + band(score));
		r.style.setProperty('--p', score === null ? 0 : score);
		r.appendChild(el('span', '', score === null ? '–' : String(score)));
		wrap.appendChild(r);
		wrap.appendChild(el('div', 'egsb-score-label', label));
		return wrap;
	}

	function section(title) {
		var s = el('div', 'egsb-section');
		s.appendChild(el('h3', '', title));
		return s;
	}

	function render(res) {
		out.textContent = '';

		var head = el('p', 'egsb-result-head');
		head.appendChild(el('strong', '', res.url));
		head.appendChild(document.createTextNode(' · ' + (res.strategy === 'desktop' ? i18n.desktop : i18n.mobile) + ' · ' + new Date(res.time * 1000).toLocaleString()));
		out.appendChild(head);
		if (res.cached) {
			out.appendChild(el('p', 'description', i18n.cached));
		}

		var scores = el('div', 'egsb-scores');
		scores.appendChild(ring(res.scores.performance, i18n.performance));
		scores.appendChild(ring(res.scores.accessibility, i18n.accessibility));
		scores.appendChild(ring(res.scores['best-practices'], i18n.bestPractices));
		scores.appendChild(ring(res.scores.seo, i18n.seo));
		out.appendChild(scores);

		var lab = section(i18n.labMetrics);
		var grid = el('div', 'egsb-metrics');
		(res.metrics || []).forEach(function (m) {
			var card = el('div', 'egsb-metric egsb-' + auditBand(m.score));
			card.appendChild(el('div', 'egsb-metric-label', m.label));
			card.appendChild(el('div', 'egsb-metric-value', m.value));
			grid.appendChild(card);
		});
		lab.appendChild(grid);
		out.appendChild(lab);

		var field = section(i18n.fieldData);
		if (res.field && res.field.length) {
			var fg = el('div', 'egsb-metrics');
			res.field.forEach(function (m) {
				var cat = m.category === 'fast' ? 'good' : (m.category === 'average' ? 'ok' : (m.category === 'slow' ? 'bad' : 'na'));
				var card = el('div', 'egsb-metric egsb-' + cat);
				card.appendChild(el('div', 'egsb-metric-label', m.label));
				card.appendChild(el('div', 'egsb-metric-value', m.value));
				fg.appendChild(card);
			});
			field.appendChild(fg);
		} else {
			field.appendChild(el('p', 'description', i18n.noField));
		}
		out.appendChild(field);

		function list(title, items, valueKey) {
			if (!items || !items.length) {
				return;
			}
			var s = section(title);
			var ul = el('ul', 'egsb-list');
			items.forEach(function (it) {
				var li = el('li');
				li.appendChild(el('span', '', it.title));
				var v = valueKey === 'saving' && it.saving ? (it.display || (Math.round(it.saving) + ' ms')) : it.display;
				if (v) {
					li.appendChild(el('em', '', v));
				}
				ul.appendChild(li);
			});
			s.appendChild(ul);
			out.appendChild(s);
		}
		list(i18n.opportunities, res.opportunities, 'saving');
		list(i18n.diagnostics, res.diagnostics, 'display');
	}

	function renderHistory(history) {
		histBody.textContent = '';
		if (!history || !history.length) {
			var tr = el('tr');
			var td = el('td', '', i18n.noHistory);
			td.colSpan = 7;
			tr.appendChild(td);
			histBody.appendChild(tr);
			return;
		}
		history.forEach(function (h) {
			var tr = el('tr');
			tr.appendChild(el('td', '', new Date(h.time * 1000).toLocaleString()));
			tr.appendChild(el('td', '', h.url));
			tr.appendChild(el('td', '', h.strategy === 'desktop' ? i18n.desktop : i18n.mobile));
			['performance', 'accessibility', 'best-practices', 'seo'].forEach(function (k) {
				var v = h.scores ? h.scores[k] : null;
				var td = el('td');
				td.appendChild(el('span', 'egsb-pill egsb-' + band(v), v === null || v === undefined ? '–' : String(v)));
				tr.appendChild(td);
			});
			histBody.appendChild(tr);
		});
	}

	renderHistory(data.history);

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var body = new FormData();
		body.append('action', 'egsb_run_psi');
		body.append('nonce', data.nonce);
		body.append('url', document.getElementById('egsb-url').value);
		body.append('strategy', document.getElementById('egsb-strategy').value);

		btn.disabled = true;
		statusEl.className = 'egsb-status';
		statusEl.textContent = i18n.running;

		fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (json) {
				if (json && json.success) {
					statusEl.textContent = '';
					render(json.data);
					renderHistory(json.data.history);
				} else {
					statusEl.className = 'egsb-status egsb-error';
					statusEl.textContent = (json && json.data && json.data.message) ? json.data.message : i18n.failed;
				}
			})
			.catch(function () {
				statusEl.className = 'egsb-status egsb-error';
				statusEl.textContent = i18n.failed;
			})
			.then(function () {
				btn.disabled = false;
			});
	});
})();
