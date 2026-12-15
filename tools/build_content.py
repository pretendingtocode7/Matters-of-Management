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
    return f"<!-- wp:latest-posts {json.dumps({'postsToShow': n, 'className': 'mom-latest'}, separators=(',', ':'))} /-->"


def gold(text):
    return f'<mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color has-gold-color">{text}</mark>'


def olive(text):
    return f'<mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color has-olive-color">{text}</mark>'


def eyebrow(text):
    return p(text, "mom-eyebrow")


def page_hero(title, lede, label="", tone=""):
    """The opening card on inner pages. tone: "" (green), "gold", "cream" or "sage"."""
    card = group([eyebrow(label) if label else "", h(title, 1), p(lede, "mom-lede")], "mom-page-hero__card")
    return group([card], cls("mom-page-hero mom-col-wide", f"mom-page-hero--{tone}" if tone else ""), tag="section", full=True, width=WIDE)


# Each service area keeps its colour from the Services page on its own pages.
AREA_TONE = {"people": "gold", "leadership": "cream", "growth": "sage", "change": ""}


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
        "Fractional HR and COO leadership, people strategy, recruiting, and talent advisory aligned with your firm’s business goals.",
        "The day-to-day and long-range people work that keeps good professionals in the firm and doing their best work.",
        [
            ("Fractional HR", "fractional-hr", "Senior HR leadership for a set number of days each month. You get someone who knows professional-services firms running your people function, without adding a full-time executive."),
            ("Fractional COO", "fractional-coo", "Operations leadership a set number of days each month, for firms that have outgrown the managing partner doing it all."),
            ("People strategy", "people-strategy", "A plan for hiring, developing, rewarding and keeping people that follows from where the firm intends to go over the next three to five years."),
            ("HR and talent advisory", "hr-talent-advisory", "A sounding board for partners and HR leaders on the hard calls: a difficult exit, a compensation reset, a restructure, a role that keeps turning over."),
            ("Recruiting", "recruiting", "Finding and hiring the people your firm needs, from experienced professionals to future leaders. We define the role, run the search and help you make an offer that gets accepted."),
        ],
    ),
    "leadership": (
        "Leadership &amp; culture",
        "compass",
        "Leadership development, executive coaching, partner retreats, cultural alignment, and board leadership.",
        "Building the judgment, habits and relationships that partners and rising leaders need to run a firm together.",
        [
            ("Leadership development and coaching", "leadership-development", "Programs for new managers through to managing partners, paired with one-to-one coaching so that what is learned in the room turns into changed behavior at work."),
            ("Executive coaching", "executive-coaching", "One-on-one coaching for managing partners, new partners and leaders stepping into bigger roles."),
            ("Partner retreats", "partner-retreats", "Retreats designed and facilitated around the decisions your partner group needs to make. Partners leave with agreements, owners and dates."),
            ("Cultural alignment", "cultural-alignment", "Finding the gaps between what the firm says it values and what people experience at their desks, then closing them. This matters most after a merger, a leadership change or fast growth."),
            ("Board leadership", "board-leadership", "Help for boards, executive committees and partner councils to govern well."),
        ],
    ),
    "growth": (
        "Strategy &amp; growth",
        "growth",
        "Strategic planning, business development training, growth management, value creation, and merger integration.",
        "Setting direction and building the firm’s capacity to grow without outrunning its people.",
        [
            ("Strategic planning", "strategic-planning", "A facilitated planning process that produces a short list of priorities, each with an owner, a timeline and the people plan it depends on."),
            ("Business development training", "business-development-training", "Training in business development, cross-selling and negotiation, built around real client conversations tied to revenue goals. Technically strong professionals practice asking what is changing in a client’s business, introducing a colleague without a sales pitch, and following up when no deadline gives them a reason to call."),
            ("Growth management", "growth-management", "Keeping capacity, leadership and culture in step with revenue, so that growth does not outrun the firm’s ability to deliver."),
            ("Value creation", "value-creation", "Identifying where the firm can increase what it is worth to clients, to its people and to future owners, and building the capability to deliver it."),
            ("Mergers, PE &amp; integration", "mergers-pe-integration", "People-first integration for private equity investors, platform firms and merging firms."),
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
                    [image("{{theme}}/assets/images/home-hero.svg", "Three figures with raised arms, each taller than the last, in front of a gold circle", "mom-hero__image")],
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

    proof = section(
        [
            group(
                [
                    eyebrow("Trusted by the profession"),
                    p("Speaker and contributor at:", "mom-proof__lead"),
                    ul(
                        [
                            "Accounting Today Firm Growth Forum",
                            "NYSSCPA",
                            "CPA Trendlines",
                            "CPAacademy",
                            "INSIDE Public Accounting",
                            "NAVI",
                        ],
                        "mom-proof",
                    ),
                ],
                "mom-proof-strip",
            )
        ],
        "mom-section--tight",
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
                    '<a href="/who-we-serve/#private-equity">Private equity &amp; platform firms</a>',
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
                        buttons(("Read insights ↗", "/insights/", True)),
                    ],
                    [
                        group(
                            [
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
                    [
                        group(
                            [
                                image("{{theme}}/assets/images/rachel-anevski.jpg", "Dr. Rachel Anevski, founder and CEO of Matters of Management", "mom-portrait"),
                                image("{{theme}}/assets/images/speaking-keynote.jpg", "Dr. Rachel Anevski speaking to a conference audience with a microphone in hand", "mom-founder__talk"),
                            ],
                            "mom-founder__photos",
                        )
                    ],
                    [
                        eyebrow("Founder"),
                        h("Meet Dr. Rachel Anevski"),
                        p("DBA · PHR · SHRM-CP · SSCM", "mom-credentials"),
                        p("Rachel has spent more than 20 years helping CPA firms and other professional-services firms hire, develop and keep their people. She advises managing partners and HR leaders on talent, leadership and change. She is the author of two books on the future of the profession and speaks at accounting conferences nationwide.", "mom-lede"),
                        buttons(("About Rachel \u2197", "/about/", False), ("Invite Rachel to speak", "/speaking/#request", True)),
                    ],
                ],
                "mom-founder",
                ["46%", "54%"],
            )
        ],
        "mom-band-cream",
    )

    books = section([h("Read Rachel’s books"), shortcode("[mom_books]")])

    duo = section(
        [
            columns(
                [
                    [
                        eyebrow("CPA People Leaders Collab"),
                        h("Better together."),
                        p("A developing community for HR and people leaders to exchange perspectives, learn together, and work through the challenges unique to CPA firms. Sessions are free and virtual."),
                        buttons(("See the Collab ↗", "/people-leaders-collab/", False)),
                    ],
                    [image("{{theme}}/assets/images/peer-circle.svg", "Five abstract figures with raised arms standing in a shallow arc", "mom-illustration")],
                ],
                "mom-with-art",
                ["54%", "46%"],
            )
        ],
        "mom-band-olive",
    )

    ai = section(
        [
            group(
                [
                    eyebrow("Free tool"),
                    h("How ready are your people for AI?"),
                    p("Take the free 10-minute AI readiness assessment. You’ll see where your firm stands on roles, skills and adoption, plus the first three steps to take."),
                    shortcode('[mom_assessment_link text="Take the assessment"]'),
                ],
                "mom-panel",
            )
        ]
    )

    ways = section(
        [
            h("Three ways to start"),
            columns(
                [
                    [group([h("Fractional", 3), p("Senior HR or operations leadership a set number of days each month, without a full-time hire.")], "mom-card")],
                    [group([h("Project", 3), p("A defined engagement with a clear scope, timeline and fee: a people strategy, a merger integration, a recruiting search.")], "mom-card")],
                    [group([h("Session", 3), p("One facilitated workshop, retreat or keynote for your partners, leaders or teams.")], "mom-card")],
                ],
                "mom-cards",
            ),
            buttons(("Start a conversation ↗", "/contact/", False)),
        ],
        "mom-band-ink",
    )

    return join([hero, proof, plan, support, ai, ways, founder, books, insights, duo, cta()])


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
                            p("Rachel’s work spans the whole employee lifecycle: fractional HR and operations leadership, recruiting, leadership development, executive coaching and board leadership. She also helps firms through change, from AI adoption to mergers and private-equity integration. Her training programs use DISC and behavioral science to help professionals communicate, lead and hold each other accountable."),
                            p("She holds a doctorate in business with a concentration in organizational leadership and is co-author, with Dr. Jessica Levin, of <a href=\"https://evolveordissolve.work/\">Accounting For Times: Evolve or Dissolve</a>, a book on the history of accounting and law firms and what their survival requires next, and author of <a href=\"https://www.amazon.com/dp/B0FTK3F8S1\">Train Your Successor™</a>, on training and retaining future leaders in public accounting firms. She works with managing partners, firm leaders and HR professionals on people-first strategies for retention, leadership development and growth, and speaks regularly at CPA conferences, leadership summits and firm retreats."),
                            buttons(("Invite Rachel to speak ↗", "/speaking/#request", False), ("Read her published work", "/published-works/", True)),
                            ],
                        ],
                        "mom-founder",
                        ["34%", "66%"],
                    )
                ],
                "mom-band-olive",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Credentials"),
                                ul(
                                    [
                                        "Doctor of Business Administration (DBA), organizational leadership",
                                        "PHR (Professional in Human Resources)",
                                        "SHRM-CP (SHRM Certified Professional)",
                                        "Six Sigma certified in change management (SSCM)",
                                    ],
                                    "mom-checks mom-checks--light",
                                ),
                            ],
                            [
                                h("In the profession"),
                                ul(
                                    [
                                        "Contributor to the IPA HR report",
                                        'Leads the <a href="/people-leaders-collab/">CPA HR People Leaders Collab</a>, a free virtual community for HR and people leaders at CPA firms',
                                        "Speaker at the Accounting Today Firm Growth Forum, NYSSCPA, CPA Trendlines and CPAacademy",
                                    ],
                                    "mom-checks mom-checks--light",
                                ),
                            ],
                        ],
                        "mom-pair",
                        ["50%", "50%"],
                    )
                ]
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
        tiles = [
            group(
                [
                    image("{{theme}}/assets/images/service-" + slug + ".svg", "", "mom-svc-tile__art"),
                    h(f'<a href="/services/{slug}/">{title}</a>', 3, anchor=slug),
                    p(DETAILS[slug]["lede"]),
                ],
                "mom-svc-tile",
            )
            for title, slug, _ in items
        ]
        inner.append(
            columns(
                [[group([h(name, anchor=key), p(intro)], f"mom-area mom-icon mom-icon--{icon}")], [group(tiles, "mom-svc-tiles")]],
                f"mom-service-group mom-service-group--{key}",
                ["32%", "68%"],
            )
        )
    blocks.append(section(inner, "mom-section--flush-top"))

    blocks.append(
        section(
            [
                h("How an engagement starts"),
                columns(
                    [
                        [group([h("A conversation", 3), p("We talk through the firm’s goals, its people and what has already been tried.")], "mom-step")],
                        [group([h("A proposal", 3), p("You receive a scope, a timeline and a fee in plain terms.")], "mom-step")],
                        [group([h("The work", 3), p("Engagements run as a monthly fractional arrangement, a defined project or a single facilitated session, depending on the need.")], "mom-step")],
                    ],
                    "mom-steps",
                ),
            ],
            "mom-band-ink",
        )
    )
    blocks.append(cta())
    return join(blocks)


