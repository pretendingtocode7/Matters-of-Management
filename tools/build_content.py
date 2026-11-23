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
WIDE = "72rem"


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


def group(inner, c="", tag="div", full=False, width=None):
    a = {}
    if tag != "div":
        a["tagName"] = tag
    if full:
        a["align"] = "full"
    if c:
        a["className"] = c
    layout = {"type": "constrained"}
    if width:
        layout["contentSize"] = width
    a["layout"] = layout
    return (
        f"<!-- wp:group{attrs(a)} -->\n"
        f'<{tag} class="{cls("wp-block-group", "alignfull" if full else "", c)}">{join(inner)}</{tag}>\n'
        f"<!-- /wp:group -->"
    )


COL = {"72rem": "mom-col-wide", "52rem": "mom-col-mid", "46rem": "mom-col-text"}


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


def page_hero(title, lede, kicker=""):
    inner = [p(kicker, "mom-kicker") if kicker else "", h(title, 1), p(lede, "mom-lede")]
    return group(inner, "mom-page-hero mom-col-wide", tag="section", full=True, width=WIDE)


def cta(title, text, button_text="Start a conversation", url="/contact/", band="mom-band-gold"):
    return section([h(title), p(text, "mom-lede"), buttons((button_text, url, False))], band)


# --------------------------------------------------------------------------
# Services, grouped the way the positioning line groups them:
# people, leadership, growth.
# --------------------------------------------------------------------------

SERVICES = {
    "people": (
        "People",
        "The day-to-day and long-range people work that keeps good professionals in the firm and doing their best work.",
        [
            ("Fractional HR", "fractional-hr", "Senior HR leadership for a set number of days each month. You get someone who knows professional-services firms running your people function, without adding a full-time executive."),
            ("People strategy", "people-strategy", "A plan for hiring, developing, rewarding and keeping people that follows from where the firm intends to go over the next three to five years."),
            ("HR and talent advisory", "hr-talent-advisory", "A sounding board for partners and HR leaders on the hard calls: a difficult exit, a compensation reset, a restructure, a role that keeps turning over."),
            ("Cultural alignment", "cultural-alignment", "Finding the gaps between what the firm says it values and what people experience at their desks, then closing them. This matters most after a merger, a leadership change or fast growth."),
        ],
    ),
    "leadership": (
        "Leadership",
        "Building the judgment, habits and relationships that partners and rising leaders need to run a firm together.",
        [
            ("Leadership development and coaching", "leadership-development", "Programs for new managers through to managing partners, paired with one-to-one coaching so that what is learned in the room turns into changed behavior at work."),
            ("Partner retreats", "partner-retreats", "Retreats designed and facilitated around the decisions your partner group needs to make. Partners leave with agreements, owners and dates."),
            ("Business development training", "business-development-training", "Practical training that helps technical professionals build relationships, spot opportunities and ask for the work in a way that fits who they are."),
        ],
    ),
    "growth": (
        "Growth",
        "Turning strategy into results by planning for the people side of every change the firm takes on.",
        [
            ("AI strategy, integration and implementation", "ai-strategy", "AI planning that starts with people: which roles change, what skills are needed, how work is redesigned, and how to bring the team along so the tools get used."),
            ("Change management and implementation", "change-management", "Structure and follow-through for new systems, new service lines, mergers and reorganizations, so the change holds after the launch meeting."),
            ("Value creation", "value-creation", "Identifying where the firm can increase what it is worth to clients, to its people and to future owners, and building the capability to deliver it."),
            ("Growth management", "growth-management", "Keeping capacity, leadership and culture in step with revenue, so that growth does not outrun the firm's ability to deliver."),
            ("Strategic planning", "strategic-planning", "A facilitated planning process that produces a short list of priorities, each with an owner, a timeline and the people plan it depends on."),
        ],
    ),
}


