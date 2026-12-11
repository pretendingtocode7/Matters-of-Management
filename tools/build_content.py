#!/usr/bin/env python3
"""Build the starter page content that the plugin installs on first activation.

Each page is written here as a small tree of helper calls and saved as
WordPress block markup in plugins/mom-core/content/. Run after changing copy:

    python3 tools/build_content.py

Pages that already exist on a site are never overwritten by the plugin, so
this only affects fresh installs.
"""
import json
import pathlib
from html import escape

OUT = pathlib.Path(__file__).resolve().parent.parent / "plugins" / "mom-core" / "content"
WIDE = "70rem"


def attrs(d):
    d = {k: v for k, v in d.items() if v not in (None, "", False)}
    return (" " + json.dumps(d, separators=(",", ":"), ensure_ascii=False)) if d else ""


def cls(*names):
    return " ".join(n for n in names if n)


def join(blocks):
    return "\n\n".join(b for b in blocks if b)


def h(text, level=2, c="", anchor=""):
    a = {}
    if level != 2:
        a["level"] = level
    if c:
        a["className"] = c
    id_attr = f' id="{anchor}"' if anchor else ""
    return (
        f"<!-- wp:heading{attrs(a)} -->\n"
        f'<h{level} class="{cls("wp-block-heading", c)}"{id_attr}>{text}</h{level}>\n'
        f"<!-- /wp:heading -->"
    )


def p(text, c=""):
    class_attr = f' class="{c}"' if c else ""
    return f"<!-- wp:paragraph{attrs({'className': c})} -->\n<p{class_attr}>{text}</p>\n<!-- /wp:paragraph -->"


def todo(text):
    return p(text, "mom-todo")


def ul(items, c=""):
    lis = "\n\n".join(f"<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->" for i in items)
    return (
        f"<!-- wp:list{attrs({'className': c})} -->\n"
        f'<ul class="{cls("wp-block-list", c)}">{lis}</ul>\n'
        f"<!-- /wp:list -->"
    )


def buttons(*items):
    out = []
    for text, url, outline in items:
        c = "is-style-outline" if outline else ""
        out.append(
            f"<!-- wp:button{attrs({'className': c})} -->\n"
            f'<div class="{cls("wp-block-button", c)}"><a class="wp-block-button__link wp-element-button" href="{url}">{text}</a></div>\n'
            f"<!-- /wp:button -->"
        )
    return f'<!-- wp:buttons -->\n<div class="wp-block-buttons">{join(out)}</div>\n<!-- /wp:buttons -->'


def group(inner, c="", tag="div", full=False, width=None, anchor=""):
    a = {}
    if tag != "div":
        a["tagName"] = tag
    if full:
        a["align"] = "full"
    if c:
        a["className"] = c
    # Sections centre their content in a column; inner groups just stack.
    if full or width:
        layout = {"type": "constrained"}
        if width:
            layout["contentSize"] = width
        a["layout"] = layout
    ident = f' id="{anchor}"' if anchor else ""
    return (
        f"<!-- wp:group{attrs(a)} -->\n"
        f'<{tag}{ident} class="{cls("wp-block-group", "alignfull" if full else "", c)}">{join(inner)}</{tag}>\n'
        f"<!-- /wp:group -->"
    )


COL = {"70rem": "mom-col-wide", "52rem": "mom-col-mid", "46rem": "mom-col-text"}


def section(inner, c="", width=WIDE):
    return group(inner, cls("mom-section", COL[width], c), tag="section", full=True, width=width)


def columns(cols, c="", widths=None):
    out = []
    for i, col in enumerate(cols):
        w = widths[i] if widths else None
        style = f' style="flex-basis:{w}"' if w else ""
        out.append(
            f"<!-- wp:column{attrs({'width': w})} -->\n"
            f'<div class="wp-block-column"{style}>{join(col)}</div>\n'
            f"<!-- /wp:column -->"
        )
    return (
        f"<!-- wp:columns{attrs({'className': c})} -->\n"
        f'<div class="{cls("wp-block-columns", c)}">{join(out)}</div>\n'
        f"<!-- /wp:columns -->"
    )


def image(src, alt, c=""):
    return (
        f"<!-- wp:image{attrs({'sizeSlug': 'full', 'className': c})} -->\n"
        f'<figure class="{cls("wp-block-image", "size-full", c)}"><img src="{src}" alt="{escape(alt, quote=True)}"/></figure>\n'
        f"<!-- /wp:image -->"
    )


def shortcode(code):
    return f"<!-- wp:shortcode -->\n{code}\n<!-- /wp:shortcode -->"


def latest_posts(n=3):
    return f"<!-- wp:latest-posts {json.dumps({'postsToShow': n, 'displayPostDate': True, 'className': 'mom-latest'}, separators=(',', ':'))} /-->"


