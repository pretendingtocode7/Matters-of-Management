/* Wording editor for the AI Readiness Assessment.
   Builds the form from the original wording (window.MRA_DATA) plus the saved
   edits, and on save sends only the lines that differ from the original. */
(function () {
	'use strict';

	var D = window.MRA_DATA;
	var CFG = window.MRA_WORDING || {};
	var app = document.getElementById('mom-aia-wording-app');
	var form = document.getElementById('mom-aia-wording-form');
	if (!D || !app || !form) { return; }

	var edits = CFG.edits && typeof CFG.edits === 'object' ? CFG.edits : {};
	var MAX = CFG.max || 700;
	var BANDS = [
		{ key: 'building', label: 'Building the Foundation (lowest scores)' },
		{ key: 'progressing', label: 'Making Progress (middle scores)' },
		{ key: 'leading', label: 'Leading the Way (highest scores)' }
	];
	var fields = [];
	var dirty = false;

	function original(path) {
		var t = D;
		var keys = path.split('.');
		for (var i = 0; i < keys.length; i++) {
			if (t === null || t === undefined || !Object.prototype.hasOwnProperty.call(t, keys[i])) { return ''; }
			t = t[keys[i]];
		}
		return typeof t === 'string' ? t : '';
	}

	function el(tag, cls, text) {
		var node = document.createElement(tag);
		if (cls) { node.className = cls; }
		if (text !== undefined) { node.textContent = text; }
		return node;
	}

	function clean(value) { return value.replace(/\s+/g, ' ').trim(); }

	/* One editable line. Short lines (names, timeframes) get a text box. */
	function field(path, label, short) {
		var orig = original(path);
		var saved = Object.prototype.hasOwnProperty.call(edits, path) && typeof edits[path] === 'string' ? edits[path] : orig;
		var id = 'mom-aia-' + path.replace(/[^A-Za-z0-9]+/g, '-');
		var wrap = el('div', 'mom-aia-field');
		var lab = el('label', '', label);
		lab.setAttribute('for', id);
		var input = el(short ? 'input' : 'textarea');
		if (short) { input.type = 'text'; } else { input.rows = orig.length > 150 ? 3 : 2; }
		input.id = id;
		input.value = saved;
		var meta = el('div', 'mom-aia-meta');
		var count = el('span');
		var reset = el('button', 'button-link', 'Put the original back');
		reset.type = 'button';
		meta.appendChild(count);
		meta.appendChild(reset);
		wrap.appendChild(lab);
		wrap.appendChild(input);
		wrap.appendChild(meta);

		var item = { path: path, input: input, orig: orig, wrap: wrap, group: null };
		function refresh() {
			var edited = clean(input.value) !== clean(orig);
			wrap.classList.toggle('is-edited', edited);
			reset.hidden = !edited;
			var over = input.value.length > MAX;
			count.className = over ? 'is-over' : '';
			count.textContent = over ? 'Too long by ' + (input.value.length - MAX) + ' characters' : (edited ? 'Changed' : '');
			update();
		}
		item.refresh = refresh;
		input.addEventListener('input', function () { dirty = true; refresh(); });
		reset.addEventListener('click', function () { input.value = orig; dirty = true; refresh(); input.focus(); });
		fields.push(item);
		return wrap;
	}

	var groups = [];
	function group(title) {
		var details = el('details', 'mom-aia-group');
		var summary = el('summary');
		summary.appendChild(el('span', '', title));
		var note = el('small');
		summary.appendChild(note);
		var body = el('div', 'mom-aia-body');
		details.appendChild(summary);
		details.appendChild(body);
		app.appendChild(details);
		var g = { note: note, start: fields.length, end: fields.length, body: body };
		groups.push(g);
		return g;
	}
	function close(g) { g.end = fields.length; }

	function heading(body, text, help) {
		body.appendChild(el('h3', '', text));
		if (help) { body.appendChild(el('p', 'description', help)); }
	}

	function questions(body, listName, dimKey) {
		D[listName].forEach(function (q, i) {
			if (q.dim === dimKey) { body.appendChild(field(listName + '.' + i + '.text', 'Question', false)); }
		});
	}

	function dimension(listName, questionList, dim, index, part) {
		var g = group(part + ': ' + dim.name);
		var body = g.body;
		body.appendChild(field(listName + '.' + index + '.name', 'Name of this area', true));
		heading(body, 'Questions', 'Each is answered from "Strongly disagree" to "Strongly agree", so word them as statements.');
		questions(body, questionList, dim.key);
		heading(body, 'Results and plan', 'What someone reads for this area, depending on their score.');
		BANDS.forEach(function (band) {
			var level = el('div', 'mom-aia-level');
			level.appendChild(el('h3', '', band.label));
			level.appendChild(field('RECOMMENDATIONS.' + dim.key + '.' + band.key, 'Summary shown beside the score', false));
			for (var s = 0; s < 3; s++) {
				var row = el('div', 'mom-aia-step');
				var base = 'NEXT_STEPS.' + dim.key + '.' + band.key + '.' + s;
				row.appendChild(field(base + '.when', 'Step ' + (s + 1) + ' timeframe', true));
				row.appendChild(field(base + '.text', 'Step ' + (s + 1), false));
				level.appendChild(row);
			}
			body.appendChild(level);
		});
		close(g);
	}

	app.textContent = '';
	D.INDIVIDUAL_DIMENSIONS.forEach(function (dim, i) { dimension('INDIVIDUAL_DIMENSIONS', 'INDIVIDUAL_QUESTIONS', dim, i, 'About you'); });
	D.FIRM_DIMENSIONS.forEach(function (dim, i) { dimension('FIRM_DIMENSIONS', 'FIRM_QUESTIONS', dim, i, 'The firm'); });

	var overall = group('Overall summaries');
	heading(overall.body, 'Your own readiness', 'The paragraph under the personal score.');
	BANDS.forEach(function (band) { overall.body.appendChild(field('INDIVIDUAL_OVERALL_SUMMARY.' + band.key, band.label, false)); });
	heading(overall.body, 'Your firm’s readiness', 'The paragraph under the firm score.');
	BANDS.forEach(function (band) { overall.body.appendChild(field('OVERALL_SUMMARY.' + band.key, band.label, false)); });
	close(overall);

	var roles = group('Notes by role');
	heading(roles.body, 'From where you sit', 'One note shown on the results, chosen by the role the person picked.');
	D.ROLES.forEach(function (role) {
		if (Object.prototype.hasOwnProperty.call(D.ROLE_INSIGHT, role.v)) { roles.body.appendChild(field('ROLE_INSIGHT.' + role.v, role.label, false)); }
	});
	close(roles);

	var countEl = document.getElementById('mom-aia-count');
	var saveBtn = document.getElementById('mom-aia-save');
	function collect() {
		var out = {};
		fields.forEach(function (f) {
			var value = clean(f.input.value);
			if (value !== '' && value !== clean(f.orig)) { out[f.path] = value; }
		});
		return out;
	}
	function update() {
		if (!countEl) { return; }
		var total = 0;
		var over = false;
		groups.forEach(function (g) {
			var n = 0;
			for (var i = g.start; i < g.end; i++) {
				if (fields[i].wrap.classList.contains('is-edited')) { n++; }
				if (fields[i].input.value.length > MAX) { over = true; }
			}
			total += n;
			g.note.textContent = n ? n + (n === 1 ? ' line changed' : ' lines changed') : 'Original wording';
			g.note.className = n ? 'has-edits' : '';
		});
		countEl.textContent = over ? 'Shorten the lines marked too long before saving.' : (total ? total + (total === 1 ? ' line differs' : ' lines differ') + ' from the original.' : 'All wording is the original.');
		if (saveBtn) { saveBtn.disabled = over; }
	}
	fields.forEach(function (f) { f.refresh(); });
	update();

	var leaving = false;
	form.addEventListener('submit', function (event) {
		var submitter = event.submitter;
		if (submitter && submitter.id === 'mom-aia-reset-all') {
			if (!window.confirm('Put every question, summary and next step back to the original wording? Your changes will be removed.')) {
				event.preventDefault();
				return;
			}
			leaving = true;
			return;
		}
		// An emptied line goes back to the original rather than saving a blank.
		document.getElementById('mom-aia-wording-data').value = JSON.stringify(collect());
		leaving = true;
	});
	window.addEventListener('beforeunload', function (event) {
		if (dirty && !leaving) { event.preventDefault(); event.returnValue = ''; }
	});
})();