def home():
    hero = group(
        [
            columns(
                [
                    [
                        h("Your growth plan is only as strong as the people carrying it out.", 1),
                        p("Matters of Management is a people, leadership and growth partner for professional-services firms, with deep roots in CPA firms. We connect business strategy to the people work it takes to deliver it.", "mom-lede"),
                        buttons(("Start a conversation", "/contact/", False), ("See our services", "/services/", True)),
                    ],
                    [image("{{theme}}/assets/images/partnership.jpg", "Sculpture of two abstract figures, one gold and one charcoal, rising together with arms raised", "mom-leaf")],
                ],
                "mom-hero__cols",
                ["58%", "42%"],
            )
        ],
        "mom-hero mom-col-wide",
        tag="section",
        full=True,
        width=WIDE,
    )

    pillar_cols = []
    for key in ("people", "leadership", "growth"):
        name, blurb, items = SERVICES[key]
        pillar_cols.append(
            [
                h(name, 3),
                p(blurb),
                ul([f'<a href="/services/#{slug}">{title}</a>' for title, slug, _ in items], "mom-plain-list"),
            ]
        )
    pillars = section(
        [
            h("Three kinds of work, one partner"),
            p("Most firms treat HR, leadership development and strategy as separate projects with separate advisors. We work across all three, because a strategy only succeeds when the right people are in place, well led and committed to it.", "mom-lede"),
            columns(pillar_cols, "mom-pillars"),
        ]
    )

    audiences = section(
        [
            group(
                [
                    p("Who we serve", "mom-kicker"),
                    h("Built around how CPA firms work"),
                    p("Partner structures, busy seasons, a tight talent pipeline and succession pressure shape every people decision in an accounting firm. We have spent years inside those realities, and the same experience carries to other partner-led firms.", "mom-lede"),
                ],
                "mom-audience-primary",
            ),
            columns(
                [
                    [h("Wealth management and RIA firms", 3), p("Growing advisory teams that need structure, next-generation leaders and a plan for succession.")],
                    [h("Law firms", 3), p("Partnerships working through talent retention, leadership transition and culture across practice groups.")],
                    [h("Engineering firms", 3), p("Technical firms developing managers and rainmakers from a bench of strong individual contributors.")],
                ],
                "mom-audiences",
            ),
            buttons(("See who we serve", "/who-we-serve/", True)),
        ],
        "mom-band-ink",
    )

    speaking = section(
        [
            columns(
                [
                    [
                        h("Speaking"),
                        p("Conference keynotes, association sessions and firm retreats on leadership, talent retention, culture and the people side of AI."),
                        buttons(("Speaking topics and calendar", "/speaking/", True)),
                    ],
                    [shortcode('[mom_events show="upcoming" limit="3"]')],
                ],
                "mom-split",
                ["38%", "62%"],
            )
        ]
    )

    assessment = section(
        [
            columns(
                [
                    [
                        h("Is your firm ready for AI?"),
                        p("The tools are the easy part. Our assessment looks at the people side: skills, roles, leadership and appetite for change, and shows you where to start."),
                    ],
                    [shortcode('[mom_assessment_link text="Take the AI assessment"]')],
                ],
                "mom-split",
                ["62%", "38%"],
            )
        ],
        "mom-band-mist mom-section--tight",
    )

    insights = section(
        [
            h("Insights"),
            latest_posts(3),
            buttons(("All insights", "/insights/", True)),
        ],
        width="52rem",
    )

    closing = cta(
        "Tell us what your firm is working toward",
        "A first conversation is about your goals and what is getting in the way. You will leave it with a clearer view of the people work ahead, whether or not we work together.",
    )
    return join([hero, pillars, audiences, speaking, assessment, insights, closing])


