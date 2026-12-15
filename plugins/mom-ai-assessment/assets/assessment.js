/* AI Readiness Assessment: screens, scoring, the plan and the PDF.
   Wording lives in assessment-data.js. Settings come from window.MRA_CONFIG:
   contactUrl, contactEmail and sheetEndpoint (an optional Google Apps Script
   address that collects anonymous scores for the team dashboard). */
(function () {
	'use strict';

	var D = window.MRA_DATA;
	var CONFIG = window.MRA_CONFIG || {};
	// Inside a page that already has a main heading, the tool's own headings step down one level.
	var TOP = CONFIG.embedded ? 'h2' : 'h1';
	var CONTACT_EMAIL = CONFIG.contactEmail || 'info@mattersofmanagement.com';
	var CONTACT_URL = CONFIG.contactUrl || '';
	var SHEET_ENDPOINT = CONFIG.sheetEndpoint || '';
	/* A Zoho CRM web form. When set, name, firm and email are asked for before the results. */
	var LEAD = CONFIG.lead && /^https:\/\/crm\.zoho\.[a-z.]+\/crm\/WebTo(Contact|Lead)Form$/.test(CONFIG.lead.action || '') ? CONFIG.lead : null;

	var ALL_DIMENSIONS = D.INDIVIDUAL_DIMENSIONS.concat(D.FIRM_DIMENSIONS);
	var ALL_QUESTIONS = D.INDIVIDUAL_QUESTIONS.concat(D.FIRM_QUESTIONS);
	var BAND_LABEL = { building: 'Building the Foundation', progressing: 'Making Progress', leading: 'Leading the Way' };
	var BAND_COLOR = { building: '#b4532a', progressing: '#f2b93b', leading: '#13533e' };

	var app;
	var state;
	var submittedThisSession = false;
	var leadSentThisSession = false;

	function freshState() {
		return {
			screen: 'intro',
			current: 0,
			answers: {},
			profile: { firstName: '', role: '', experience: '', orgSize: '', companyTenure: '', roleTenure: '' },
			reflection: { lastChange: '', feltLike: '', needs: [], meaning: '' },
			lead: { firstName: '', lastName: '', firm: '', email: '' },
			dashboardLoading: false,
			dashboardRows: null,
			dashboardError: null,
			status: ''
		};
	}

	/* ---------- helpers ---------- */

	function esc(value) {
		return String(value).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function isIndividualDim(key) {
		return D.INDIVIDUAL_DIMENSIONS.some(function (d) { return d.key === key; });
	}

	function dimLookup(key) {
		return ALL_DIMENSIONS.filter(function (d) { return d.key === key; })[0];
	}

	function labelFor(list, value) {
		var match = list.filter(function (x) { return x.v === value; })[0];
		return match ? match.label : '';
	}

	function bandFor(score) {
		if (score <= 2.6) { return 'building'; }
		if (score <= 3.9) { return 'progressing'; }
		return 'leading';
	}

	/* What it takes to move up a level, so every set of steps has a target. */
	function goalFor(band) {
		if (band === 'building') { return 'Goal: reach "Making Progress", an average above 2.6.'; }
		if (band === 'progressing') { return 'Goal: reach "Leading the Way", an average above 3.9.'; }
		return 'You are at the top level here. These steps keep you there and put the strength to use.';
	}

	function profileComplete() {
		var p = state.profile;
		return p.firstName.trim().length > 0 && p.role && p.experience && p.orgSize && p.companyTenure && p.roleTenure;
	}

	function leadComplete() {
		var l = state.lead;
		return l.firstName.trim().length > 0 && l.lastName.trim().length > 0 && /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(l.email.trim());
	}

	function sheetConfigured() {
		return /^https:\/\//.test(SHEET_ENDPOINT);
	}

	function computeScores() {
		var totals = {};
		var counts = {};
		ALL_DIMENSIONS.forEach(function (d) { totals[d.key] = 0; counts[d.key] = 0; });
		ALL_QUESTIONS.forEach(function (q, i) {
			totals[q.dim] += state.answers[i];
			counts[q.dim] += 1;
		});
		var scores = {};
		ALL_DIMENSIONS.forEach(function (d) { scores[d.key] = totals[d.key] / counts[d.key]; });
		function average(dims) {
			return dims.reduce(function (sum, d) { return sum + scores[d.key]; }, 0) / dims.length;
		}
		return {
			scores: scores,
			individualOverall: average(D.INDIVIDUAL_DIMENSIONS),
			firmOverall: average(D.FIRM_DIMENSIONS)
		};
	}

	function weakest(dims, scores) {
		return dims.reduce(function (low, d) { return scores[d.key] < scores[low.key] ? d : low; }, dims[0]);
	}

	/* The plan: the lowest-scoring area for the person and for the firm come
	   first, then every other area, lowest score first. Each gets the three
	   steps written for its level, so every rating has a way forward. */
	function buildPlan(result) {
		var scores = result.scores;
		var firstYou = weakest(D.INDIVIDUAL_DIMENSIONS, scores);
		var firstFirm = weakest(D.FIRM_DIMENSIONS, scores);
		function area(dim) {
			var band = bandFor(scores[dim.key]);
			return {
				key: dim.key,
				name: dim.name,
				who: isIndividualDim(dim.key) ? 'For you' : 'For your firm',
				score: scores[dim.key],
				band: band,
				goal: goalFor(band),
				steps: D.NEXT_STEPS[dim.key][band]
			};
		}
		var rest = ALL_DIMENSIONS
			.filter(function (d) { return d.key !== firstYou.key && d.key !== firstFirm.key; })
			.sort(function (a, b) { return scores[a.key] - scores[b.key]; });
		return { priority: [area(firstYou), area(firstFirm)], rest: rest.map(area) };
	}

	/* ---------- data collection for the optional team dashboard ---------- */

	function submitResult(payload) {
		if (submittedThisSession || !sheetConfigured()) { return; }
		submittedThisSession = true;
		try {
			fetch(SHEET_ENDPOINT, {
				method: 'POST',
				headers: { 'Content-Type': 'text/plain;charset=utf-8' },
				body: JSON.stringify(payload)
			}).catch(function () {});
		} catch (e) { /* results still show locally */ }
	}

	/* Send name, firm, email and the two scores to the Zoho CRM web form. The results show whether or not it arrives. */
	function sendLead(result) {
		if (leadSentThisSession || !LEAD) { return; }
		leadSentThisSession = true;
		var l = state.lead;
		var overall = Math.round(((result.individualOverall + result.firmOverall) / 2 / 5) * 100);
		var level = 'You: ' + BAND_LABEL[bandFor(result.individualOverall)] + ' (' + result.individualOverall.toFixed(1) + ') / Firm: ' +
			BAND_LABEL[bandFor(result.firmOverall)] + ' (' + result.firmOverall.toFixed(1) + ')';
		var fields = {
			xnQsjsdp: LEAD.xnQsjsdp,
			zc_gad: '',
			xmIwtLD: LEAD.xmIwtLD,
			actionType: LEAD.actionType,
			returnURL: LEAD.returnURL || 'null',
			'First Name': l.firstName.trim().slice(0, 40),
			'Last Name': l.lastName.trim().slice(0, 80),
			Email: l.email.trim().slice(0, 100),
			aG9uZXlwb3Q: ''
		};
		if (l.firm.trim()) { fields[LEAD.firm || 'Account Name'] = l.firm.trim().slice(0, 100); }
		if (LEAD.score) { fields[LEAD.score] = String(overall); }
		if (LEAD.level) { fields[LEAD.level] = level.slice(0, 100); }
		try {
			var body = Object.keys(fields).map(function (k) {
				return encodeURIComponent(k) + '=' + encodeURIComponent(fields[k]);
			}).join('&');
			fetch(LEAD.action, {
				method: 'POST',
				mode: 'no-cors',
				keepalive: true,
				headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
				body: body
			}).catch(function () {});
		} catch (e) { /* results still show */ }
	}

	function loadDashboard() {
		state.dashboardLoading = true;
		state.dashboardRows = null;
		state.dashboardError = null;
		render();
		fetch(SHEET_ENDPOINT, { method: 'GET' })
			.then(function (res) {
				if (!res.ok) { throw new Error('bad_response'); }
				return res.json();
			})
			.then(function (rows) { state.dashboardRows = Array.isArray(rows) ? rows : []; })
			.catch(function () { state.dashboardError = 'unavailable'; })
			.then(function () { state.dashboardLoading = false; render(); });
	}

	function aggregateByRole(rows) {
		var groups = {};
		rows.forEach(function (r) {
			var key = r.role || 'unspecified';
			if (!groups[key]) { groups[key] = { count: 0, indivSum: 0, firmSum: 0 }; }
			groups[key].count += 1;
			groups[key].indivSum += Number(r.individualOverall) || 0;
			groups[key].firmSum += Number(r.firmOverall) || 0;
		});
		return Object.keys(groups).map(function (key) {
			return {
				role: key,
				count: groups[key].count,
				avgIndividual: groups[key].indivSum / groups[key].count,
				avgFirm: groups[key].firmSum / groups[key].count
			};
		}).sort(function (a, b) { return b.count - a.count; });
	}

	/* ---------- screens ---------- */

	function options(list, selected, placeholder) {
		return '<option value="" disabled' + (selected ? '' : ' selected') + '>' + esc(placeholder) + '</option>' +
			list.map(function (r) {
				return '<option value="' + esc(r.v) + '"' + (selected === r.v ? ' selected' : '') + '>' + esc(r.label) + '</option>';
			}).join('');
	}

	function renderIntro() {
		function list(dims) {
			return dims.map(function (d) { return '<li>' + esc(d.name) + '</li>'; }).join('');
		}
		return '' +
			'<div class="mra-hero">' +
				'<p class="mra-eyebrow">Change &amp; AI readiness</p>' +
				'<' + TOP + '>How ready are you, and your firm, <em>for AI?</em></' + TOP + '>' +
				'<p>A short assessment in two parts. It takes about six minutes and ends with a plan: three next steps for every area, matched to where you scored.</p>' +
			'</div>' +
			'<div class="mra-parts">' +
				'<div class="mra-part"><h2>Part 1: About you</h2><ul>' + list(D.INDIVIDUAL_DIMENSIONS) + '</ul></div>' +
				'<div class="mra-part"><h2>Part 2: Your firm</h2><ul>' + list(D.FIRM_DIMENSIONS) + '</ul></div>' +
			'</div>' +
			'<div class="mra-nav">' +
				'<button type="button" class="mra-btn" data-go="intake">Start the assessment</button>' +
				(sheetConfigured() ? '<button type="button" class="mra-btn mra-btn--ghost" data-go="dashboard">View team dashboard</button>' : '') +
			'</div>';
	}

	function renderIntake() {
		var p = state.profile;
		return '' +
			'<p class="mra-eyebrow">Before you start</p>' +
			'<h2 class="mra-screen-title">A bit about you first</h2>' +
			'<p style="margin-bottom:1.75rem">This tailors the results to your role and firm. It is not shared or published anywhere.</p>' +
			'<div class="mra-field"><label for="mra-firstName">First name</label><input type="text" id="mra-firstName" data-profile="firstName" autocomplete="given-name" maxlength="60" value="' + esc(p.firstName) + '"></div>' +
			'<div class="mra-field"><label for="mra-role">Your role</label><select id="mra-role" data-profile="role">' + options(D.ROLES, p.role, 'Select your role') + '</select></div>' +
			'<div class="mra-pair">' +
				'<div class="mra-field"><label for="mra-experience">Years of experience</label><select id="mra-experience" data-profile="experience">' + options(D.EXPERIENCE_RANGES, p.experience, 'Select a range') + '</select></div>' +
				'<div class="mra-field"><label for="mra-orgSize">Size of your organization</label><select id="mra-orgSize" data-profile="orgSize">' + options(D.ORG_SIZES, p.orgSize, 'Select a range') + '</select></div>' +
			'</div>' +
			'<div class="mra-pair">' +
				'<div class="mra-field"><label for="mra-companyTenure">Time at this company</label><select id="mra-companyTenure" data-profile="companyTenure">' + options(D.TENURE_RANGES, p.companyTenure, 'Select a range') + '</select></div>' +
				'<div class="mra-field"><label for="mra-roleTenure">Time in current role</label><select id="mra-roleTenure" data-profile="roleTenure">' + options(D.TENURE_RANGES, p.roleTenure, 'Select a range') + '</select></div>' +
			'</div>' +
			'<div class="mra-nav">' +
				'<button type="button" class="mra-btn mra-btn--ghost" data-go="intro">Back</button>' +
				'<button type="button" class="mra-btn" id="mra-intake-continue"' + (profileComplete() ? '' : ' disabled') + '>Continue</button>' +
			'</div>';
	}

	function renderQuestion() {
		var q = ALL_QUESTIONS[state.current];
		var dim = dimLookup(q.dim);
		var part = isIndividualDim(q.dim) ? 'Part 1: About you' : 'Part 2: Your firm';
		var pct = Math.round((state.current / ALL_QUESTIONS.length) * 100);
		var selected = state.answers[state.current];
		var last = state.current === ALL_QUESTIONS.length - 1;
		return '' +
			'<div class="mra-progress">' +
				'<div class="mra-progress__meta"><span>Question ' + (state.current + 1) + ' of ' + ALL_QUESTIONS.length + '</span><span>' + pct + '%</span></div>' +
				'<div class="mra-progress__track"><div class="mra-progress__fill" style="width:' + pct + '%"></div></div>' +
			'</div>' +
			'<p class="mra-eyebrow">' + esc(part) + ' / ' + esc(dim.name) + '</p>' +
			'<h2 class="mra-question" id="mra-question">' + esc(q.text) + '</h2>' +
			'<div class="mra-options" role="radiogroup" aria-labelledby="mra-question">' +
				D.SCALE.map(function (s) {
					var on = selected === s.v;
					return '<button type="button" class="mra-option' + (on ? ' is-on' : '') + '" role="radio" aria-checked="' + on + '" data-answer="' + s.v + '"><span class="mra-option__mark"></span><span>' + esc(s.label) + '</span></button>';
				}).join('') +
			'</div>' +
			'<div class="mra-nav">' +
				(state.current > 0 ? '<button type="button" class="mra-btn mra-btn--ghost" id="mra-back">Back</button>' : '') +
				'<button type="button" class="mra-btn" id="mra-next"' + (selected === undefined ? ' disabled' : '') + '>' + (last ? 'Continue' : 'Next') + '</button>' +
			'</div>';
	}

	function renderReflection() {
		var r = state.reflection;
		return '' +
			'<p class="mra-eyebrow">One last thing</p>' +
			'<h2 class="mra-screen-title">How does change land for you?</h2>' +
			'<p style="margin-bottom:1.75rem">These are optional. Your answers appear in your results and are not sent anywhere.</p>' +
			'<div class="mra-field"><label for="mra-lastChange">When was the last time you experienced real change, at work or elsewhere?</label><textarea id="mra-lastChange" data-reflect="lastChange" maxlength="600" placeholder="A reorg, a new system, a new manager...">' + esc(r.lastChange) + '</textarea></div>' +
			'<div class="mra-field"><label for="mra-feltLike">What did that feel like?</label><textarea id="mra-feltLike" data-reflect="feltLike" maxlength="600" placeholder="Relief, anxiety, frustration, excitement...">' + esc(r.feltLike) + '</textarea></div>' +
			'<div class="mra-field"><span class="mra-legend" id="mra-needs-label">What do you need to be able to accept change? Select any that apply.</span>' +
				'<div class="mra-options" role="group" aria-labelledby="mra-needs-label">' +
					D.NEEDS_OPTIONS.map(function (n) {
						var on = r.needs.indexOf(n) !== -1;
						return '<button type="button" class="mra-option mra-option--check' + (on ? ' is-on' : '') + '" role="checkbox" aria-checked="' + on + '" data-need="' + esc(n) + '"><span class="mra-option__mark"></span><span>' + esc(n) + '</span></button>';
					}).join('') +
				'</div></div>' +
			'<div class="mra-field"><label for="mra-meaning">What does change mean for you?</label><textarea id="mra-meaning" data-reflect="meaning" maxlength="600" placeholder="In your own words...">' + esc(r.meaning) + '</textarea></div>' +
			'<div class="mra-nav">' +
				'<button type="button" class="mra-btn mra-btn--ghost" id="mra-reflection-back">Back</button>' +
				'<button type="button" class="mra-btn" id="mra-see-results">' + (LEAD ? 'Continue' : 'See my results') + '</button>' +
			'</div>';
	}

	function renderLead() {
		var l = state.lead;
		return '' +
			'<p class="mra-eyebrow">Your results are ready</p>' +
			'<h2 class="mra-screen-title">Where should we send a follow-up?</h2>' +
			'<p style="margin-bottom:1.75rem">Enter your details to see your scores and your plan. They go to Matters of Management with your two overall scores, so Rachel can follow up. Your individual answers are not sent.</p>' +
			'<div class="mra-pair">' +
				'<div class="mra-field"><label for="mra-lead-first">First name</label><input type="text" id="mra-lead-first" data-lead="firstName" autocomplete="given-name" maxlength="40" required value="' + esc(l.firstName) + '"></div>' +
				'<div class="mra-field"><label for="mra-lead-last">Last name</label><input type="text" id="mra-lead-last" data-lead="lastName" autocomplete="family-name" maxlength="80" required value="' + esc(l.lastName) + '"></div>' +
			'</div>' +
			'<div class="mra-field"><label for="mra-lead-firm">Firm (optional)</label><input type="text" id="mra-lead-firm" data-lead="firm" autocomplete="organization" maxlength="100" value="' + esc(l.firm) + '"></div>' +
			'<div class="mra-field"><label for="mra-lead-email">Work email</label><input type="email" id="mra-lead-email" data-lead="email" autocomplete="email" maxlength="100" required value="' + esc(l.email) + '"></div>' +
			'<div class="mra-nav">' +
				'<button type="button" class="mra-btn mra-btn--ghost" data-go="reflection">Back</button>' +
				'<button type="button" class="mra-btn" id="mra-lead-submit"' + (leadComplete() ? '' : ' disabled') + '>See my results</button>' +
			'</div>';
	}

	function renderDimBlocks(dims, scores) {
		return dims.map(function (d) {
			var score = scores[d.key];
			var band = bandFor(score);
			return '' +
				'<div class="mra-dim">' +
					'<div class="mra-dim__head"><h3>' + esc(d.name) + '</h3><span class="mra-dim__score">' + score.toFixed(1) + ' / 5</span></div>' +
					'<div class="mra-bar"><div class="mra-bar__fill" style="width:' + (score / 5) * 100 + '%;background:' + BAND_COLOR[band] + '"></div></div>' +
					'<p><span class="mra-chip mra-chip--' + band + '">' + BAND_LABEL[band] + '</span> ' + esc(D.RECOMMENDATIONS[d.key][band]) + '</p>' +
				'</div>';
		}).join('');
	}

	function renderSteps(steps) {
		return '<ol class="mra-steps">' + steps.map(function (s) {
			return '<li><div><span class="mra-when">' + esc(s.when) + '</span><p>' + esc(s.text) + '</p></div></li>';
		}).join('') + '</ol>';
	}

	function renderPlan(plan) {
		var priority = plan.priority.map(function (a) {
			return '' +
				'<div class="mra-area">' +
					'<div class="mra-area__top"><span class="mra-area__for">' + esc(a.who) + '</span><span class="mra-chip mra-chip--' + a.band + '">' + BAND_LABEL[a.band] + ', ' + a.score.toFixed(1) + ' / 5</span></div>' +
					'<h3>' + esc(a.name) + '</h3>' +
					'<p class="mra-area__goal">' + esc(a.goal) + '</p>' +
					renderSteps(a.steps) +
				'</div>';
		}).join('');
		var rest = plan.rest.map(function (a) {
			return '' +
				'<details class="mra-area">' +
					'<summary><span>' + esc(a.name) + '</span><span class="mra-chip mra-chip--' + a.band + '">' + BAND_LABEL[a.band] + ', ' + a.score.toFixed(1) + ' / 5</span></summary>' +
					'<p class="mra-area__goal"><span class="mra-area__for">' + esc(a.who) + '</span><br>' + esc(a.goal) + '</p>' +
					renderSteps(a.steps) +
				'</details>';
		}).join('');
		return '' +
			'<div class="mra-plan">' +
				'<p class="mra-eyebrow">Your plan</p>' +
				'<h2>Next steps to raise your score</h2>' +
				'<p>Every area has three steps chosen for the level you scored, each with a timeframe. Start with the two areas where you scored lowest, then work through the rest.</p>' +
				'<p class="mra-plan__sub">Start here</p>' + priority +
				'<p class="mra-plan__sub">The rest of your plan</p>' + rest +
				'<div class="mra-actions"><button type="button" class="mra-btn" id="mra-download">Download your plan (PDF)</button></div>' +
				'<p class="mra-status" id="mra-status" role="status">' + esc(state.status) + '</p>' +
			'</div>';
	}

	function renderResults() {
		var result = computeScores();
		var p = state.profile;
		var r = state.reflection;
		var youBand = bandFor(result.individualOverall);
		var firmBand = bandFor(result.firmOverall);
		var insight = D.ROLE_INSIGHT[p.role] || '';
		var hasReflection = r.lastChange || r.feltLike || r.meaning || r.needs.length > 0;
		var context = p.firstName.trim() + ', as a ' + labelFor(D.ROLES, p.role) + ' with ' + labelFor(D.EXPERIENCE_RANGES, p.experience) +
			' of experience (' + labelFor(D.TENURE_RANGES, p.companyTenure).toLowerCase() + ' at this company, ' + labelFor(D.TENURE_RANGES, p.roleTenure).toLowerCase() +
			' in this role) at a firm of ' + labelFor(D.ORG_SIZES, p.orgSize).toLowerCase() + ', here is where things stand.';
		var contact = CONTACT_URL
			? '<a class="mra-btn mra-btn--gold" href="' + esc(CONTACT_URL) + '">Start a conversation</a>'
			: '<a class="mra-btn mra-btn--gold" href="mailto:' + esc(CONTACT_EMAIL) + '?subject=AI%20Readiness%20Assessment%20follow-up">Email Rachel</a>';
		return '' +
			'<div class="mra-hero">' +
				'<p class="mra-eyebrow">Your results</p>' +
				'<' + TOP + '>Two scores: you, <em>and your firm.</em></' + TOP + '>' +
				'<p>' + esc(context) + '</p>' +
				'<div class="mra-scores">' +
					'<div class="mra-score"><p class="mra-score__label">Your own readiness</p><div class="mra-score__num">' + result.individualOverall.toFixed(1) + ' <small>/ 5</small></div><p class="mra-score__band">' + BAND_LABEL[youBand] + '</p></div>' +
					'<div class="mra-score"><p class="mra-score__label">Your firm\'s readiness</p><div class="mra-score__num">' + result.firmOverall.toFixed(1) + ' <small>/ 5</small></div><p class="mra-score__band">' + BAND_LABEL[firmBand] + '</p></div>' +
				'</div>' +
			'</div>' +
			'<div class="mra-section"><h2>Your own readiness</h2><p>' + esc(D.INDIVIDUAL_OVERALL_SUMMARY[youBand]) + '</p>' +
				'<div class="mra-dims">' + renderDimBlocks(D.INDIVIDUAL_DIMENSIONS, result.scores) + '</div></div>' +
			'<div class="mra-section"><h2>Your firm\'s readiness</h2><p>' + esc(D.OVERALL_SUMMARY[firmBand]) + '</p>' +
				'<div class="mra-dims">' + renderDimBlocks(D.FIRM_DIMENSIONS, result.scores) + '</div>' +
				(insight ? '<p class="mra-quote" style="margin-top:1.25rem"><span>From where you sit</span>' + esc(insight) + '</p>' : '') + '</div>' +
			(hasReflection ? '<div class="mra-section"><h2>In your own words</h2>' +
				(r.meaning ? '<p class="mra-quote"><span>What change means to you</span>' + esc(r.meaning) + '</p>' : '') +
				(r.feltLike ? '<p class="mra-quote"><span>What your last experience of change felt like</span>' + esc(r.feltLike) + '</p>' : '') +
				(r.needs.length ? '<p>To accept change well, you told us you need: <strong>' + esc(r.needs.join(', ').toLowerCase()) + '</strong>.</p>' : '') +
				'</div>' : '') +
			renderPlan(buildPlan(result)) +
			'<div class="mra-cta"><h2>Want to talk through what this means for your firm?</h2>' +
				'<p>These results are a starting point. Rachel works with firm leaders to turn a readiness picture like this into a plan the firm can carry out.</p>' +
				contact +
				'<p style="margin:1rem 0 0;font-size:0.875rem">Or write to <a href="mailto:' + esc(CONTACT_EMAIL) + '">' + esc(CONTACT_EMAIL) + '</a></p>' +
			'</div>' +
			'<p class="mra-foot"><button type="button" class="mra-link" id="mra-restart">Retake the assessment</button></p>';
	}

	function renderDashboard() {
		var back = '<div class="mra-nav"><button type="button" class="mra-btn mra-btn--ghost" data-go="intro">Back</button></div>';
		if (state.dashboardLoading) {
			return '<p class="mra-eyebrow">Team dashboard</p><p>Loading results...</p>';
		}
		if (state.dashboardError) {
			return '<p class="mra-eyebrow">Team dashboard</p><h2 class="mra-screen-title">Results could not be loaded</h2><p>Check that the connected Google Sheet is still shared and reachable, then try again.</p>' + back;
		}
		var rows = state.dashboardRows || [];
		if (!rows.length) {
			return '<p class="mra-eyebrow">Team dashboard</p><h2 class="mra-screen-title">No submissions yet</h2><p>Once people complete the assessment, results are grouped here by role.</p>' + back;
		}
		var overallYou = rows.reduce(function (s, r) { return s + (Number(r.individualOverall) || 0); }, 0) / rows.length;
		var overallFirm = rows.reduce(function (s, r) { return s + (Number(r.firmOverall) || 0); }, 0) / rows.length;
		function bar(value) {
			return '<div class="mra-bar"><div class="mra-bar__fill" style="width:' + (value / 5) * 100 + '%;background:' + BAND_COLOR[bandFor(value)] + '"></div></div>';
		}
		var blocks = aggregateByRole(rows).map(function (g) {
			return '' +
				'<div class="mra-dim">' +
					'<div class="mra-dim__head"><h3>' + esc(labelFor(D.ROLES, g.role) || g.role) + '</h3><span class="mra-dim__score">' + g.count + (g.count === 1 ? ' response' : ' responses') + '</span></div>' +
					'<p style="font-size:0.875rem;margin-bottom:0.35rem">Individual readiness: ' + g.avgIndividual.toFixed(1) + ' / 5</p>' + bar(g.avgIndividual) +
					'<p style="font-size:0.875rem;margin-bottom:0.35rem">Firm readiness, as this group sees it: ' + g.avgFirm.toFixed(1) + ' / 5</p>' + bar(g.avgFirm) +
				'</div>';
		}).join('');
		return '' +
			'<p class="mra-eyebrow">Team dashboard</p>' +
			'<h2 class="mra-screen-title">Readiness by role</h2>' +
			'<p>' + rows.length + (rows.length === 1 ? ' respondent' : ' respondents') + '. Average individual readiness ' + overallYou.toFixed(1) + ' / 5, firm readiness ' + overallFirm.toFixed(1) + ' / 5.</p>' +
			'<div class="mra-dims">' + blocks + '</div>' + back;
	}

	/* ---------- PDF ----------
	   A small PDF writer: text in the standard Helvetica fonts plus filled
	   rectangles. No library is loaded, so the file is built in the browser
	   and nothing leaves the page. */

	var HELV = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];
	var WINANSI = { 0x2018: 0x91, 0x2019: 0x92, 0x201c: 0x93, 0x201d: 0x94, 0x2013: 0x96, 0x2014: 0x97, 0x2022: 0x95, 0x2026: 0x85, 0x20ac: 0x80 };

	function pdfCode(ch) {
		var code = ch.charCodeAt(0);
		if (WINANSI[code]) { return WINANSI[code]; }
		if (code === 0x0a || code === 0x0d || code === 0x09) { return 0x20; }
		if ((code >= 0x20 && code <= 0x7e) || (code >= 0xa0 && code <= 0xff)) { return code; }
		return 0x3f;
	}

	function pdfHex(text) {
		var out = '';
		for (var i = 0; i < text.length; i++) {
			var code = pdfCode(text.charAt(i));
			out += (code < 16 ? '0' : '') + code.toString(16);
		}
		return '<' + out + '>';
	}

	function pdfWidth(text, size, bold) {
		var total = 0;
		for (var i = 0; i < text.length; i++) {
			var code = pdfCode(text.charAt(i));
			total += (code >= 32 && code <= 126) ? HELV[code - 32] : 556;
		}
		return (total / 1000) * size * (bold ? 1.08 : 1);
	}

	function pdfWrap(text, maxWidth, size, bold) {
		var words = String(text).replace(/\s+/g, ' ').trim().split(' ');
		var lines = [];
		var line = '';
		words.forEach(function (word) {
			var attempt = line ? line + ' ' + word : word;
			if (line && pdfWidth(attempt, size, bold) > maxWidth) {
				lines.push(line);
				line = word;
			} else {
				line = attempt;
			}
		});
		if (line) { lines.push(line); }
		return lines;
	}

	function buildPdf() {
		var W = 612;
		var H = 792;
		var M = 54;
		var INNER = W - M * 2;
		var C = {
			green: '0.075 0.325 0.243', gold: '0.949 0.725 0.231', ink: '0.149 0.157 0.137', stone: '0.333 0.341 0.31',
			sage: '0.875 0.918 0.89', cream: '0.953 0.953 0.925', low: '0.706 0.325 0.165', white: '1 1 1', line: '0.851 0.855 0.812'
		};
		var BAND_PDF = { building: C.low, progressing: C.gold, leading: C.green };
		var pages = [];
		var ops;
		var y;

		function newPage() { ops = []; pages.push(ops); y = M; }
		function rect(x, top, w, h, color) { ops.push(color + ' rg ' + x.toFixed(2) + ' ' + (H - top - h).toFixed(2) + ' ' + w.toFixed(2) + ' ' + h.toFixed(2) + ' re f'); }
		function text(str, x, baseline, size, bold, color) {
			ops.push('BT /' + (bold ? 'F2' : 'F1') + ' ' + size + ' Tf ' + (color || C.ink) + ' rg ' + x.toFixed(2) + ' ' + (H - baseline).toFixed(2) + ' Td ' + pdfHex(str) + ' Tj ET');
		}
		function need(height) { if (y + height > H - M - 24) { newPage(); } }
		function para(str, opts) {
			opts = opts || {};
			var size = opts.size || 10.5;
			var lead = opts.lead || size * 1.42;
			var x = opts.x || M;
			var width = opts.width || (W - M - x);
			pdfWrap(str, width, size, opts.bold).forEach(function (line) {
				need(lead);
				text(line, x, y + size, size, opts.bold, opts.color || C.ink);
				y += lead;
			});
			y += opts.after === undefined ? 6 : opts.after;
		}
		function heading(str, keepWith) {
			need(54 + (keepWith || 0));
			y += 12;
			text(str, M, y + 17, 17, true, C.ink);
			y += 30;
		}

		var result = computeScores();
		var plan = buildPlan(result);
		var p = state.profile;
		var r = state.reflection;
		var name = p.firstName.trim();
		var today = new Date();
		var dateText = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'][today.getMonth()] + ' ' + today.getDate() + ', ' + today.getFullYear();

		/* Cover band */
		newPage();
		rect(0, 0, W, 156, C.green);
		text('MATTERS OF MANAGEMENT', M, 52, 9, true, C.gold);
		text('AI Readiness Assessment', M, 90, 27, true, C.white);
		text('Results and plan for ' + name, M, 114, 13, false, C.white);
		text('Prepared ' + dateText, M, 134, 9.5, false, '0.812 0.847 0.816');
		y = 182;

		para(labelFor(D.ROLES, p.role) + ', ' + labelFor(D.EXPERIENCE_RANGES, p.experience) + ' of experience. ' + labelFor(D.TENURE_RANGES, p.companyTenure) + ' at this company, ' +
			labelFor(D.TENURE_RANGES, p.roleTenure).toLowerCase() + ' in this role. Firm size: ' + labelFor(D.ORG_SIZES, p.orgSize).toLowerCase() + '.', { color: C.stone, after: 14 });

		/* Two headline scores */
		var boxW = (INNER - 12) / 2;
		[['YOUR OWN READINESS', result.individualOverall], ['YOUR FIRM\'S READINESS', result.firmOverall]].forEach(function (item, i) {
			var x = M + i * (boxW + 12);
			rect(x, y, boxW, 84, C.cream);
			rect(x, y, 4, 84, BAND_PDF[bandFor(item[1])]);
			text(item[0], x + 16, y + 22, 8, true, C.green);
			text(item[1].toFixed(1) + ' / 5', x + 16, y + 54, 26, true, C.ink);
			text(BAND_LABEL[bandFor(item[1])], x + 16, y + 72, 10.5, false, C.stone);
		});
		y += 104;

		/* Scores by area */
		heading('Where you stand');
		[['You', D.INDIVIDUAL_DIMENSIONS], ['Your firm', D.FIRM_DIMENSIONS]].forEach(function (group) {
			need(24);
			text(group[0].toUpperCase(), M, y + 8, 8, true, C.green);
			y += 16;
			group[1].forEach(function (d) {
				var score = result.scores[d.key];
				var band = bandFor(score);
				need(30);
				text(d.name, M, y + 10, 10.5, true, C.ink);
				text(BAND_LABEL[band], M + 190, y + 10, 9.5, false, C.stone);
				text(score.toFixed(1) + ' / 5', W - M - pdfWidth(score.toFixed(1) + ' / 5', 10.5, true), y + 10, 10.5, true, C.ink);
				rect(M, y + 16, INNER, 5, C.sage);
				rect(M, y + 16, INNER * (score / 5), 5, BAND_PDF[band]);
				y += 30;
			});
			y += 6;
		});

		/* The plan */
		heading('Your plan: next steps to raise your score', 190);
		para('Every area has three steps chosen for the level you scored, each with a timeframe. Start with the two areas where you scored lowest, then work through the rest.', { color: C.stone, after: 10 });

		function area(a, label) {
			need(190);
			rect(M, y, INNER, 1, C.line);
			y += 14;
			text(label.toUpperCase(), M, y + 8, 8, true, C.green);
			y += 16;
			text(a.name, M, y + 13, 13.5, true, C.ink);
			var tag = BAND_LABEL[a.band] + ', ' + a.score.toFixed(1) + ' / 5';
			text(tag, W - M - pdfWidth(tag, 9.5, false), y + 13, 9.5, false, C.stone);
			y += 22;
			para(a.goal, { size: 9.5, color: C.stone, after: 8 });
			a.steps.forEach(function (step, i) {
				var lines = pdfWrap(step.text, INNER - 30, 10.5, false);
				need(16 + lines.length * 15);
				rect(M, y, 18, 18, C.gold);
				text(String(i + 1), M + 9 - pdfWidth(String(i + 1), 10, true) / 2, y + 13, 10, true, C.ink);
				text(step.when.toUpperCase(), M + 30, y + 8, 7.5, true, C.green);
				y += 13;
				lines.forEach(function (line) {
					text(line, M + 30, y + 10.5, 10.5, false, C.ink);
					y += 15;
				});
				y += 7;
			});
			y += 6;
		}
		plan.priority.forEach(function (a) { area(a, 'Start here / ' + a.who); });
		plan.rest.forEach(function (a) { area(a, a.who); });

		/* Reflection, if the person wrote any */
		if (r.meaning || r.feltLike || r.needs.length) {
			heading('In your own words');
			if (r.meaning) { para('What change means to you', { size: 9, bold: true, color: C.green, after: 2 }); para(r.meaning, { after: 10 }); }
			if (r.feltLike) { para('What your last experience of change felt like', { size: 9, bold: true, color: C.green, after: 2 }); para(r.feltLike, { after: 10 }); }
			if (r.needs.length) { para('What you need to accept change well', { size: 9, bold: true, color: C.green, after: 2 }); para(r.needs.join(', ') + '.', { after: 10 }); }
		}

		/* Closing */
		need(96);
		y += 10;
		rect(M, y, INNER, 78, C.ink);
		text('Want to talk through what this means for your firm?', M + 18, y + 30, 13, true, C.white);
		text('These results are a starting point. Rachel works with firm leaders to turn them into a plan.', M + 18, y + 48, 9.5, false, '0.89 0.894 0.863');
		text(CONTACT_EMAIL, M + 18, y + 64, 10, true, C.gold);
		y += 90;

		/* Page footers */
		pages.forEach(function (pageOps, i) {
			ops = pageOps;
			rect(M, H - 44, INNER, 0.75, C.line);
			text('Matters of Management  |  AI Readiness Assessment', M, H - 30, 8, false, C.stone);
			var num = 'Page ' + (i + 1) + ' of ' + pages.length;
			text(num, W - M - pdfWidth(num, 8, false), H - 30, 8, false, C.stone);
		});

		/* Assemble the file */
		var objects = [];
		objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
		objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
		var kids = [];
		pages.forEach(function (pageOps, i) {
			var pageId = 5 + i * 2;
			var stream = pageOps.join('\n');
			kids.push(pageId + ' 0 R');
			objects[pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + W + ' ' + H + '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' + (pageId + 1) + ' 0 R >>';
			objects[pageId + 1] = '<< /Length ' + stream.length + ' >>\nstream\n' + stream + '\nendstream';
		});
		objects[2] = '<< /Type /Pages /Kids [' + kids.join(' ') + '] /Count ' + pages.length + ' >>';

		var file = '%PDF-1.4\n';
		var offsets = [];
		for (var id = 1; id < objects.length; id++) {
			offsets[id] = file.length;
			file += id + ' 0 obj\n' + objects[id] + '\nendobj\n';
		}
		var xref = file.length;
		file += 'xref\n0 ' + objects.length + '\n0000000000 65535 f \n';
		for (var n = 1; n < objects.length; n++) {
			file += ('0000000000' + offsets[n]).slice(-10) + ' 00000 n \n';
		}
		file += 'trailer\n<< /Size ' + objects.length + ' /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF\n';

		var bytes = new Uint8Array(file.length);
		for (var b = 0; b < file.length; b++) { bytes[b] = file.charCodeAt(b) & 0xff; }
		return bytes;
	}

	function setStatus(message) {
		state.status = message;
		var el = document.getElementById('mra-status');
		if (el) { el.textContent = message; }
	}

	function downloadPdf() {
		var filename = 'ai-readiness-plan.pdf';
		var blob;
		try {
			blob = new Blob([buildPdf()], { type: 'application/pdf' });
		} catch (e) {
			setStatus('The PDF could not be created. Please try again.');
			return;
		}

		/* Inside Claude a page cannot start a download itself; it asks the host to save the file. */
		if (window.claude && typeof window.claude.use === 'function') {
			setStatus('Preparing your PDF...');
			window.claude.use('downloads').then(function (downloads) {
				if (!downloads) {
					setStatus('Saving a file is not available in this view. Open the assessment in a browser to download your plan.');
					return null;
				}
				return downloads.save({ filename: filename, data: blob }).then(function () { setStatus('Your plan was saved as ' + filename + '.'); });
			}).catch(function (error) {
				setStatus(error && error.code === 'declined' ? 'Download cancelled.' : 'The PDF could not be saved here. Open the assessment in a browser to download your plan.');
			});
			return;
		}

		var url = URL.createObjectURL(blob);
		var link = document.createElement('a');
		link.href = url;
		link.download = filename;
		document.body.appendChild(link);
		link.click();
		link.remove();
		setTimeout(function () { URL.revokeObjectURL(url); }, 5000);
		setStatus('Your plan was downloaded as ' + filename + '.');
	}

	/* ---------- wiring ---------- */

	function go(screen) {
		state.screen = screen;
		render();
		if (app.getBoundingClientRect().top < 0) { app.scrollIntoView(); }
	}

	function render() {
		var html;
		if (state.screen === 'intro') { html = renderIntro(); }
		else if (state.screen === 'intake') { html = renderIntake(); }
		else if (state.screen === 'question') { html = renderQuestion(); }
		else if (state.screen === 'reflection') { html = renderReflection(); }
		else if (state.screen === 'lead') { html = renderLead(); }
		else if (state.screen === 'dashboard') { html = renderDashboard(); }
		else { html = renderResults(); }
		app.innerHTML = html;
	}

	function onClick(event) {
		var el = event.target.closest('button, a');
		if (!el || !app.contains(el)) { return; }

		if (el.hasAttribute('data-go')) {
			var target = el.getAttribute('data-go');
			if (target === 'dashboard') { state.screen = 'dashboard'; loadDashboard(); return; }
			go(target);
			return;
		}
		if (el.hasAttribute('data-answer')) {
			state.answers[state.current] = parseInt(el.getAttribute('data-answer'), 10);
			render();
			var next = document.getElementById('mra-next');
			if (next) { next.focus(); }
			return;
		}
		if (el.hasAttribute('data-need')) {
			var need = el.getAttribute('data-need');
			var at = state.reflection.needs.indexOf(need);
			if (at === -1) { state.reflection.needs.push(need); } else { state.reflection.needs.splice(at, 1); }
			el.classList.toggle('is-on', at === -1);
			el.setAttribute('aria-checked', String(at === -1));
			return;
		}

		switch (el.id) {
			case 'mra-intake-continue':
				if (profileComplete()) { state.current = 0; go('question'); }
				break;
			case 'mra-back':
				state.current -= 1;
				render();
				break;
			case 'mra-next':
				if (state.answers[state.current] === undefined) { return; }
				if (state.current === ALL_QUESTIONS.length - 1) { go('reflection'); } else { state.current += 1; render(); }
				break;
			case 'mra-reflection-back':
				state.current = ALL_QUESTIONS.length - 1;
				go('question');
				break;
			case 'mra-see-results':
				if (LEAD && !leadSentThisSession) {
					if (!state.lead.firstName) { state.lead.firstName = state.profile.firstName.trim(); }
					go('lead');
					break;
				}
				showResults();
				break;
			case 'mra-lead-submit':
				if (!leadComplete()) { return; }
				sendLead(computeScores());
				showResults();
				break;
			case 'mra-download':
				downloadPdf();
				break;
			case 'mra-restart':
				state = freshState();
				go('intro');
				break;
		}
	}

	function showResults() {
				var result = computeScores();
				var individualScores = {};
				var firmScores = {};
				D.INDIVIDUAL_DIMENSIONS.forEach(function (d) { individualScores[d.key] = result.scores[d.key]; });
				D.FIRM_DIMENSIONS.forEach(function (d) { firmScores[d.key] = result.scores[d.key]; });
				submitResult({
					role: state.profile.role,
					experience: state.profile.experience,
					orgSize: state.profile.orgSize,
					companyTenure: state.profile.companyTenure,
					roleTenure: state.profile.roleTenure,
					individualOverall: result.individualOverall,
					firmOverall: result.firmOverall,
					individualScores: individualScores,
					firmScores: firmScores,
					submittedAt: new Date().toISOString()
				});
				state.status = '';
				go('results');
	}

	function onInput(event) {
		var el = event.target;
		if (el.hasAttribute('data-profile')) {
			state.profile[el.getAttribute('data-profile')] = el.value;
			var button = document.getElementById('mra-intake-continue');
			if (button) { button.disabled = !profileComplete(); }
		}
		if (el.hasAttribute('data-lead')) {
			state.lead[el.getAttribute('data-lead')] = el.value;
			var submit = document.getElementById('mra-lead-submit');
			if (submit) { submit.disabled = !leadComplete(); }
		}
		if (el.hasAttribute('data-reflect')) {
			state.reflection[el.getAttribute('data-reflect')] = el.value;
		}
	}

	function start() {
		app = document.getElementById('mra-app');
		if (!app || !D) { return; }
		state = freshState();
		app.addEventListener('click', onClick);
		app.addEventListener('input', onInput);
		app.addEventListener('change', onInput);
		render();
	}

	/* For checks and for anyone scripting the tool. */
	window.MRA = { buildPdf: buildPdf, getState: function () { return state; } };

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