def gold(text):
    return f'<mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color has-gold-color">{text}</mark>'


def olive(text):
    return f'<mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color has-olive-color">{text}</mark>'


def eyebrow(text):
    return p(text, "mom-eyebrow")


def page_hero(title, lede, label=""):
    card = group([eyebrow(label) if label else "", h(title, 1), p(lede, "mom-lede")], "mom-page-hero__card")
    return group([card], "mom-page-hero mom-col-wide", tag="section", full=True, width=WIDE)


def cta(line_one="Let’s talk about", line_two="what’s next.", text="A people challenge. A strategic initiative. A new stage of growth.<br>Start with what matters to your firm.", button_text="Start a conversation ↗", url="/contact/"):
    return section(
        [h(f"{line_one}<br>{olive(line_two)}"), p(text), buttons((button_text, url, False))],
        "mom-cta",
        width="46rem",
    )


# --------------------------------------------------------------------------
# Services, in the four areas shown on the home page.
# key: (name, icon, home-page blurb, services-page intro, [(title, anchor, text)])
# --------------------------------------------------------------------------

from service_details import DETAILS  # noqa: E402

SERVICES = {
    "people": (
        "People &amp; talent",
        "people",
        "Fractional HR, people strategy, recruiting, and talent advisory aligned with your firm’s business goals.",
        "The day-to-day and long-range people work that keeps good professionals in the firm and doing their best work.",
        [
            ("Fractional HR", "fractional-hr", "Senior HR leadership for a set number of days each month. You get someone who knows professional-services firms running your people function, without adding a full-time executive."),
            ("People strategy", "people-strategy", "A plan for hiring, developing, rewarding and keeping people that follows from where the firm intends to go over the next three to five years."),
            ("HR and talent advisory", "hr-talent-advisory", "A sounding board for partners and HR leaders on the hard calls: a difficult exit, a compensation reset, a restructure, a role that keeps turning over."),
            ("Recruiting", "recruiting", "Finding and hiring the people your firm needs, from experienced professionals to future leaders. We define the role, run the search and help you make an offer that gets accepted."),
        ],
    ),
    "leadership": (
        "Leadership &amp; culture",
        "compass",
        "Coaching, leadership development, partner retreats, and cultural alignment.",
        "Building the judgment, habits and relationships that partners and rising leaders need to run a firm together.",
        [
            ("Leadership development and coaching", "leadership-development", "Programs for new managers through to managing partners, paired with one-to-one coaching so that what is learned in the room turns into changed behavior at work."),
            ("Partner retreats", "partner-retreats", "Retreats designed and facilitated around the decisions your partner group needs to make. Partners leave with agreements, owners and dates."),
            ("Cultural alignment", "cultural-alignment", "Finding the gaps between what the firm says it values and what people experience at their desks, then closing them. This matters most after a merger, a leadership change or fast growth."),
        ],
    ),
    "growth": (
        "Strategy &amp; growth",
        "growth",
        "Strategic planning, business development training, growth management, and value creation.",
        "Setting direction and building the firm’s capacity to grow without outrunning its people.",
        [
            ("Strategic planning", "strategic-planning", "A facilitated planning process that produces a short list of priorities, each with an owner, a timeline and the people plan it depends on."),
            ("Business development training", "business-development-training", "Training in business development, cross-selling and negotiation, built around real client conversations tied to revenue goals. Technically strong professionals practice asking what is changing in a client’s business, introducing a colleague without a sales pitch, and following up when no deadline gives them a reason to call."),
            ("Growth management", "growth-management", "Keeping capacity, leadership and culture in step with revenue, so that growth does not outrun the firm’s ability to deliver."),
            ("Value creation", "value-creation", "Identifying where the firm can increase what it is worth to clients, to its people and to future owners, and building the capability to deliver it."),
        ],
    ),
    "change": (
        "Change &amp; AI",
        "spark",
        "Practical implementation and AI integration that put people, roles, and adoption at the center.",
        "Structure and follow-through for the changes a firm takes on, including the move to AI-supported work.",
        [
            ("Change management and implementation", "change-management", "Structure and follow-through for new systems, new service lines, mergers and reorganizations, so the change holds after the launch meeting."),
            ("AI strategy, integration and implementation", "ai-strategy", "AI planning that starts with people: which roles change, what skills are needed, how work is redesigned, and how to bring the team along so the tools get used."),
        ],
    ),
}
ORDER = ("people", "leadership", "growth", "change")