from build_illustrations import ART  # noqa: E402  (one drawing per service; each returns its alt text first)


def service_page(area_key, title, slug):
    """One page per service, at /services/<slug>/."""
    area_name = SERVICES[area_key][0]
    d = DETAILS[slug]
    return join(
        [
            page_hero(title, d["lede"], area_name, AREA_TONE[area_key]),
            section(
                [
                    columns(
                        [
                            [h("Why firms need it"), p(d["body"][0]), p(d["body"][1])],
                            [image("{{theme}}/assets/images/service-" + slug + ".svg", ART[slug]()[0], "mom-illustration")],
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
                            [h("Firms usually call when")],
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
                    h("How it works"),
                    columns([[group([h(t, 3), p(x)], "mom-step")] for t, x in d["steps"]], "mom-steps mom-steps--path"),
                ],
                "mom-band-ink",
            ),
            cta(),
        ]
    )


def mergers_page():
    """Mergers, PE & integration: its own layout, from Rachel's copy."""
    slug = "mergers-pe-integration"
    cards = [
        ("Retention first", "Identify the people and relationships the deal depends on, and put retention plans, conversations and incentives in place before day one."),
        ("Benefits and policy alignment", "Compare benefits, compensation structures, time-off and policies across firms, and build one fair, competitive package with a clear transition timeline."),
        ("Clear communication", "Plan what people hear, from whom and when, so staff hear news from their leaders instead of the rumor mill. We partner with your marketing team so internal and client messages match."),
        ("Culture and leadership integration", "Bring partner groups and leadership teams together around shared expectations, decision rights and ways of working."),
        ("Change management", "Apply proven change models, backed by Six Sigma change management certification, so integration milestones stick after the announcement."),
        ("Fractional HR and COO support", "Senior people and operations leadership during the integration period, without adding a permanent hire."),
    ]
    steps = [
        ("Pre-close people review", "Key-person risk, benefits and policy gaps, and culture fit."),
        ("Day-one plan", "Retention conversations, communication plan and leadership messaging."),
        ("First 100 days", "Benefits alignment, role clarity, manager support and pulse surveys."),
        ("Integration complete", "Handover to the firm’s own HR team, with a retention and engagement report."),
    ]
    return join(
        [
            page_hero(
                "The deal closes. Then the people decide if it works.",
                "People-first integration for private equity investors, platform firms and merging professional-services firms. We keep your best people, align how they’re paid and supported, and replace uncertainty with a clear plan.",
                SERVICES["growth"][0],
                AREA_TONE["growth"],
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("The problem"),
                                p("Most of a professional-services firm’s value walks out the door every night. After an acquisition or merger, partners and staff are asking the same questions: Will my role change? What happens to my benefits? Who do I report to now?"),
                                p("When those questions go unanswered, the best people leave first, and they often take clients with them."),
                                buttons(("Talk about your integration ↗", "/contact/", False)),
                            ],
                            [image("{{theme}}/assets/images/service-" + slug + ".svg", ART[slug]()[0], "mom-illustration")],
                        ],
                        "mom-with-art",
                        ["56%", "44%"],
                    )
                ]
            ),
            section(
                [
                    h("What we do"),
                    columns([[group([h(t, 3), p(x)], "mom-card")] for t, x in cards], "mom-cards mom-cards--three"),
                ],
                "mom-band-cream",
            ),
            section(
                [
                    columns(
                        [
                            [h("Who it’s for")],
                            [
                                ul(
                                    [
                                        "Private equity firms investing in accounting, wealth management and other professional-services firms",
                                        "Platform firms adding acquisitions",
                                        "CPA and professional-services firms merging or merging in",
                                    ],
                                    "mom-checks mom-checks--one",
                                )
                            ],
                        ],
                        "mom-signs",
                        ["34%", "66%"],
                    )
                ],
                "mom-band-olive",
            ),
            section(
                [
                    h("How an engagement runs"),
                    columns([[group([h(t, 3), p(x)], "mom-step")] for t, x in steps], "mom-steps mom-steps--path"),
                ],
                "mom-band-ink",
            ),
            cta("Protect the value", "you just bought.", "Whether you’re evaluating a deal or already integrating, we can start with a conversation about your people."),
        ]
    )


