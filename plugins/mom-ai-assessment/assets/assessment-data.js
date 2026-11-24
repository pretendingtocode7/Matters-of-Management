/* AI Readiness Assessment: questions, scoring bands and the plan library.
   Edit wording here. Every area has three steps for each of the three levels. */
window.MRA_DATA = (function () {
	'use strict';

	var FIRM_DIMENSIONS = [
		{ key: 'leadership', name: 'Leadership & Mindset' },
		{ key: 'workforce', name: 'Workforce & Talent' },
		{ key: 'process', name: 'Process & Technology' },
		{ key: 'governance', name: 'Governance & Risk' },
		{ key: 'client', name: 'Client-Facing Impact' }
	];

	var INDIVIDUAL_DIMENSIONS = [
		{ key: 'personal_change', name: 'Your Change Readiness' },
		{ key: 'personal_ai', name: 'Your AI Confidence' }
	];

	var INDIVIDUAL_QUESTIONS = [
		{ dim: 'personal_change', text: "I generally feel steady, not anxious, when something at work changes." },
		{ dim: 'personal_change', text: "I've adapted well to major changes at my company in the past." },
		{ dim: 'personal_change', text: "I feel like I have enough say in changes that affect my day-to-day work." },

		{ dim: 'personal_ai', text: "I feel confident using AI tools in my current role." },
		{ dim: 'personal_ai', text: "I've taken the initiative to learn about AI tools relevant to my work, without being told to." },
		{ dim: 'personal_ai', text: "I don't feel that my job security is threatened by AI adoption at my firm." }
	];

	var FIRM_QUESTIONS = [
		{ dim: 'leadership', text: "Our firm's leadership actively champions AI adoption, rather than leaving it to individual teams." },
		{ dim: 'leadership', text: "Partners and senior leaders have taken time to build their own understanding of AI, not just delegate it." },
		{ dim: 'leadership', text: "We have a clear point of view on how AI fits our firm's strategy, not just isolated pilot projects." },
		{ dim: 'leadership', text: "Leadership communicates openly with staff about how AI may change roles and workflows." },

		{ dim: 'workforce', text: "Our people feel confident, not threatened, when new AI tools are introduced." },
		{ dim: 'workforce', text: "We've identified which skills our team will need to develop as AI takes on more routine work." },
		{ dim: 'workforce', text: "Employees have a clear channel to raise concerns or ideas about AI adoption." },
		{ dim: 'workforce', text: "We have a plan for how AI changes what we look for when hiring and developing talent." },

		{ dim: 'process', text: "Our core systems and data are organized well enough to support AI tools effectively." },
		{ dim: 'process', text: "We have piloted or implemented at least one AI tool in a real workflow, not just discussed it." },
		{ dim: 'process', text: "We have a defined process for evaluating and approving new AI tools before rollout." },
		{ dim: 'process', text: "Operations and practice leaders collaborate closely on AI-related decisions." },

		{ dim: 'governance', text: "We have clear policies on client data use, confidentiality, and AI tools." },
		{ dim: 'governance', text: "We understand our professional and regulatory obligations related to AI use in our work." },
		{ dim: 'governance', text: "There is a defined owner accountable for AI governance and risk oversight." },
		{ dim: 'governance', text: "We regularly review AI-related risks as part of our overall risk management process." },

		{ dim: 'client', text: "We've thought through how AI will change the way we deliver value to clients." },
		{ dim: 'client', text: "Clients have visibility into where and how we use AI in serving them." },
		{ dim: 'client', text: "We see AI as a way to deepen client relationships, not just cut costs." },
		{ dim: 'client', text: "We have real examples of AI improving turnaround time or service quality for clients today." }
	];

	var ROLES = [
		{ v: 'admin', label: 'Admin / Support Staff' },
		{ v: 'bookkeeper', label: 'Bookkeeper' },
		{ v: 'staff_accountant', label: 'Staff Accountant' },
		{ v: 'senior_accountant', label: 'Senior Accountant' },
		{ v: 'tax_accountant', label: 'Tax Accountant' },
		{ v: 'audit_accountant', label: 'Audit Accountant' },
		{ v: 'cas', label: 'CAS (Client Accounting Services)' },
		{ v: 'advisory', label: 'Advisory' },
		{ v: 'manager', label: 'Manager' },
		{ v: 'senior_manager', label: 'Senior Manager' },
		{ v: 'partner', label: 'Partner' },
		{ v: 'administrator', label: 'Firm Administrator / Practice Manager' },
		{ v: 'hr', label: 'Human Resources' },
		{ v: 'executive', label: 'Executive / C-Suite' }
	];

	var EXPERIENCE_RANGES = [
		{ v: '0-2', label: '0–2 years' },
		{ v: '3-5', label: '3–5 years' },
		{ v: '6-10', label: '6–10 years' },
		{ v: '11-15', label: '11–15 years' },
		{ v: '16+', label: '16+ years' }
	];

	var ORG_SIZES = [
		{ v: 'micro', label: 'Fewer than 10 employees' },
		{ v: 'small', label: '10–49 employees' },
		{ v: 'mid', label: '50–99 employees' },
		{ v: 'large', label: '100–249 employees' },
		{ v: 'enterprise', label: '250+ employees' }
	];

	var TENURE_RANGES = [
		{ v: '<1', label: 'Less than 1 year' },
		{ v: '1-2', label: '1–2 years' },
		{ v: '3-5', label: '3–5 years' },
		{ v: '6-10', label: '6–10 years' },
		{ v: '10+', label: '10+ years' }
	];

	var NEEDS_OPTIONS = [
		'More communication',
		'More time to adjust',
		'More involvement in the decision',
		'More training or support',
		'A clearer reason for the change',
		'Trust that leadership has thought it through'
	];

	var ROLE_INSIGHT = {
		admin: "For admin and support roles, the biggest AI wins usually show up in reducing repetitive, low-value tasks — worth flagging where that's already happening in your firm.",
		bookkeeper: "For bookkeeping work, AI readiness often comes down to trust in automated categorization and reconciliation — worth naming where you still double-check everything by hand.",
		staff_accountant: "As a staff accountant, you're often closest to where AI tools actually touch the work day to day — your view on the process and technology dimension above is a real signal.",
		senior_accountant: "As a senior accountant, you're often the bridge between how leadership talks about AI and how the work actually gets done — that gap is worth naming if you feel it.",
		tax_accountant: "In tax work, governance and accuracy concerns often dominate how AI gets adopted — the governance dimension above is worth a second look through that lens.",
		audit_accountant: "In audit, AI adoption runs into professional skepticism and documentation standards fastest — the governance and process dimensions above are usually where that shows up.",
		cas: "In CAS, process and technology readiness compounds fastest — small gaps there tend to show up directly in client-facing service quality.",
		advisory: "In advisory work, the client-facing dimension above often determines whether AI becomes a real differentiator or just an internal efficiency play.",
		manager: "As a manager, you're often translating firm-level AI strategy into what your team actually does differently — the leadership and workforce dimensions above are worth revisiting with that lens.",
		senior_manager: "As a senior manager, you likely see both the strategic intent and the day-to-day friction of AI adoption — where those two views disagree is worth flagging to leadership directly.",
		partner: "As a partner, the leadership dimension above is the one only you and your fellow partners can move — no initiative outruns partner conviction.",
		administrator: "Administrators often see governance and process gaps before anyone else does — worth comparing your view here to what leadership reports.",
		hr: "As HR, you're often the one absorbing staff anxiety about AI first — the leadership and workforce dimensions above are worth revisiting with that lens.",
		executive: "At the executive level, the real test isn't the score above — it's whether governance and workforce readiness are moving at the same pace as your strategic ambition."
	};

	var SCALE = [
		{ v: 1, label: 'Strongly disagree' },
		{ v: 2, label: 'Disagree' },
		{ v: 3, label: 'Neutral' },
		{ v: 4, label: 'Agree' },
		{ v: 5, label: 'Strongly agree' }
	];

	var RECOMMENDATIONS = {
		personal_change: {
			building: "Change readiness is something you can build, not just something you have. Notice what specifically feels most unsettling — usually it's loss of control or the unknown — and ask directly for that piece next time.",
			progressing: "You handle change reasonably well already. Asking for a specific role in decisions, not just information about them, tends to move this further.",
			leading: "You're likely someone others look to during transitions. That's worth naming to your manager — it's a real asset during any firm-wide change effort."
		},
		personal_ai: {
			building: "Right now AI probably feels like something happening to your role rather than something you're shaping. Start small: pick one real task this month and try an AI tool on it yourself.",
			progressing: "You've started building AI fluency on your own initiative. Telling your manager what you've tried turns individual comfort into a firm-wide asset.",
			leading: "You're ahead of most peers on personal AI confidence. Consider whether you could be an informal resource for others adjusting more slowly."
		},
		leadership: {
			building: "AI readiness starts at the top. Carve out dedicated time for partners to build real fluency with AI, and start naming a point of view on how it fits your strategy.",
			progressing: "Leadership is engaged, but staff need to hear it directly and often. Make AI a standing topic in partner and team communications, not a one-time announcement.",
			leading: "Leadership is setting the tone well. The next step is making sure that conviction reaches every practice group consistently, not just the ones already engaged."
		},
		workforce: {
			building: "Uncertainty about AI is often really uncertainty about job security. Start with transparent conversations about what's changing, and involve staff early in choosing tools.",
			progressing: "You're building comfort with AI, but skill-building often lags behind tool adoption. Map the specific new skills your team needs and build them into training and hiring criteria.",
			leading: "Your people are engaged and skilled. Formalize this as a talent differentiator — it's a real recruiting and retention advantage in this market."
		},
		process: {
			building: "Before scaling AI, invest in the data and systems foundation underneath it. One well-run pilot will teach you more than five simultaneous experiments.",
			progressing: "You have real pilots underway. Formalize an evaluation and approval process so adoption scales safely rather than tool-by-tool improvisation.",
			leading: "Your infrastructure and process discipline are strong. Consider whether operations and practice leadership are aligned closely enough to keep pace with what's next."
		},
		governance: {
			building: "This is the highest-risk gap to leave open. Establish clear policies on client data and AI use now, before adoption outpaces oversight.",
			progressing: "Policies exist — the next step is a named owner accountable for AI governance, so oversight doesn't rely on ad hoc judgment calls.",
			leading: "Governance is a genuine strength. Keep it current — AI-related regulatory guidance in professional services is moving quickly."
		},
		client: {
			building: "Start by identifying one place AI could visibly improve turnaround time or quality for clients — a concrete example does more than any strategy memo.",
			progressing: "You have real examples of AI improving delivery. Start being transparent with clients about it — most firms underestimate how much clients value that openness.",
			leading: "AI is genuinely strengthening client relationships here. This is a differentiator worth featuring in your business development story."
		}
	};

	var NEXT_STEPS = {
		personal_change: {
			building: [
				{ when: 'This week', text: "Name your specific time trap: notice whether change usually costs you a sense of control, certainty, or time — so you can catch it in the moment next time." },
				{ when: 'This month', text: "Ask for one small role in a decision currently affecting your work, rather than just information about it after the fact." },
				{ when: 'This quarter', text: "Look back at your last three reactions to change at work and find the pattern — that's what you're actually working on." }
			],
			progressing: [
				{ when: 'This week', text: "Pick one change in motion at your firm right now and ask your manager directly what role you can play in shaping it." },
				{ when: 'This month', text: "Check in with a colleague who's struggling with a current change — steadying someone else tends to steady you too." },
				{ when: 'This quarter', text: "Volunteer for a visible role on the next firm-wide change initiative you hear about." }
			],
			leading: [
				{ when: 'This week', text: "Tell your manager directly that you're comfortable leading others through change — make the asset visible, not assumed." },
				{ when: 'This month', text: "Offer to informally support one person who's finding a current change difficult." },
				{ when: 'This quarter', text: "Ask to be looped into change planning earlier, not just execution, given your track record." }
			]
		},
		personal_ai: {
			building: [
				{ when: 'This week', text: "Pick one task you do weekly and try an AI tool on it once, just to see what happens." },
				{ when: 'This month', text: "Spend 30 minutes exploring your firm's approved AI tools rather than waiting for formal training." },
				{ when: 'This quarter', text: "Ask a colleague who's more comfortable with AI to walk you through how they actually use it on real work." }
			],
			progressing: [
				{ when: 'This week', text: "Write down the two tasks where AI has saved you the most time so far — you'll want the specifics later." },
				{ when: 'This month', text: "Share one real AI use case with your manager or team, so it becomes normal rather than a side experiment." },
				{ when: 'This quarter', text: "Try one AI tool outside what you already use, in an area of your work you haven't tested yet." }
			],
			leading: [
				{ when: 'This week', text: "Offer to show one colleague how you use an AI tool on a real task." },
				{ when: 'This month', text: "Propose becoming an informal go-to resource for AI questions on your team." },
				{ when: 'This quarter', text: "Bring one workflow improvement idea to leadership, based on what you've learned using AI yourself." }
			]
		},
		leadership: {
			building: [
				{ when: 'This week', text: "Block time on the leadership calendar to discuss AI adoption as its own strategic topic, not a side conversation." },
				{ when: 'This month', text: "Have each partner try one AI tool personally, on a real piece of client or firm work." },
				{ when: 'This quarter', text: "Draft a one-page point of view on how AI fits the firm's 3-year strategy and share it with staff." }
			],
			progressing: [
				{ when: 'This week', text: "Add an AI update as a standing agenda item in your next all-staff or team meeting." },
				{ when: 'This month', text: "Have a leader share one specific, real example of how they've personally used AI." },
				{ when: 'This quarter', text: "Survey staff on what they still don't understand about the firm's AI direction, and close that gap directly." }
			],
			leading: [
				{ when: 'This week', text: "Identify which practice groups haven't fully absorbed the firm's AI direction yet." },
				{ when: 'This month', text: "Pair a leader from a strong-adoption group with one from a lagging group." },
				{ when: 'This quarter', text: "Formalize your AI leadership approach into something you can showcase externally, to clients or recruits." }
			]
		},
		workforce: {
			building: [
				{ when: 'This week', text: "Ask three staff members, informally, what worries them most about AI at the firm." },
				{ when: 'This month', text: "Create one clear channel — a recurring open Q&A, a Slack channel — for AI questions and concerns." },
				{ when: 'This quarter', text: "Map which skills your team will need in 12 months and compare it honestly to your current training plan." }
			],
			progressing: [
				{ when: 'This week', text: "Identify the one skill gap showing up most often in staff feedback on AI tools." },
				{ when: 'This month', text: "Build that skill explicitly into your next training cycle or onboarding materials." },
				{ when: 'This quarter', text: "Build AI fluency into how you evaluate and hire for at least one role." }
			],
			leading: [
				{ when: 'This week', text: "Document what's working in your AI training approach so it's repeatable, not tribal knowledge." },
				{ when: 'This month', text: "Use your team's AI comfort as a specific, concrete point in recruiting conversations." },
				{ when: 'This quarter', text: "Formalize a mentorship pairing between your most and least AI-confident staff." }
			]
		},
		process: {
			building: [
				{ when: 'This week', text: "Pick one specific, low-risk workflow to pilot a single AI tool on this month." },
				{ when: 'This month', text: "Audit whether your core systems and data are clean enough to support that pilot, and fix what's blocking it." },
				{ when: 'This quarter', text: "Run that one pilot to completion and document what you learned before starting a second one." }
			],
			progressing: [
				{ when: 'This week', text: "List every AI tool currently in use across the firm, even the informal ones." },
				{ when: 'This month', text: "Draft a one-page evaluation checklist for approving new AI tools going forward." },
				{ when: 'This quarter', text: "Set a recurring meeting between operations and practice leadership specifically on AI tooling decisions." }
			],
			leading: [
				{ when: 'This week', text: "Document your evaluation and approval process so it can scale past its current owner." },
				{ when: 'This month', text: "Audit your last three AI tool decisions for consistency with that process." },
				{ when: 'This quarter', text: "Share your process internally as a model for other operational decisions." }
			]
		},
		governance: {
			building: [
				{ when: 'This week', text: "Draft a one-page policy on client data use and confidentiality with AI tools, even a rough first version." },
				{ when: 'This month', text: "Confirm what your professional and regulatory obligations actually require regarding AI use in your work." },
				{ when: 'This quarter', text: "Name one person accountable for AI governance and risk, even informally, if no one owns it yet." }
			],
			progressing: [
				{ when: 'This week', text: "Put your governance owner's role in writing, with clear scope." },
				{ when: 'This month', text: "Add AI-specific risks explicitly to your existing risk review process." },
				{ when: 'This quarter', text: "Have your governance owner report findings to leadership on a set schedule." }
			],
			leading: [
				{ when: 'This week', text: "Check your policies against the most recent regulatory guidance for your profession." },
				{ when: 'This month', text: "Run a tabletop review of what would happen if an AI-related risk actually materialized." },
				{ when: 'This quarter', text: "Share your governance approach as a differentiator in client-facing materials." }
			]
		},
		client: {
			building: [
				{ when: 'This week', text: "Identify one place AI could visibly improve turnaround time or quality for a specific client." },
				{ when: 'This month', text: "Run that one example to completion and document the before-and-after." },
				{ when: 'This quarter', text: "Decide, as a firm, what you're comfortable telling clients about how AI is used in their work." }
			],
			progressing: [
				{ when: 'This week', text: "Collect your best two or three examples of AI improving client delivery so far." },
				{ when: 'This month', text: "Start mentioning AI use transparently in at least one regular client touchpoint." },
				{ when: 'This quarter', text: "Ask a client directly how they feel about AI being part of how you serve them." }
			],
			leading: [
				{ when: 'This week', text: "Turn your strongest AI-driven client outcome into a short case study." },
				{ when: 'This month', text: "Feature your AI approach in one piece of business development material." },
				{ when: 'This quarter', text: "Train client-facing staff to talk about your AI approach confidently and consistently." }
			]
		}
	};

	var OVERALL_SUMMARY = {
		building: "Your firm is at the early stages of AI readiness. That's a completely normal place to be right now — the firms moving fastest are the ones being deliberate, not first.",
		progressing: "Your firm has real momentum on AI readiness. The gaps that remain are typical of firms mid-transition — closing them now will separate you from firms that stall out here.",
		leading: "Your firm is ahead of most peers on AI readiness. The opportunity now is turning that readiness into a visible market differentiator."
	};

	var INDIVIDUAL_OVERALL_SUMMARY = {
		building: "Your own readiness for change and AI right now leans early-stage — worth naming honestly rather than working around.",
		progressing: "You're already building real personal readiness for change and AI, with clear momentum to build on.",
		leading: "You're personally ahead of the curve on change and AI readiness — a real asset as your firm navigates this."
	};

	return {
		FIRM_DIMENSIONS: FIRM_DIMENSIONS,
		INDIVIDUAL_DIMENSIONS: INDIVIDUAL_DIMENSIONS,
		INDIVIDUAL_QUESTIONS: INDIVIDUAL_QUESTIONS,
		FIRM_QUESTIONS: FIRM_QUESTIONS,
		ROLES: ROLES,
		EXPERIENCE_RANGES: EXPERIENCE_RANGES,
		ORG_SIZES: ORG_SIZES,
		TENURE_RANGES: TENURE_RANGES,
		NEEDS_OPTIONS: NEEDS_OPTIONS,
		ROLE_INSIGHT: ROLE_INSIGHT,
		SCALE: SCALE,
		RECOMMENDATIONS: RECOMMENDATIONS,
		NEXT_STEPS: NEXT_STEPS,
		OVERALL_SUMMARY: OVERALL_SUMMARY,
		INDIVIDUAL_OVERALL_SUMMARY: INDIVIDUAL_OVERALL_SUMMARY
	};
})();