def home():
    hero = group(
        [
            columns(
                [
                    [group([eyebrow("People. Leadership. Growth."), h(f"Great firms grow through {olive('their people.')}", 1)], "mom-hero__card")],
                    [image("{{theme}}/assets/images/partnership.jpg", "Sculpture of two abstract figures, one gold and one charcoal, rising together with arms raised", "mom-hero__image")],
                ],
                "mom-hero__cols",
                ["49%", "51%"],
            ),
            p("A people, leadership, and growth partner for professional-services firms. Built around the challenges of CPA firms. Focused on making progress happen.", "mom-lede"),
            buttons(("Explore how we help ↗", "/services/", False)),
        ],
        "mom-hero mom-col-wide",
        tag="section",
        full=True,
        width=WIDE,
    )

    plan = section(
        [
            columns(
                [
                    [
                        h("The business plan needs a people plan."),
                        p("Growth asks leaders to align, teams to adapt, and people practices to keep pace. We connect those pieces, from strategic direction to the everyday work of making change stick."),
                    ],
                    [image("{{theme}}/assets/images/people-growth.svg", "Three abstract figures with raised arms, each taller than the last", "mom-illustration")],
                ],
                "mom-split",
                ["54%", "46%"],
            )
        ],
        "mom-band-ink mom-statement",
    )

    cards = []
    for key in ORDER:
        name, icon, blurb, _, items = SERVICES[key]
        cards.append([group([h(f'<a href="/services/#{key}">{name}</a>', 3), p(blurb)], f"mom-card mom-icon mom-icon--{icon}")])
    support = section(
        [
            h("The support to move your firm forward."),
            columns(cards, "mom-cards"),
            h("For firms built on expertise.", 3),
            ul(
                [
                    '<a href="/who-we-serve/#cpa-firms">CPA &amp; accounting firms</a>',
                    '<a href="/who-we-serve/#wealth-management">Wealth management &amp; RIAs</a>',
                    '<a href="/who-we-serve/#law-firms">Law firms</a>',
                    '<a href="/who-we-serve/#engineering-firms">Engineering firms</a>',
                ],
                "mom-audience-row",
            ),
        ],
        "mom-band-olive",
    )

    insights = section(
        [
            columns(
                [
                    [
                        eyebrow("Insights &amp; published work"),
                        h("A fresh perspective<br>on what’s next."),
                        p("Perspectives on leadership, talent, culture, and growth, grounded in the realities of professional services.", "mom-lede"),
                        latest_posts(3),
                        buttons(("Read insights ↗", "/thought-leadership/", True)),
                    ],
                    [
                        group(
                            [
                                eyebrow("Published works"),
                                h("Books, articles and features", 3),
                                p("Including Rachel’s contribution to the IPA HR report."),
                                buttons(("See published works ↗", "/published-works/", False)),
                            ],
                            "mom-panel mom-panel--olive",
                        )
                    ],
                ],
                "mom-with-art",
                ["56%", "44%"],
            )
        ]
    )

    founder = section(
        [
            columns(
                [
                    [image("{{theme}}/assets/images/rachel-anevski.jpg", "Rachel Anevski, founder and CEO of Matters of Management", "mom-portrait")],
                    [
                        eyebrow("Meet the founder"),
                        h("Dr. Rachel Anevski"),
                        p("Rachel has spent more than 20 years helping CPA firms hire, develop and keep the people their plans depend on. She founded Matters of Management to give firm leaders a partner who understands both the business and the people side of growth.", "mom-lede"),
                        buttons(("About Rachel \u2197", "/about/", False), ("Invite Rachel to speak", "/speaking/", True)),
                    ],
                ],
                "mom-founder",
                ["34%", "66%"],
            )
        ],
        "mom-band-cream",
    )

    duo = section(
        [
            columns(
                [
                    [
                        group([], "mom-icon mom-icon--round mom-icon--people"),
                        eyebrow("CPA People Leaders Collab"),
                        h('<a href="/people-leaders-collab/">Better together.</a>'),
                        p("A developing community for HR and people leaders to exchange perspectives, learn together, and work through the challenges unique to CPA firms."),
                    ],
                    [
                        group([], "mom-icon mom-icon--round mom-icon--network"),
                        eyebrow("Our partner network"),
                        h('<a href="/partner-network/">Expertise that fits together.</a>'),
                        p("Complementary fractional-service providers, connected around your firm’s priorities and a shared approach to growth."),
                    ],
                ],
                "mom-duo",
            )
        ]
    )

    ai = section(
        [
            group(
                [
                    eyebrow("Change &amp; AI readiness"),
                    h("AI is a people decision, too."),
                    p("Connect AI strategy with leadership alignment, changing roles, and new ways of working. Build readiness. Support adoption."),
                    shortcode('[mom_assessment_link text="Take the AI assessment"]'),
                ],
                "mom-panel",
            )
        ]
    )

    return join([hero, plan, support, insights, founder, duo, ai, cta()])