PROGRAMS = [
    ("Communication That Connects", "Help professionals adapt how they speak, write and listen to the person in front of them, using DISC styles.", "Staff through partners", "Half-day workshop or a series of shorter sessions"),
    ("High-Performing Teams", "Build the trust, clarity and accountability that let teams take on more without burning out.", "Teams and team leaders", "Workshop or team offsite"),
    ("Women in Leadership", "Practical skills, visibility and sponsorship for women moving into manager, director and partner roles.", "Women leaders and the firms developing them", "Cohort program or single session"),
    ("Mentoring That Works", "A structure for mentors and mentees, from setting goals to holding useful conversations, so mentoring builds future leaders.", "Firms launching or refreshing a mentoring program", "Program design plus mentor and mentee training"),
    ("Accountability and Psychological Safety", "Give high performers the safety to stretch and the habits to follow through, including DISC-matched accountability partners.", "Teams in public accounting and industry", "Workshop"),
    ("Time Management for High Performers", "Help busy professionals protect focus and priorities, using DISC to match strategies to working style.", "Managers and senior staff", "Workshop"),
    ("Business Development for Professionals", "Turn technically strong professionals into confident relationship builders who can grow the firm.", "Managers, directors and new partners", "Workshop or multi-session program"),
    ("Judgment, Critical Thinking and Ethics", "Sharpen decision-making when change and AI make the right answer less obvious. Includes case studies.", "CPAs at every level", "50–110 minutes; CPE available"),
    ("Leading Through Change", "Give leaders the models and language to lead people through new systems, AI adoption and firm changes.", "Partners and managers", "Session or workshop; CPE available"),
]