def about():
    return join(
        [
            page_hero(
                "People work, done by people who know firms",
                "Matters of Management helps professional-services firms connect what the business wants to achieve with the people, leaders and culture needed to achieve it.",
                "About",
            ),
            section(
                [
                    h("Why we exist"),
                    p("Firm leaders are trained as accountants, lawyers, advisors and engineers. Few were trained to hire well, develop leaders, manage change or build a culture people want to stay in. Yet those are the things that decide whether a strategic plan succeeds."),
                    p("We bring that missing discipline. Sometimes we act as a firm's fractional HR leader. Sometimes we coach its partners, facilitate its retreat or guide a major change. In every case the work starts from the firm's business goals and works back to the people decisions that support them."),
                    h("How we work"),
                    ul(
                        [
                            "<strong>Strategy first.</strong> Every engagement begins with what the firm is trying to achieve, then identifies the people work that goal depends on.",
                            "<strong>Inside the firm, alongside its leaders.</strong> We work with partners, HR teams and rising leaders directly, in the flow of the firm's real decisions.",
                            "<strong>Built to last after we leave.</strong> We transfer skills and set up routines so progress continues without us.",
                            "<strong>Candid.</strong> Partners hear what they need to hear, delivered with respect and a plan.",
                        ]
                    ),
                ],
                width="46rem",
            ),
            section(
                [
                    p("Founder", "mom-kicker"),
                    h("Rachel Anevski, MAOB, PHR, SHRM-CP"),
                    p("Rachel Anevski is the founder and CEO of Matters of Management. She has spent more than 20 years in talent development, organizational leadership and fractional HR consulting, advising CPA firms that range from boutique practices to large regional firms.", "mom-lede"),
                    p("She works with managing partners, firm leaders and HR professionals on people-first strategies for retention, leadership development and growth, and speaks regularly at CPA conferences, leadership summits and firm retreats."),
                    todo("Confirm or replace this bio. Add a headshot, career history, education, books and anything personal you want visitors to know. The two paragraphs above are drawn from Rachel's public AICPA speaker profile."),
                    buttons(("Invite Rachel to speak", "/speaking/", False), ("Read her published work", "/published-works/", True)),
                ],
                "mom-band-mist",
                width="46rem",
            ),
            cta("See how we could work with your firm", "Start with a conversation about where the firm is headed and what is standing in the way."),
        ]
    )


def services():
    blocks = [
        page_hero(
            "Services that connect strategy to people",
            "Twelve services in three areas. Firms often start with one and add others as their needs change.",
            "Services",
        )
    ]
    inner = []
    for key in ("people", "leadership", "growth"):
        name, blurb, items = SERVICES[key]
        svc = [group([h(title, 3, anchor=slug), p(text)], "mom-service") for title, slug, text in items]
        inner.append(columns([[h(name), p(blurb)], svc], f"mom-service-group mom-service-group--{key}", ["34%", "66%"]))
    blocks.append(section(inner))
    blocks.append(
        section(
            [
                h("How an engagement starts"),
                ul(
                    [
                        "<strong>A conversation.</strong> We talk through the firm's goals, its people and what has already been tried.",
                        "<strong>A proposal.</strong> You receive a scope, a timeline and a fee in plain terms.",
                        "<strong>The work.</strong> Engagements run as a monthly fractional arrangement, a defined project or a single facilitated session, depending on the need.",
                    ]
                ),
                todo("Confirm how engagements are structured and priced (retainer, project, day rate) and adjust the three steps above."),
            ],
            "mom-band-mist",
            width="46rem",
        )
    )
    blocks.append(cta("Not sure which service fits?", "Describe the situation and we will tell you where we would start."))
    return join(blocks)