def about():
    return join(
        [
            page_hero(
                "People work, done by people who know firms.",
                "Matters of Management helps professional-services firms connect what the business wants to achieve with the people, leaders and culture needed to achieve it.",
                "About",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Why we exist"),
                                p("Firm leaders are trained as accountants, lawyers, advisors and engineers. Few were trained to hire well, develop leaders, manage change or build a culture people want to stay in. Yet those are the things that decide whether a strategic plan succeeds."),
                                p("We bring that missing discipline. Sometimes we act as a firm’s fractional HR leader. Sometimes we coach its partners, facilitate its retreat or guide a major change. In every case the work starts from the firm’s business goals and works back to the people decisions that support them."),
                            ],
                            [image("{{theme}}/assets/images/strategy-to-people.svg", "A compass linked by a dotted path to three figures with raised arms", "mom-illustration")],
                        ],
                        "mom-with-art",
                        ["56%", "44%"],
                    )
                ]
            ),
            section(
                [
                    h("How we work"),
                    columns(
                        [
                            [group([h("Strategy first", 3), p("Every engagement begins with what the firm is trying to achieve, then identifies the people work that goal depends on.")], "mom-card mom-icon mom-icon--compass")],
                            [group([h("Inside the firm", 3), p("We work with partners, HR teams and rising leaders directly, in the flow of the firm’s real decisions.")], "mom-card mom-icon mom-icon--people")],
                            [group([h("Built to last", 3), p("We transfer skills and set up routines so progress continues after we leave.")], "mom-card mom-icon mom-icon--growth")],
                            [group([h("Candid", 3), p("Partners hear what they need to hear, delivered with respect and a plan.")], "mom-card mom-icon mom-icon--chat")],
                        ],
                        "mom-cards",
                    ),
                ],
                "mom-band-cream",
            ),
            section(
                [
                    columns(
                        [
                            [image("{{theme}}/assets/images/rachel-anevski.jpg", "Rachel Anevski, founder and CEO of Matters of Management", "mom-portrait")],
                            [
                            eyebrow("Founder"),
                            h("Dr. Rachel Anevski, DBA, PHR, SHRM-CP"),
                            p("Dr. Rachel Anevski is the founder and CEO of Matters of Management. She has spent more than 20 years in talent development, organizational leadership and fractional HR consulting, advising CPA firms that range from boutique practices to large regional firms."),
                            p("She holds a doctorate in business with a concentration in organizational leadership and is co-author, with Dr. Jessica Levin, of <a href=\"https://evolveordissolve.work/\">Accounting For Times: Evolve or Dissolve</a>, a book on the history of accounting and law firms and what their survival requires next, and author of <a href=\"https://www.amazon.com/dp/B0FTK3F8S1\">Train Your Successor™</a>, on training and retaining future leaders in public accounting firms. She works with managing partners, firm leaders and HR professionals on people-first strategies for retention, leadership development and growth, and speaks regularly at CPA conferences, leadership summits and firm retreats."),
                            buttons(("Invite Rachel to speak ↗", "/speaking/", False), ("Read her published work", "/published-works/", True)),
                            ],
                        ],
                        "mom-founder",
                        ["34%", "66%"],
                    )
                ],
                "mom-band-olive",
            ),
            cta(),
        ]
    )


def services():
    blocks = [
        page_hero(
            "The support to move your firm forward.",
            "Four areas of work that connect business strategy to the people work required to execute it. Firms often start with one and add others as their needs change.",
            "Services",
        )
    ]

    # Jump links to the four areas.
    blocks.append(
        section(
            [ul([f'<a href="#{key}">{SERVICES[key][0]}</a>' for key in ORDER], "mom-jump")],
            "mom-section--tight",
        )
    )

    inner = []
    for key in ORDER:
        name, icon, _, intro, items = SERVICES[key]
        svc = [
            group(
                [
                    h(f'<a href="/services/{slug}/">{title}</a>', 3, anchor=slug),
                    p(text),
                    p(f'<a href="/services/{slug}/">More about {title[0].lower() + title[1:] if not title.startswith(("HR", "AI")) else title} ↗</a>', "mom-more"),
                ],
                "mom-service",
            )
            for title, slug, text in items
        ]
        inner.append(
            columns(
                [[group([h(name, anchor=key), p(intro)], f"mom-area mom-icon mom-icon--{icon}")], [group(svc, "mom-service-list")]],
                f"mom-service-group mom-service-group--{key}",
                ["36%", "64%"],
            )
        )
    blocks.append(section(inner, "mom-section--flush-top"))

    blocks.append(
        section(
            [
                eyebrow("Getting started"),
                h("How an engagement starts"),
                columns(
                    [
                        [group([h("A conversation", 3), p("We talk through the firm’s goals, its people and what has already been tried.")], "mom-step")],
                        [group([h("A proposal", 3), p("You receive a scope, a timeline and a fee in plain terms.")], "mom-step")],
                        [group([h("The work", 3), p("Engagements run as a monthly fractional arrangement, a defined project or a single facilitated session, depending on the need.")], "mom-step")],
                    ],
                    "mom-steps",
                ),
                todo("Confirm how engagements are structured and priced (retainer, project, day rate) and adjust the three steps above."),
            ],
            "mom-band-ink",
        )
    )
    blocks.append(cta())
    return join(blocks)