def programs():
    def card(title, text, who, fmt):
        return [
            group(
                [
                    h(title, 3),
                    p(text),
                    ul([f"<strong>Who it’s for:</strong> {who}", f"<strong>Format:</strong> {fmt}"], "mom-meta"),
                ],
                "mom-card mom-program",
            )
        ]

    steps = [
        ("Conversation", "We learn your goals, your people and what you’ve tried before."),
        ("Tailoring", "We adapt the program to your firm’s language, cases and culture."),
        ("Delivery", "In person or virtual, as a single session or a series."),
        ("Follow-through", "Tools, accountability check-ins and an optional measurement survey so the learning sticks."),
    ]
    return join(
        [
            page_hero(
                "Training that changes how people work.",
                "Ready-to-run programs for firms that want stronger communicators, leaders and teams. Each program is interactive, built on behavioral science and DISC, and tailored to your firm before we start.",
                "Programs &amp; workshops",
                "sage",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Nine programs, each tailored to your firm"),
                                p("Pick one program or combine several into a series. Every program is adapted to your firm’s language, cases and culture before the first session.", "mom-lede"),
                                buttons(("Bring a program to your firm ↗", "/contact/", False)),
                            ],
                            [image("{{theme}}/assets/images/programs.svg", "A facilitator standing beside a board with a rising line, facing a group of four", "mom-illustration")],
                        ],
                        "mom-with-art",
                        ["56%", "44%"],
                    )
                ]
            ),
            section(
                [h("Programs"), columns([card(*x) for x in PROGRAMS], "mom-cards mom-cards--three")],
                "mom-band-cream",
            ),
            section(
                [
                    h("How it works"),
                    columns([[group([h(t, 3), p(x)], "mom-step")] for t, x in steps], "mom-steps mom-steps--path"),
                ],
                "mom-band-ink",
            ),
            cta("Not sure which", "program fits?", "Tell us what you’re seeing in your people, and we’ll recommend a starting point.", "Let’s talk ↗"),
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
                            [
                                eyebrow("Our primary focus"),
                                h("CPA &amp; accounting firms", anchor="cpa-firms"),
                                p("Accounting firms face a shrinking pipeline of graduates, retiring partners, private-equity interest, new advisory service lines and AI changing entry-level work, all at the same time. Each of those is a people question before it is anything else.", "mom-lede"),
                            ],
                            [image("{{theme}}/assets/images/who-we-serve.svg", "One large gold circle holding a figure, linked by dotted lines to three smaller circles each holding a figure", "mom-illustration")],
                        ],
                        "mom-with-art",
                        ["56%", "44%"],
                    ),
                    h("Where firms ask for help most", 3),
                    ul(
                        [
                            "Keeping managers and senior managers who are weighing whether partnership is worth it",
                            "Preparing the next generation of partners and planning leadership succession",
                            "Building an HR function that can keep up with the firm’s growth",
                            "Integrating people and culture after a merger or acquisition",
                            "Helping partners lead change, including the move to AI-supported work",
                        ],
                        "mom-checks mom-checks--light",
                    ),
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
                            [h("Private equity and platform firms", 3, anchor="private-equity"), p('Investors and platform firms acquiring accounting, wealth management and other professional-services firms, who need the people side of the deal to hold. <a href="/services/mergers-pe-integration/">See mergers, PE and integration</a>.')],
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


