"""Copy for the individual service pages (/services/<slug>/).

Each entry: lede (one sentence under the page title), body (two paragraphs),
signs (when a firm usually calls), includes (four things the work covers) and
steps (how an engagement runs). Keys match the anchors in SERVICES.
"""

DETAILS = {
    "fractional-hr": {
        "lede": "Senior HR leadership for your firm, a set number of days each month.",
        "body": [
            "Most firms reach a point where people decisions take more partner time than anyone planned for. Hiring stalls, reviews slip and the same questions land on the managing partner’s desk every week. A full-time HR executive is often more than the firm needs or can justify.",
            "Fractional HR gives you an experienced HR leader who knows professional-services firms and works as part of your team. You get someone who sets priorities, runs the people function and advises partners, on a schedule that fits the size of the firm.",
        ],
        "signs": [
            "Partners are handling HR issues between client meetings.",
            "Your HR manager is strong on administration and needs senior guidance.",
            "The firm has grown past the point where informal practices work.",
            "An HR leader has left and you need continuity while you decide what comes next.",
        ],
        "includes": [
            ("People leadership", "A senior voice at the leadership table on hiring, pay, performance, promotion and succession."),
            ("Running the function", "Reviews, compensation cycles, policies and employee relations handled on a steady calendar."),
            ("Coaching your team", "Support for your HR staff and managers so their skills grow with the firm."),
            ("Reporting to partners", "Regular updates on turnover, hiring, engagement and risk, in plain terms."),
        ],
        "steps": [
            ("Assess", "We review how people decisions are made today and where the pressure points are."),
            ("Set the plan", "Together we agree the priorities for the first 90 days and the days needed each month."),
            ("Lead the work", "We join your leadership rhythm and run the people function alongside your team."),
        ],
    },
    "fractional-coo": {
        "lede": "Operations leadership for firms that have outgrown the managing partner doing it all.",
        "body": [
            "In many firms the managing partner still runs operations between client meetings. Priorities compete, projects slip and decisions wait for a free hour that never comes. The firm has grown past what one person can hold together on the side.",
            "As your fractional COO, Rachel works a set number of days each month to run the operating rhythm: priorities, people, processes and the projects that keep slipping. Partners get time back to serve clients and grow the firm.",
        ],
        "signs": [
            "The managing partner is running operations between client meetings.",
            "Important projects keep slipping because nobody owns them.",
            "Leadership meetings end without clear owners or dates.",
            "A merger or fast growth has left processes and policies out of step.",
        ],
        "includes": [
            ("Operating plans and scorecards", "A short list of priorities with owners, dates and the measures that show progress."),
            ("Leadership meeting cadence", "A steady meeting rhythm where decisions get made, recorded and followed through."),
            ("Process and policy clean-up", "Fixing the processes and policies that slow people down or no longer fit the firm."),
            ("Integration and handoff", "Operations support after a merger, and a planned handoff to a full-time COO when the firm is ready."),
        ],
        "steps": [
            ("Assess", "We look at how the firm runs today: priorities, meetings, projects and who owns what."),
            ("Set the rhythm", "Together we agree the operating plan, the scorecard and the days needed each month."),
            ("Run it", "Rachel leads the operating rhythm alongside your partners until the firm is ready for a full-time COO."),
        ],
    },
    "people-strategy": {
        "lede": "A people plan that follows from where the firm intends to go.",
        "body": [
            "A strategic plan sets growth targets, new service lines and succession dates. Each of those depends on having the right people in the right roles at the right time. Many firms set the targets and leave the people side to chance.",
            "A people strategy turns the firm’s goals into decisions about hiring, development, pay and retention over the next three to five years. Partners get a clear view of what the plan requires and what it will cost.",
        ],
        "signs": [
            "The strategic plan has growth goals and no staffing plan behind them.",
            "Several partners will retire within a few years of each other.",
            "Turnover is concentrated at one level, such as seniors or new managers.",
            "Compensation and promotion decisions feel inconsistent from one group to the next.",
        ],
        "includes": [
            ("Workforce plan", "The roles and headcount the firm needs by year, matched to its revenue goals."),
            ("Career paths", "Clear steps from entry level to partner, including routes that do not lead to ownership."),
            ("Pay and rewards", "A compensation approach that supports the behavior the firm wants more of."),
            ("Retention priorities", "The few changes most likely to keep the people the firm can least afford to lose."),
        ],
        "steps": [
            ("Understand the goals", "We start with the strategic plan and interviews with partners and key staff."),
            ("Build the plan", "We draft the people strategy with costs, owners and a timeline."),
            ("Put it to work", "We help leaders introduce the changes and review progress each quarter."),
        ],
    },
    "hr-talent-advisory": {
        "lede": "An experienced sounding board for the people decisions that are hard to get right.",
        "body": [
            "Some people decisions carry real cost if they go wrong: a partner exit, a pay reset, a restructure, a role that keeps turning over. Partners and HR leaders often make these calls without anyone to test their thinking.",
            "Advisory support gives you direct access to someone who has handled these situations in firms like yours. You bring the question. We help you see the options, weigh the risks and act with confidence.",
        ],
        "signs": [
            "A difficult exit or performance issue involves a senior person.",
            "You are redesigning compensation, titles or reporting lines.",
            "The same role has been filled and vacated more than once.",
            "Your HR leader wants a peer to consult on sensitive matters.",
        ],
        "includes": [
            ("On-call guidance", "Timely advice when a situation cannot wait for the next meeting."),
            ("Second opinions", "A candid review of a plan, policy or decision before it goes to the partner group."),
            ("Options and risks", "The realistic choices in front of you, with the likely consequences of each."),
            ("Help with the conversation", "Preparation for the difficult discussions that follow a decision."),
        ],
        "steps": [
            ("Bring the question", "A short call to understand the situation, the people involved and the deadline."),
            ("Work through it", "We lay out options and risks, and recommend a course of action."),
            ("Follow through", "We stay available as the decision is carried out and adjust as events unfold."),
        ],
    },
    "recruiting": {
        "lede": "Find and hire the people your firm needs, from experienced professionals to future leaders.",
        "body": [
            "Hiring in professional services is slow and competitive. Partners lose billable hours to interviews, strong candidates accept other offers, and a poor hire costs the firm far more than the search did.",
            "We run the search with an insider’s understanding of how firms work. That means a clear definition of the role, a candidate pool that fits your culture as well as the job, and an offer process built to close.",
        ],
        "signs": [
            "A key role has been open for months.",
            "Recent hires have left within their first year.",
            "Partners are running searches themselves.",
            "You need a leader the firm has never hired for before.",
        ],
        "includes": [
            ("Role definition", "What the position must deliver, what it pays and what kind of person will succeed in it."),
            ("Search and outreach", "Direct outreach to qualified candidates, including people who are not looking."),
            ("Screening and interviews", "Structured interviews that test for skill, judgment and fit with the firm."),
            ("Offer and onboarding", "Support through the offer, acceptance and the first 90 days."),
        ],
        "steps": [
            ("Define the role", "We agree the profile, the pay range and how the firm will be presented to candidates."),
            ("Run the search", "We source, screen and present a short list with our assessment of each person."),
            ("Close and onboard", "We help you make the offer and set the new hire up to succeed."),
        ],
    },
    "leadership-development": {
        "lede": "Develop leaders at every level, from first-time managers to managing partners.",
        "body": [
            "Firms promote people for technical excellence, then expect them to lead teams, develop others and manage client relationships. Few have been shown how. The result is strong technicians who struggle in the role the firm most needs them to fill.",
            "Our programs pair group learning with one-to-one coaching, so what is covered in the room becomes changed behavior at work. Content is built around the situations your leaders face every week.",
        ],
        "signs": [
            "New managers are struggling to delegate and give feedback.",
            "The firm has no defined path to partner readiness.",
            "High performers are leaving because they see no development.",
            "Partners agree leadership matters and disagree on what it looks like.",
        ],
        "includes": [
            ("Leadership programs", "Cohort programs for emerging leaders, managers and partners, designed for your firm."),
            ("Executive coaching", "Confidential one-to-one coaching for leaders in new or demanding roles."),
            ("Skills that carry over", "Feedback, delegation, difficult conversations, developing others and leading change."),
            ("Measured progress", "Clear goals at the start and a review of what changed at the end."),
        ],
        "steps": [
            ("Identify the need", "We talk with firm leaders and participants about what good leadership looks like here."),
            ("Design the program", "We build sessions and coaching around your people and your calendar."),
            ("Deliver and reinforce", "We run the program, coach between sessions and report on progress."),
        ],
    },
    "executive-coaching": {
        "lede": "One-on-one coaching for managing partners, new partners and leaders stepping into bigger roles.",
        "body": [
            "The skills that earn a promotion are rarely the ones the new role demands. A new partner has to lead peers. A managing partner has to hold the whole firm in view. Most leaders are left to work that out alone.",
            "Executive coaching gives a leader a confidential partner for that shift. Coaching draws on DISC and behavioral science to change how leaders communicate, decide and lead, and focuses on the behaviors that matter most to the firm.",
        ],
        "signs": [
            "A new partner is strong technically and unsure how to lead peers.",
            "A leader is stepping into a managing partner or practice leader role.",
            "A hard conversation has been put off for too long.",
            "Succession is coming and the next leader needs to be ready.",
        ],
        "includes": [
            ("New-partner transitions", "Support through the first year of partnership, when expectations change fastest."),
            ("Leadership presence", "How a leader shows up in the room, runs a meeting and earns trust."),
            ("Difficult conversations", "Preparing for and holding the conversations leaders tend to avoid."),
            ("Succession readiness", "Getting the next leader ready before the role changes hands."),
        ],
        "steps": [
            ("Start with a profile", "A DISC profile and a conversation about the role, the goals and what is getting in the way."),
            ("Coach", "Regular one-on-one sessions built around real situations the leader is facing."),
            ("Review progress", "Check-ins against the goals set at the start, with the firm involved where that helps."),
        ],
    },
    "partner-retreats": {
        "lede": "Retreats built around the decisions your partner group needs to make.",
        "body": [
            "Partners give up billable days to attend a retreat. Too often they return with a pleasant memory and a list of ideas nobody owns. The hard subjects stay untouched because no one wanted to raise them.",
            "We design and facilitate retreats that are about decisions. We interview partners beforehand, build the agenda around the issues that matter and keep the discussion honest and productive. Partners leave with agreements, owners and dates.",
        ],
        "signs": [
            "Last year’s retreat produced few lasting results.",
            "A sensitive topic, such as succession or compensation, needs a neutral facilitator.",
            "The partner group is divided on the firm’s direction.",
            "New partners have joined and the group needs to reset how it works together.",
        ],
        "includes": [
            ("Pre-retreat interviews", "Confidential conversations with partners to surface what needs to be discussed."),
            ("Agenda design", "A program built around decisions, with the right amount of time for each."),
            ("Facilitation", "An experienced outside facilitator who keeps the discussion candid and on track."),
            ("Action plan", "A written record of decisions, owners and deadlines, with a follow-up review."),
        ],
        "steps": [
            ("Listen", "We interview partners and review the firm’s plans and results."),
            ("Design", "We agree the goals, the agenda and the decisions the retreat must produce."),
            ("Facilitate and follow up", "We run the sessions and check on commitments afterward."),
        ],
    },
    "cultural-alignment": {
        "lede": "Close the gap between the culture your firm describes and the one people experience.",
        "body": [
            "Every firm has stated values. People judge the culture by what happens at their desks: who gets promoted, how mistakes are handled, whether leaders do what they say. When the two differ, good people notice and leave.",
            "We find where the gaps are and help leaders close them. This matters most after a merger, a leadership change or a period of fast growth, when the old ways of working no longer hold the firm together.",
        ],
        "signs": [
            "Two firms have merged and still operate as two.",
            "Exit interviews mention culture and give few specifics.",
            "Offices or departments feel like separate firms.",
            "Leadership has changed and expectations are unclear.",
        ],
        "includes": [
            ("Culture assessment", "Interviews, focus groups and surveys that show how the firm is experienced at each level."),
            ("Clear findings", "A direct report on where stated values and daily practice differ."),
            ("Leadership alignment", "Working sessions that get partners to agree on the culture they will stand behind."),
            ("Practical changes", "Specific shifts in how people are hired, recognized, promoted and led."),
        ],
        "steps": [
            ("Assess", "We gather candid input from across the firm."),
            ("Agree", "We share findings with leaders and settle on the priorities."),
            ("Act", "We help put the changes in place and check whether people feel the difference."),
        ],
    },
    "board-leadership": {
        "lede": "Help for boards, executive committees and partner councils to govern well.",
        "body": [
            "Many firms set up a board or executive committee as they grow, then find it works like a larger partner meeting. Roles overlap, agendas fill with operations and the decisions that shape the firm get too little time.",
            "We help boards, executive committees and partner councils govern well: clear roles, productive meetings and sound decisions on leadership, compensation and succession.",
        ],
        "signs": [
            "The board spends its meetings on day-to-day operations.",
            "It is unclear which decisions belong to the board, the managing partner or the partners.",
            "A leadership succession is coming with no agreed process.",
            "A new committee has been formed and needs a way of working.",
        ],
        "includes": [
            ("Effectiveness reviews", "A review of how the board or committee works today, with practical recommendations."),
            ("Governance structure", "Clear roles and decision rights for the board, its committees and firm leadership."),
            ("Better meetings", "Agendas, materials and habits that give the important decisions the time they need."),
            ("Succession planning", "A process for choosing and preparing the firm’s next leaders."),
        ],
        "steps": [
            ("Review", "Interviews, a look at recent agendas and decisions, and a clear picture of what is working."),
            ("Agree the structure", "Roles, decision rights and a meeting rhythm, agreed with the board."),
            ("Put it to work", "Support through the first cycles until the new way of working holds."),
        ],
    },
    "strategic-planning": {
        "lede": "A planning process that ends with priorities, owners and dates.",
        "body": [
            "Many strategic plans describe an ambition and stop there. Nobody owns the work, the people it depends on were never considered, and the document is opened again at the next retreat.",
            "We facilitate a process that produces a short list of priorities, each with an owner, a timeline and the people plan it relies on. Partners leave knowing what the firm will do, who is responsible and how progress will be tracked.",
        ],
        "signs": [
            "The current plan is more than three years old.",
            "Partners describe the firm’s direction in different ways.",
            "Growth has happened without a deliberate choice about where to grow.",
            "A merger, succession or new service line is on the horizon.",
        ],
        "includes": [
            ("Fact base", "A review of the firm’s financials, clients, people and market position."),
            ("Partner input", "Interviews and surveys so every owner’s view is heard before the sessions."),
            ("Facilitated sessions", "Working meetings that move the group from discussion to decision."),
            ("A usable plan", "A concise plan with priorities, measures, owners and a review schedule."),
        ],
        "steps": [
            ("Prepare", "We gather data and partner input and identify the questions the plan must answer."),
            ("Decide", "We facilitate the sessions where priorities are chosen and owners are named."),
            ("Track", "We help set up quarterly reviews so the plan stays active."),
        ],
    },
    "business-development-training": {
        "lede": "Give technically strong professionals the skills and confidence to grow client relationships.",
        "body": [
            "Most professionals were never taught to develop business. They wait for clients to ask, hesitate to introduce a colleague and let follow-up slide when no deadline forces a call. The firm’s growth ends up resting on a few natural rainmakers.",
            "Our training covers business development, cross-selling and negotiation, practiced on real client conversations and tied to revenue goals. Participants learn to ask what is changing in a client’s business and to follow through in a way that feels like service.",
        ],
        "signs": [
            "A small number of partners bring in most of the new work.",
            "Clients buy one service and are unaware of the others.",
            "Managers nearing partnership have no book of business.",
            "Fee discussions end with discounts.",
        ],
        "includes": [
            ("Business development skills", "Starting useful conversations, spotting needs and following up consistently."),
            ("Cross-selling", "Introducing colleagues and other services in a way clients welcome."),
            ("Negotiation", "Discussing scope and fees with confidence and holding the value of the work."),
            ("Practice and coaching", "Rehearsal on live opportunities, with individual goals and accountability."),
        ],
        "steps": [
            ("Set goals", "We agree the revenue goals and the client relationships participants will work on."),
            ("Train and practice", "Workshops built on real conversations, with coaching between sessions."),
            ("Measure", "We track activity and results against the goals set at the start."),
        ],
    },
    "growth-management": {
        "lede": "Keep capacity, leadership and culture in step with revenue.",
        "body": [
            "Growth strains a firm. Work arrives faster than people can be hired and trained, managers are stretched thin, and the culture that made the firm attractive starts to wear. Left alone, growth leads to turnover and service problems.",
            "We help leaders plan for growth before it arrives. That means matching hiring and development to the revenue forecast, building the next layer of leadership, and protecting what makes the firm a good place to work.",
        ],
        "signs": [
            "Revenue is rising and so is turnover.",
            "Managers are covering work two levels below their role.",
            "The firm has added offices or service lines quickly.",
            "Client service complaints are increasing.",
        ],
        "includes": [
            ("Capacity planning", "Staffing matched to forecast work, by level and by service line."),
            ("Leadership bench", "Identifying and preparing the people who will lead as the firm gets larger."),
            ("Structure and roles", "Reporting lines and responsibilities that fit the firm’s current size."),
            ("Culture safeguards", "Deliberate steps to keep the firm’s character as new people join."),
        ],
        "steps": [
            ("Diagnose", "We look at where growth is putting the firm under strain."),
            ("Plan", "We build a growth plan that ties hiring, structure and development to revenue."),
            ("Support", "We work with leaders as the plan is carried out and adjust as conditions change."),
        ],
    },
    "value-creation": {
        "lede": "Increase what your firm is worth to clients, to your people and to future owners.",
        "body": [
            "A firm’s value comes from more than its revenue. Buyers, successors and incoming partners look at client relationships, leadership depth, the strength of the team and how dependent the firm is on a few individuals.",
            "We help owners identify where value can be built and develop the capability to deliver it. The work is useful whether you plan to stay independent, bring in new partners or prepare for a transaction.",
        ],
        "signs": [
            "Owners are thinking about succession, outside investment or a sale.",
            "Key client relationships sit with one or two partners.",
            "The firm wants to move from compliance work toward advisory.",
            "Profit is steady and the firm is no more valuable than it was five years ago.",
        ],
        "includes": [
            ("Value assessment", "A clear view of what drives the firm’s worth today and what holds it back."),
            ("Client value", "Ways to deepen relationships and offer services clients will pay more for."),
            ("People value", "Leadership depth and retention that make the firm less dependent on individuals."),
            ("Readiness plan", "Steps that prepare the firm for succession or a transaction on its own terms."),
        ],
        "steps": [
            ("Assess", "We review the firm from the viewpoint of a client, an employee and a future owner."),
            ("Prioritize", "We agree the few changes that will add the most value."),
            ("Build", "We help put those changes in place and measure the result."),
        ],
    },
    "change-management": {
        "lede": "Structure and follow-through so a change holds after the launch meeting.",
        "body": [
            "Firms announce a new system, service line or structure and expect people to adjust. Without a plan for the human side, adoption is patchy, old habits return and leaders conclude the change was a mistake.",
            "We provide the structure that carries a change from announcement to daily practice. That covers who is affected, what they need to know and do, who will lead it in each group, and how you will know it has worked.",
        ],
        "signs": [
            "A new system is in place and people still use the old one.",
            "A merger or reorganization is planned.",
            "Past initiatives started well and faded.",
            "Leaders support the change in the meeting and not in their own teams.",
        ],
        "includes": [
            ("Impact review", "Who the change affects, how, and what they will need in order to succeed."),
            ("Leadership roles", "Clear responsibilities for sponsors and managers, with coaching to carry them out."),
            ("Communication and training", "A plan that tells people what is changing, why, and how to work in the new way."),
            ("Adoption tracking", "Measures that show whether the change is being used, with action where it is not."),
        ],
        "steps": [
            ("Plan", "We define the change, the people affected and what success looks like."),
            ("Prepare", "We equip leaders and build the communication and training people need."),
            ("Sustain", "We track adoption after launch and deal with the sticking points."),
        ],
    },
    "ai-strategy": {
        "lede": "AI planning that starts with people, roles and the way work gets done.",
        "body": [
            "Firms are buying AI tools faster than they are preparing people to use them. Licenses go unused, staff worry about their jobs and partners cannot see a return. The tools are rarely the problem. The plan for the people who use them is usually missing.",
            "We help firms plan AI adoption from the people side. Which roles change, what skills are needed, how work is redesigned and how to bring the team along. The result is technology that gets used and a workforce ready for what comes next.",
        ],
        "signs": [
            "The firm has AI tools and little consistent use.",
            "Staff are unsure what AI means for their roles.",
            "Partners disagree on how fast to move.",
            "There is no policy on acceptable use, client data or review of AI output.",
        ],
        "includes": [
            ("Readiness assessment", "Where the firm stands on leadership, skills, process, governance and client impact."),
            ("Role and skill planning", "How each role changes and the training people need to work with AI."),
            ("Governance", "Clear guidance on acceptable use, data protection and professional responsibility."),
            ("Adoption support", "Leadership alignment, communication and coaching so new ways of working take hold."),
        ],
        "steps": [
            ("Assess", "We measure readiness across the firm, starting with our AI readiness assessment."),
            ("Plan", "We set priorities for roles, skills, governance and the first use cases."),
            ("Implement", "We support leaders and teams as the changes are introduced."),
        ],
    },
    "mergers-pe-integration": {
        "lede": "People-first integration for private equity investors, platform firms and merging professional-services firms.",
    },
}