AREA_ART = {
    "people": "Five figures in a row, with one in the middle picked out by a gold ring",
    "leadership": "Three figures standing on rising steps, the one at the top beside a gold flag",
    "growth": "Four rising bars with a figure standing on each, and a dotted line climbing above them",
    "change": "Three figures moving along a dotted path from a square to a circle marked with a spark",
}


def service_page(area_key, title, slug):
    """One page per service, at /services/<slug>/."""
    area_name = SERVICES[area_key][0]
    d = DETAILS[slug]
    others = [(t, sl) for t, sl, _ in SERVICES[area_key][4] if sl != slug]
    return join(
        [
            page_hero(title, d["lede"], area_name),
            section(
                [
                    columns(
                        [
                            [h("Why firms need it"), p(d["body"][0]), p(d["body"][1])],
                            [image("{{theme}}/assets/images/area-" + area_key + ".svg", AREA_ART[area_key], "mom-illustration")],
                        ],
                        "mom-with-art",
                        ["56%", "44%"],
                    )
                ]
            ),
            section(
                [
                    columns(
                        [
                            [eyebrow("Signs it is time"), h("Firms usually call when")],
                            [ul(d["signs"], "mom-checks")],
                        ],
                        "mom-signs",
                        ["34%", "66%"],
                    )
                ],
                "mom-band-olive",
            ),
            section(
                [
                    h("What the work includes"),
                    columns([[group([h(t, 3), p(x)], "mom-card")] for t, x in d["includes"]], "mom-cards"),
                ],
                "mom-band-cream",
            ),
            section(
                [
                    eyebrow("How it works"),
                    h("Three stages"),
                    columns([[group([h(t, 3), p(x)], "mom-step")] for t, x in d["steps"]], "mom-steps mom-steps--path"),
                ],
                "mom-band-ink",
            ),
            section(
                [
                    h(f"More in {area_name.replace('&amp;', 'and').lower()}", 3),
                    ul([f'<a href="/services/{sl}/">{t}</a>' for t, sl in others] + ['<a href="/services/">All services</a>'], "mom-jump"),
                ],
                "mom-section--tight",
            ),
            cta(),
        ]
    )


def who_we_serve():
    return join(
        [
            page_hero(
                "For firms built on expertise.",
                "Our deepest experience is in CPA firms. The same approach serves other professional-services firms that share their structure and their pressures.",
                "Who we serve",
            ),
            section(
                [
                    columns(
                        [
                            [eyebrow("Our primary focus"), h("CPA &amp; accounting firms", anchor="cpa-firms")],
                            [
                                p("Accounting firms face a shrinking pipeline of graduates, retiring partners, private-equity interest, new advisory service lines and AI changing entry-level work, all at the same time. Each of those is a people question before it is anything else.", "mom-lede"),
                                p("We work with firms from boutique practices to large regional firms on the issues that come up most:"),
                                ul(
                                    [
                                        "Keeping managers and senior managers who are weighing whether partnership is worth it",
                                        "Preparing the next generation of partners and planning leadership succession",
                                        "Building an HR function that can keep up with the firm’s growth",
                                        "Integrating people and culture after a merger or acquisition",
                                        "Helping partners lead change, including the move to AI-supported work",
                                    ]
                                ),
                            ],
                        ],
                        "mom-split",
                        ["34%", "66%"],
                    )
                ]
            ),
            section(
                [
                    h("Other firms we work with"),
                    columns(
                        [
                            [h("Wealth management &amp; RIAs", 3, anchor="wealth-management"), p("Advisory firms that have grown from a founder and a few advisors into a real organization, and now need roles, career paths, leadership depth and a succession plan clients can trust.")],
                            [h("Law firms", 3, anchor="law-firms"), p("Partnerships dealing with associate retention, lateral integration, leadership transition and the cultural differences between practice groups and offices.")],
                            [h("Engineering firms", 3, anchor="engineering-firms"), p("Technical firms that promote their best engineers into management and need those new leaders to coach, delegate, develop business and plan ahead.")],
                        ],
                        "mom-tiles",
                    ),
                ],
                "mom-band-olive",
            ),
            section(
                [
                    group(
                        [
                            h("What these firms have in common"),
                            p("Ownership sits with partners who also serve clients. Expertise walks out of the door every evening. Leaders are promoted for technical skill. Growth depends on developing people faster than the market can supply them. If that describes your firm, our work will fit."),
                        ],
                        "mom-panel",
                    )
                ]
            ),
            cta(),
        ]
    )