SESSIONS = [
    ("Steady Judgment on Shifting Ground: Ethical Decision-Making During Change", "How professionals make sound ethical calls when processes, policies and technology change faster than the rules. Includes a case study with breakout discussion.", "CPAs and firm leaders", "110 min workshop; CPE"),
    ("Ethics in an AI World: When to Trust the Machine and When to Trust Yourself", "What happens when AI moves faster than firm policy, who owns that gap, and how to keep revenue pressure from steering decisions.", "CPAs at every level", "50 min; 1 CPE credit"),
    ("Leading Change in Accounting: Transforming People, Processes and Performance", "Change has an art and a science. Attendees learn the three most-used change models (Lewin, Kotter and ADKAR) and how to apply them inside a firm.", "Partners, managers, HR leaders", "35–60 min; CPE version available"),
    ("Breaking Point: Rebuilding an AI-Supported Workforce", "What happens to the associate pipeline when AI does the entry-level work. Covers AI as a people strategy, business acumen on a budget, and the skills new hires aren’t learning in school. Includes self-assessments.", "HR and people leaders", "50 min"),
    ("Safe to Stretch: Psychological Safety and Accountability for High Performers", "Why high performers need safety before they can change, and how to build accountability that lasts, including choosing an accountability partner.", "Teams in public accounting and industry", "Workshop, on-site"),
    ("Judgment and Critical Thinking in the AI Era", "How to question, test and decide well when tools produce answers instantly.", "CPAs and emerging leaders", "90 min"),
    ("From Technical Expert to Business Leader", "Leadership and followership for professionals becoming partners, mentors and advisors, with individual DISC profiles.", "New and aspiring partners", "Half-day or full-day workshop"),
    ("The Art of Persuasion: Mastering Presentations", "How new partners present ideas, win support and lead the room.", "New partners", "60 min, small groups"),
]