def who_we_serve():
    return join(
        [
            page_hero(
                "Partner-led firms where people are the product",
                "Our deepest experience is in CPA firms. The same approach serves other professional-services firms that share their structure and their pressures.",
                "Who we serve",
            ),
            section(
                [
                    columns(
                        [
                            [h("CPA firms"), p("Our primary focus", "mom-kicker")],
                            [
                                p("Accounting firms face a shrinking pipeline of graduates, retiring partners, private-equity interest, new advisory service lines and AI changing entry-level work, all at the same time. Each of those is a people question before it is anything else.", "mom-lede"),
                                p("We work with firms from boutique practices to large regional firms on the issues that come up most:"),
                                ul(
                                    [
                                        "Keeping managers and senior managers who are weighing whether partnership is worth it",
                                        "Preparing the next generation of partners and planning leadership succession",
                                        "Building an HR function that can keep up with the firm's growth",
                                        "Integrating people and culture after a merger or acquisition",
                                        "Helping partners lead change, including the move to AI-supported work",
                                    ]
                                ),
                            ],
                        ],
                        "mom-service-group",
                        ["34%", "66%"],
                    )
                ]
            ),
            section(
                [
                    h("Other firms we work with"),
                    columns(
                        [
                            [h("Wealth management and RIA firms", 3), p("Advisory firms that have grown from a founder and a few advisors into a real organization, and now need roles, career paths, leadership depth and a succession plan clients can trust.")],
                            [h("Law firms", 3), p("Partnerships dealing with associate retention, lateral integration, leadership transition and the cultural differences between practice groups and offices.")],
                            [h("Engineering firms", 3), p("Technical firms that promote their best engineers into management and need those new leaders to coach, delegate, develop business and plan ahead.")],
                        ],
                        "mom-audiences",
                    ),
                ],
                "mom-band-ink",
            ),
            section(
                [
                    h("What these firms have in common"),
                    p("Ownership sits with partners who also serve clients. Expertise walks out of the door every evening. Leaders are promoted for technical skill. Growth depends on developing people faster than the market can supply them. If that describes your firm, our work will fit."),
                ],
                width="46rem",
            ),
            cta("Talk to us about your firm", "Tell us the size of the firm, where it is headed and what is keeping you up at night."),
        ]
    )


def speaking():
    return join(
        [
            page_hero(
                "Speaking",
                "Keynotes, conference sessions and firm retreats that give leaders something they can use the following Monday.",
            ),
            section(
                [
                    h("Topics"),
                    ul(
                        [
                            "<strong>Transformational leadership and talent retention.</strong> What leaders do that makes good people stay.",
                            "<strong>Developing the next generation of firm leaders.</strong> Building partner-ready professionals on purpose.",
                            "<strong>Fractional HR for CPA firms.</strong> When it makes sense, what it costs and what to expect.",
                            "<strong>Firm culture and engagement.</strong> Closing the gap between stated values and daily experience.",
                            "<strong>The people side of AI.</strong> Preparing roles, skills and leaders for AI-supported work.",
                        ]
                    ),
                    todo("Confirm this topic list. The first four come from Rachel's public speaker profile and the fifth from the services list. Add session formats and lengths if you offer set options."),
                ],
                width="46rem",
            ),
            section(
                [h("Upcoming engagements"), shortcode("[mom_events]")],
                "mom-band-mist",
                width="52rem",
            ),
            cta(
                "Invite us to speak",
                "Send the date, audience and theme, and we will reply with topic ideas and availability.",
                "Request a speaker",
                band="mom-band-ink",
            ),
        ]
    )