def speaking():
    return join(
        [
            page_hero(
                "Events &amp; speaking",
                "Keynotes, conference sessions and firm retreats that give leaders something they can use the following Monday.",
                "Events",
            ),
            section(
                [
                    group(
                        [
                            image("{{theme}}/assets/images/speaking-firm-growth-forum.jpg", "Rachel Anevski and Dr. Jessica Levin on stage presenting Accounting For Times at the Accounting Today Firm Growth Forum", "mom-gallery__item mom-gallery__item--wide"),
                            image("{{theme}}/assets/images/speaking-keynote.jpg", "Rachel Anevski speaking to a conference audience with a microphone in hand", "mom-gallery__item mom-gallery__item--tall"),
                            image("{{theme}}/assets/images/speaking-panel.jpg", "Rachel Anevski speaking as one of five panelists seated on a conference stage", "mom-gallery__item"),
                        ],
                        "mom-gallery",
                    )
                ],
                "mom-section--tight",
            ),
            section(
                [h("Upcoming events"), shortcode("[mom_events]")],
                width="52rem",
            ),
            section(
                [
                    group(
                        [
                            eyebrow("Topics"),
                            h("What we speak about"),
                            ul(
                                [
                                    "<strong>Transformational leadership and talent retention.</strong> What leaders do that makes good people stay.",
                                    "<strong>Developing the next generation of firm leaders.</strong> Building partner-ready professionals on purpose.",
                                    "<strong>Fractional HR for CPA firms.</strong> When it makes sense, what it costs and what to expect.",
                                    "<strong>Firm culture and engagement.</strong> Closing the gap between stated values and daily experience.",
                                    "<strong>The people side of AI.</strong> Preparing roles, skills and leaders for AI-supported work.",
                                ]
                            ),
                            todo("Confirm this topic list. The first four come from Rachel’s public speaker profile and the fifth from the services list. Add session formats and lengths if you offer set options."),
                        ],
                    )
                ],
                "mom-band-olive",
                width="52rem",
            ),
            cta("Invite us", "to speak.", "Send the date, audience and theme, and we will reply with topic ideas and availability.", "Request a speaker ↗"),
        ]
    )


def thought_leadership():
    return join(
        [
            page_hero(
                "A fresh perspective on what’s next.",
                "Perspectives on leadership, talent, culture, and growth, grounded in the realities of professional services.",
                "Insights &amp; published work",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Insights"),
                                p("Short, practical articles on people, leadership and growth."),
                                latest_posts(4),
                                buttons(("All insights ↗", "/insights/", True)),
                            ],
                            [
                                group(
                                    [
                                        eyebrow("Published works"),
                                        h("Books, articles and features", 3),
                                        p("Including Rachel’s contribution to the IPA HR report."),
                                        buttons(("See published works ↗", "/published-works/", False)),
                                    ],
                                    "mom-panel mom-panel--olive",
                                ),
                            ],
                        ],
                        "mom-split",
                        ["58%", "42%"],
                    )
                ]
            ),
        ]
    )


def published_works():
    return join(
        [
            page_hero(
                "Published works",
                "Books, authored articles and features in industry publications.",
                "Insights &amp; published work",
            ),
            section(
                [
                    shortcode("[mom_works]"),
                ],
                width="52rem",
            ),
        ]
    )


def collab():
    return join(
        [
            page_hero(
                "Better together.",
                "A developing community for HR and people leaders to exchange perspectives, learn together, and work through the challenges unique to CPA firms.",
                "CPA People Leaders Collab",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Upcoming sessions"),
                                p("Sessions are free and virtual. Sign up and we will send your registration."),
                                shortcode('[mom_events kind="collab"]'),
                            ],
                            [
                                group(
                                    [
                                        eyebrow("Sign up"),
                                        h("Save your seat", 3),
                                        shortcode("[mom_signup_form]"),
                                    ],
                                    "mom-panel",
                                )
                            ],
                        ],
                        "mom-split",
                        ["56%", "44%"],
                    )
                ]
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Why a peer group"),
                                p("HR leaders in accounting firms are often a team of one or two, reporting to partners who have never worked in HR. The questions they face are specific to firms: partner compensation, busy-season burnout, campus recruiting, performance management for people who are also owners."),
                                p("The Collab brings those leaders together to compare notes, share what is working and solve problems with peers who face the same ones."),
                                h("Who it is for", 3),
                                p("HR directors, chief people officers, talent leaders and firm administrators who own the people function in a CPA firm."),
                            ],
                            [image("{{theme}}/assets/images/peer-circle.svg", "Five figures with raised arms standing together in an arc", "mom-illustration")],
                        ],
                        "mom-with-art",
                        ["56%", "44%"],
                    ),
                    todo("Confirm the final name (Collab or Cohort), who it is for, how often it meets and whether sessions stay free. Add each new session under Speaking in the WordPress menu and choose “People Leaders Collab session” as the type."),
                ],
                "mom-band-olive",
            ),
            cta("Questions about", "the Collab?", "Tell us about your role and your firm, and we will be in touch.", "Get in touch ↗"),
        ]
    )