def speaking():
    def card(title, text, who, fmt):
        return [
            group(
                [
                    h(title, 3),
                    p(text),
                    ul([f"<strong>Best for:</strong> {who}", f"<strong>Format:</strong> {fmt}"], "mom-meta"),
                ],
                "mom-card mom-program",
            )
        ]

    return join(
        [
            page_hero(
                "Invite Rachel to speak.",
                "Practical, research-backed sessions on people, leadership and change for accounting and professional-services audiences. Every session is interactive, and most can be delivered for CPE credit.",
                "Speaking",
            ),
            section(
                [
                    buttons(("Request Rachel for your event ↗", "#request", False)),
                    group(
                        [
                            image("{{theme}}/assets/images/speaking-firm-growth-forum.jpg", "Dr. Rachel Anevski and Dr. Jessica Levin on stage presenting Accounting For Times at the Accounting Today Firm Growth Forum", "mom-gallery__item mom-gallery__item--wide"),
                            image("{{theme}}/assets/images/speaking-keynote.jpg", "Dr. Rachel Anevski speaking to a conference audience with a microphone in hand", "mom-gallery__item mom-gallery__item--tall"),
                            image("{{theme}}/assets/images/speaking-panel.jpg", "Dr. Rachel Anevski speaking as one of five panelists seated on a conference stage", "mom-gallery__item"),
                        ],
                        "mom-gallery",
                    ),
                ],
                "mom-section--tight",
            ),
            section(
                [h("Signature sessions"), columns([card(*x) for x in SESSIONS], "mom-cards mom-cards--three")],
                "mom-band-cream",
            ),
            section(
                [
                    columns(
                        [
                            [h("Formats")],
                            [
                                ul(
                                    [
                                        "Keynotes",
                                        "Breakout sessions",
                                        "Half- and full-day workshops",
                                        "Panels and moderated discussions",
                                        "Partner retreats",
                                        "Virtual webinars",
                                    ],
                                    "mom-checks",
                                )
                            ],
                        ],
                        "mom-signs",
                        ["34%", "66%"],
                    )
                ],
                "mom-band-olive",
            ),
            section(
                [
                    group(
                        [
                            h("Where Rachel has spoken"),
                            ul(
                                [
                                    "Accounting Today Firm Growth Forum",
                                    "NYSSCPA",
                                    "CPA Trendlines",
                                    "CPAacademy",
                                    "DFK",
                                    "CPA HR People Leaders Collab",
                                ],
                                "mom-proof",
                            ),
                        ],
                        "mom-panel",
                    ),
                    shortcode('[mom_events show="upcoming" heading="Upcoming events"]'),
                ],
            ),
            section(
                [
                    h(f"Request Rachel for {olive('your event.')}"),
                    p("Send the date, audience and theme, and we will reply with topic ideas and availability."),
                    shortcode("[mom_speaker_form]"),
                ],
                "mom-cta mom-cta--form",
                width="46rem",
            ),
        ]
    )


def published_works():
    return join(
        [
            page_hero(
                "Published works",
                "Books, authored articles and features in industry publications.",
                "Insights",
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
                                                '<a href="/speaking/#request">Invite us to speak</a>',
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
    "programs": programs,
    "insights": lambda: "",
    "published-works": published_works,
    "people-leaders-collab": collab,
    "partner-network": partner_network,
    "ai-assessment": ai_assessment,
    "contact": contact,
    # One page per service, saved as services--<slug>.html and published at /services/<slug>/.
    **{
        f"services--{slug}": (mergers_page if slug == "mergers-pe-integration" else (lambda a=area, t=title, sl=slug: service_page(a, t, sl)))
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