def thought_leadership():
    return join(
        [
            page_hero(
                "Thought leadership",
                "Articles, books and features on leading people in professional-services firms.",
            ),
            section(
                [
                    columns(
                        [
                            [
                                h("Insights"),
                                p("Short, practical articles on people, leadership and growth."),
                                latest_posts(4),
                                buttons(("All insights", "/insights/", True)),
                            ],
                            [
                                h("Published works"),
                                p("Books, authored articles and features in industry publications, including the IPA HR report."),
                                buttons(("See published works", "/published-works/", True)),
                                todo('"Insights" is a working name for the articles section. To rename it, change the page title under Pages and the menu labels in Appearance → Editor.'),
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
                "Thought leadership",
            ),
            section(
                [
                    shortcode("[mom_works]"),
                    todo("Add each book, article and feature under Published works in the WordPress menu, including the IPA HR report. Each entry takes a title, publication, year, link and an optional cover image, and is filed as a Book, Article, Feature or Report."),
                ],
                width="52rem",
            ),
        ]
    )


def collab():
    return join(
        [
            page_hero(
                "CPA HR People Leaders Collab",
                "A peer group for the people who lead HR and talent in CPA firms.",
                "Community",
            ),
            section(
                [
                    h("Why a peer group"),
                    p("HR leaders in accounting firms are often a team of one or two, reporting to partners who have never worked in HR. The questions they face are specific to firms: partner compensation, busy-season burnout, campus recruiting, performance management for people who are also owners."),
                    p("The Collab brings those leaders together to compare notes, share what is working and solve problems with peers who face the same ones."),
                    h("What members get"),
                    ul(
                        [
                            "Regular facilitated sessions with a small group of peers",
                            "A confidential place to ask how other firms handle a situation",
                            "Templates, benchmarks and examples shared by members",
                            "Guest sessions on topics the group chooses",
                        ]
                    ),
                    todo("Working title and placeholder program details. Confirm the final name (Collab or Cohort), who it is for, the meeting schedule, the cost, group size and how to apply."),
                    h("Who it is for"),
                    p("HR directors, chief people officers, talent leaders and firm administrators who own the people function in a CPA firm."),
                ],
                width="46rem",
            ),
            cta("Ask about joining", "Tell us about your role and your firm, and we will send details on the next group.", "Express interest"),
        ]
    )


def partner_network():
    return join(
        [
            page_hero(
                "Partner network",
                "Trusted fractional-service providers we introduce to clients when a need falls outside our own work.",
                "Community",
            ),
            section(
                [
                    p("People work rarely stands alone. A firm fixing its talent pipeline may also need help with finance leadership, marketing, technology or operations. The providers below share our way of working: senior people, firm experience and advice that puts the client first.", "mom-lede"),
                    shortcode("[mom_partners]"),
                    todo("Add each provider under Partner network in the WordPress menu: name, specialty, short description, website and logo."),
                ]
            ),
            cta(
                "Work with professional-services firms too?",
                "If you provide fractional services to firms and share our approach, we would like to hear from you.",
                "Get in touch",
                band="mom-band-mist",
            ),
        ]
    )


def ai_assessment():
    return join(
        [
            page_hero(
                "AI readiness assessment",
                "Find out how prepared your people, leaders and culture are for AI-supported work.",
            ),
            section(
                [
                    h("What it looks at"),
                    p("Most AI assessments score technology and data. Ours looks at the things that decide whether a firm gets value from the tools it buys:"),
                    ul(
                        [
                            "<strong>Leadership.</strong> Whether partners agree on why the firm is adopting AI and what it should change.",
                            "<strong>Skills.</strong> Where the team stands today and what it will need to learn.",
                            "<strong>Roles and workflow.</strong> Which work changes first, and what happens to the people doing it.",
                            "<strong>Culture.</strong> How the firm has handled change before, and how much trust there is to draw on.",
                        ]
                    ),
                    shortcode('[mom_assessment_link text="Start the assessment"]'),
                    todo("Paste the assessment tool's address in Settings → Matters of Management and the button above will link to it. Confirm the four areas match what the tool measures, and say how long it takes and what the result looks like."),
                ],
                width="46rem",
            ),
            cta("Prefer to talk it through?", "We can walk your leadership team through the same questions in a working session."),
        ]
    )


def contact():
    return join(
        [
            page_hero(
                "Start a conversation",
                "Tell us a little about your firm and what you are working on. We will reply personally.",
                "Contact",
            ),
            section(
                [
                    columns(
                        [
                            [h("Send a message"), shortcode("[mom_contact_form]")],
                            [
                                h("Other ways to connect"),
                                shortcode("[mom_contact_details]"),
                                ul(
                                    [
                                        '<a href="/speaking/">Invite us to speak</a>',
                                        '<a href="/people-leaders-collab/">Ask about the People Leaders Collab</a>',
                                        '<a href="/ai-assessment/">Take the AI assessment</a>',
                                    ],
                                    "mom-plain-list",
                                ),
                                todo("Add the public email address, phone number and LinkedIn link in Settings → Matters of Management. They appear here and in the footer."),
                            ],
                        ],
                        "mom-split",
                        ["58%", "42%"],
                    )
                ]
            ),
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
}

if __name__ == "__main__":
    OUT.mkdir(parents=True, exist_ok=True)
    for slug, build in PAGES.items():
        (OUT / f"{slug}.html").write_text(build() + "\n", encoding="utf-8")
        print("wrote", slug)