def partner_network():
    return join(
        [
            page_hero(
                "Expertise that fits together.",
                "Complementary fractional-service providers, connected around your firm’s priorities and a shared approach to growth.",
                "Our partner network",
            ),
            section(
                [
                    p("People work rarely stands alone. A firm fixing its talent pipeline may also need help with finance leadership, marketing, technology or operations. The providers below share our way of working: senior people, firm experience and advice that puts the client first.", "mom-lede"),
                    shortcode("[mom_partners]"),
                    todo("Add each provider under Partner network in the WordPress menu: name, specialty, short description, website and logo."),
                ]
            ),
            cta("Work with firms", "like ours do?", "If you provide fractional services to professional-services firms and share our approach, we would like to hear from you.", "Get in touch ↗"),
        ]
    )


def ai_assessment():
    return join(
        [
            page_hero(
                "AI is a people decision, too.",
                "Connect AI strategy with leadership alignment, changing roles, and new ways of working. Build readiness. Support adoption.",
                "Change &amp; AI readiness",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("What the assessment covers"),
                                p("Most AI assessments score technology and data. This one looks at the people side, in two parts, and takes about six minutes."),
                            ],
                            [
                                ul(
                                    [
                                        "<strong>About you.</strong> Your own readiness for change and your confidence with AI.",
                                        "<strong>About your firm.</strong> Leadership and mindset, workforce and talent, process and technology, governance and risk, and client-facing impact.",
                                        "<strong>Your plan.</strong> Three next steps for every area, matched to where you scored, with a PDF to keep.",
                                    ],
                                    "mom-plain-list",
                                )
                            ],
                        ],
                        "mom-split",
                        ["42%", "58%"],
                    )
                ],
                "mom-section--tight",
            ),
            section([group([shortcode("[mom_assessment]")], "mom-assessment-wrap", anchor="assessment")], "mom-section--flush-top"),
            cta(),
        ]
    )


def contact():
    return join(
        [
            page_hero(
                "Let’s talk about what’s next.",
                "A people challenge. A strategic initiative. A new stage of growth. Start with what matters to your firm.",
                "Let’s talk",
            ),
            section(
                [
                    columns(
                        [
                            [h("Send a message"), shortcode("[mom_contact_form]")],
                            [
                                group(
                                    [
                                        eyebrow("Other ways to connect"),
                                        shortcode("[mom_contact_details]"),
                                        ul(
                                            [
                                                '<a href="/speaking/">Invite us to speak</a>',
                                                '<a href="/people-leaders-collab/">Ask about the People Leaders Collab</a>',
                                                '<a href="/ai-assessment/">Take the AI assessment</a>',
                                            ],
                                            "mom-plain-list",
                                        ),
                                    ],
                                    "mom-panel",
                                )
                            ],
                        ],
                        "mom-split",
                        ["58%", "42%"],
                    )
                ]
            ),
        ]
    )


def post_business_development():
    """Rachel's own LinkedIn post, supplied by the site owner, as the first Insights article."""
    return join(
        [
            p("When was the last time you trained your staff in business development, cross-selling and negotiating skills?"),
            p("If your firm has lofty organic growth goals, perhaps it’s time to add in a soft skills training designed specifically for real conversations tied to revenue goals that professional services executives are held accountable for."),
            p("If your best client called tomorrow and asked for help outside your area of expertise, would you know who to bring into the conversation?"),
            p("I like that question because it gets to the heart of business development in public accounting. You can be excellent at your work, have a client’s trust, and still miss the opportunity to help them with something your firm already does well."),
            p("That’s where my business development training comes in. We practice the conversations that many technically strong professionals hesitate to start."),
            ul(
                [
                    "How do you ask what’s changing in a client’s business when the meeting is supposed to be about their tax return?",
                    "How do you introduce a colleague without making it feel like a sales pitch?",
                    "How do you follow up when there’s no deadline giving you a reason to call?",
                ]
            ),
            p("Imposter syndrome shows up here, too. “Who am I to ask about their growth plans?” is a thought even experienced professionals have. It’s easier to move past it once you’ve said the question out loud, heard how it lands, and tried it again."),
            p("For an independent firm, that’s how relationship capital becomes a growth strategy. When clients know more of your people and see how your firm can help across their business, they have more reasons to call you first. That can lead to stronger retention, more work from existing clients, and more referrals."),
            p('If this is something you would like to explore for your team, please <a href="/contact/">reach out</a>.'),
        ]
    )


def post_vision_for_change():
    """Rachel's own LinkedIn post, supplied by the site owner."""
    return join(
        [
            p('In the book <a href="https://evolveordissolve.work/">Accounting For Times: Evolve or Dissolve</a>, <a href="https://www.linkedin.com/in/jessicalevin/">Dr. Jessica Leigh Levin, CMP, CAE, DES</a> and I write “If you aren’t changing, you’re dying”. We wrote that in 2019 or so, in a cafe with masks on deep in covid and before the woosa of PE &amp; AI were really at our doorstep.'),
            p("If we had to re-write it now, we may have said, “You will undoubtedly face change, what is your plan or your vision for it?” My mother always said, hindsight is 20/20, so I wanted to make sure we put it out there. There are exit strategies, partnership strategies, growth strategies and so forth. But a change strategy? Hmmm, that may be new to some, and what might that look like?"),
            p('<a href="https://www.linkedin.com/in/chelseasummers620/">Chelsea Summers</a> and I often kvetch about the order of actual change as we sit on our “virtual” park bench and people (firm) watch. Even the data supports a backwards order of things in terms of change and the retention of people (still one of the biggest and most costly problems to solve).'),
            p("Firms are ready to invest millions in less proven solutions (a quick fix, a new way, a shiny new AI product). We do this rather than increase our investment in people. Turns out, on average, L&amp;D budgets allocate approximately $2,500 per person per year for training. YIKES!"),
            p("It would behoove us as a profession of people serving, lifelong learners, that we look ahead and continue to change with precision and alongside an improvement mindset, with a bite size appetite for change, a menu of options and increased allocation set aside for investing in the people."),
        ]
    )


def post_whatever_it_takes():
    """Rachel's own LinkedIn post, supplied by the site owner. Saved as a draft: it refers to a download."""
    return join(
        [
            p("My doctoral journey led to a degree in business with a concentration in organizational leadership. Recently, I was asked if I was certified in “Change Management”. My knee jerk reaction was no. My response today would be different."),
            p("My path in education was very personal. Having quit high school at 17, this accomplishment reminds me that no two paths look the same. I moved 12x before I was 20, went to three different high schools, and even the bachelor degree took three colleges before I found my just right fit. Completing the doctorate for me was a straight line, a finished product and a dream. I did it for me."),
            p("So now, I’ve enrolled in a Change Management certification program. One part rebellion, one part maybe that’s what others need me to check the box for. Whatever it takes!"),
            p("But as I move through the coursework towards this certification I am starkly reminded of all the change management curriculum and 900 level coursework I have already completed. I assure you the doctoral detail in change management was significantly more in-depth than this certification curriculum."),
            p("When I say “whatever it takes” I mean it. I will actually do whatever it takes to help the profession move ahead, even if it means reliving, relearning and reminding. It’s the mission that drives me, one person and one firm at a time. If it takes genius: collateral, leveraging theory, education, experience and proof of concept. Overcome the odds, I will. We will."),
            p("The profession has been AI-ing all over the place and coming back to the “hows”. So I coworked this chart for you to download. It’s an easy to use CPA firm change management roadmap to guide the managing partner or AI committee, the CIO, marketer, CGO or CHRO. It applies theory using academic support. It can be applied to real world use cases based upon Kotter’s theory. If applied, any bit of AI you institute will undoubtedly have high adoption, ROI, and likely retain more employees, making the entire firm more profitable."),
            p("There is always a reason."),
        ]
    )


PAGES = {
    "home": home,
    "about": about,
    "services": services,
    "who-we-serve": who_we_serve,
    "speaking": speaking,
    "thought-leadership": thought_leadership,
    "insights": lambda: "",
    "published-works": published_works,
    "people-leaders-collab": collab,
    "partner-network": partner_network,
    "ai-assessment": ai_assessment,
    "contact": contact,
    # One page per service, saved as services--<slug>.html and published at /services/<slug>/.
    **{
        f"services--{slug}": (lambda a=area, t=title, sl=slug: service_page(a, t, sl))
        for area in ORDER
        for title, slug, _ in SERVICES[area][4]
    },
    # Starter articles are saved alongside the pages with a "post-" prefix.
    "post-business-development": post_business_development,
    "post-vision-for-change": post_vision_for_change,
    "post-whatever-it-takes": post_whatever_it_takes,
}

if __name__ == "__main__":
    OUT.mkdir(parents=True, exist_ok=True)
    for slug, build in PAGES.items():
        (OUT / f"{slug}.html").write_text(build() + "\n", encoding="utf-8")
        print("wrote", slug)
