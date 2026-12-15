#!/usr/bin/env python3
"""Draws one illustration for each service page, in the site's figure style.

Each figure is a head and two raised arms. Run: python3 tools/build_illustrations.py
"""
import pathlib

INK, GOLD, GREEN, SAGE, CREAM, WHITE = "#262823", "#F2B93B", "#13533E", "#DFEAE3", "#F3F3EC", "#FFFFFF"
OUT = pathlib.Path(__file__).resolve().parent.parent / "themes/matters-of-management/assets/images"


def figure(x, y, s=1.0, fill=INK):
    """A figure standing at (x, y); s=1 is 117 units tall."""
    def pt(dx, dy):
        return f"{x + dx * s:.1f},{y + dy * s:.1f}"
    left = f"M{pt(0, 0)} C{pt(2.4, -52.6)} {pt(-26.6, -64.4)} {pt(-48.4, -117)} C{pt(-49.3, -52.6)} {pt(-29, -9.4)} {pt(-7.7, 2.3)} Z"
    right = f"M{pt(0, 0)} C{pt(-2.4, -52.6)} {pt(26.6, -64.4)} {pt(48.4, -117)} C{pt(49.3, -52.6)} {pt(29, -9.4)} {pt(7.7, 2.3)} Z"
    return f'<g fill="{fill}"><path d="{left}"/><path d="{right}"/><circle cx="{x:.1f}" cy="{y - 72.5 * s:.1f}" r="{11.7 * s:.1f}"/></g>'


def ground(x1, x2, y):
    return f'<path d="M{x1},{y} H{x2}" stroke="{INK}" stroke-opacity=".3" stroke-width="1.5" stroke-linecap="round"/>'


def spark(x, y, r, fill=GOLD):
    k = r * 0.28
    return f'<path d="M{x},{y - r} L{x + k},{y - k} L{x + r},{y} L{x + k},{y + k} L{x},{y + r} L{x - k},{y + k} L{x - r},{y} L{x - k},{y - k} Z" fill="{fill}"/>'


def svg(title, body, box="0 0 520 400"):
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{box}" role="img" aria-labelledby="t">\n'
        f'<title id="t">{title}</title>\n' + "\n".join(body) + "\n</svg>\n"
    )


def dotted(d):
    return f'<path d="{d}" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 11"/>'


def check(x, y, r, stroke=WHITE):
    return f'<path d="M{x - r * 0.45},{y + r * 0.02} L{x - r * 0.1},{y + r * 0.36} L{x + r * 0.48},{y - r * 0.32}" fill="none" stroke="{stroke}" stroke-width="{max(3, r * 0.17):.1f}" stroke-linecap="round" stroke-linejoin="round"/>'


def fractional_hr():
    """Part-time senior leadership: a dial with one quarter filled, beside a leader and team."""
    return (
        "A dial with one quarter filled in gold, beside a leader standing with two team members",
        [
            f'<circle cx="150" cy="150" r="108" fill="{SAGE}"/>',
            f'<path d="M150,150 L150,42 A108,108 0 0 1 258,150 Z" fill="{GOLD}"/>',
            f'<circle cx="150" cy="150" r="108" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 11"/>',
            f'<path d="M150,150 V42 M150,150 H258" stroke="{INK}" stroke-width="2.5" stroke-linecap="round"/>',
            f'<circle cx="150" cy="150" r="7" fill="{INK}"/>',
            ground(30, 500, 345),
            figure(318, 345, 1.2, INK),
            figure(414, 345, 0.82, GREEN),
            figure(476, 345, 0.7, GREEN),
        ],
    )


def people_strategy():
    """A plan that leads somewhere: a marked route from today's team to a flag on a hill."""
    return (
        "Two figures at the start of a dotted route marked with pins, leading to a flag on a hill",
        [
            f'<circle cx="170" cy="140" r="104" fill="{SAGE}"/>',
            f'<circle cx="420" cy="455" r="205" fill="{GREEN}"/>',
            dotted("M150,338 C250,338 216,236 304,238 C362,240 372,282 408,258"),
            f'<circle cx="214" cy="296" r="11" fill="{GOLD}" stroke="{INK}" stroke-width="2.5"/>',
            f'<circle cx="304" cy="238" r="11" fill="{GOLD}" stroke="{INK}" stroke-width="2.5"/>',
            f'<path d="M420,252 V128" stroke="{INK}" stroke-width="3" stroke-linecap="round"/>',
            f'<path d="M420,130 L478,150 L420,172 Z" fill="{GOLD}" stroke="{INK}" stroke-width="2.5" stroke-linejoin="round"/>',
            ground(20, 232, 345),
            figure(62, 345, 0.74, GREEN),
            figure(128, 345, 0.98, INK),
        ],
    )


def hr_talent_advisory():
    """A sounding board: two figures in conversation."""
    return (
        "Two figures in conversation, each with a speech bubble above",
        [
            f'<rect x="54" y="52" width="216" height="118" rx="26" fill="{SAGE}"/>',
            f'<path d="M132,168 L150,206 L176,168 Z" fill="{SAGE}"/>',
            f'<circle cx="118" cy="111" r="9" fill="{INK}"/><circle cx="162" cy="111" r="9" fill="{INK}"/><circle cx="206" cy="111" r="9" fill="{INK}"/>',
            f'<rect x="254" y="96" width="216" height="118" rx="26" fill="{GOLD}"/>',
            f'<path d="M352,212 L374,250 L394,212 Z" fill="{GOLD}"/>',
            f'<path d="M294,140 H430 M294,170 H392" stroke="{INK}" stroke-width="7" stroke-linecap="round"/>',
            ground(40, 480, 350),
            figure(160, 350, 0.98, INK),
            figure(366, 350, 0.98, GREEN),
        ],
    )


def recruiting():
    """The right person for the role: a line of figures, one picked out by a ring."""
    return (
        "Five figures in a row, with one in the middle picked out by a gold ring",
        [
            f'<circle cx="150" cy="150" r="118" fill="{SAGE}"/>',
            f'<circle cx="262" cy="232" r="96" fill="{GOLD}"/>',
            ground(30, 492, 330),
            figure(52, 330, 0.74, GREEN),
            figure(128, 330, 0.82, INK),
            figure(262, 330, 1.18, INK),
            figure(396, 330, 0.82, GREEN),
            figure(472, 330, 0.74, INK),
            f'<circle cx="262" cy="232" r="110" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 11"/>',
        ],
    )


def leadership_development():
    """Growing into leadership: figures on rising steps, the one at the top carrying a flag."""
    steps = []
    for i, (x, y, w) in enumerate([(40, 330, 150), (190, 270, 150), (340, 210, 150)]):
        steps.append(f'<rect x="{x}" y="{y}" width="{w}" height="{340 - y + 20}" rx="6" fill="{[SAGE, "#7FB29B", GREEN][i]}"/>')
    return (
        "Three figures standing on rising steps, the one at the top beside a flag",
        [
            f'<circle cx="388" cy="124" r="104" fill="{GOLD}"/>',
            *steps,
            ground(20, 505, 360),
            figure(115, 330, 0.8, GREEN),
            figure(265, 270, 0.92, INK),
            figure(400, 210, 1.08, INK),
            f'<path d="M462,210 V84" stroke="{INK}" stroke-width="3" stroke-linecap="round"/>',
            f'<path d="M462,86 L504,100 L462,116 Z" fill="{WHITE}" stroke="{INK}" stroke-width="2.5" stroke-linejoin="round"/>',
        ],
    )


def partner_retreats():
    """Partners around one table, reaching a decision."""
    return (
        "Five figures gathered around an oval table with a gold tick at its centre",
        [
            f'<circle cx="260" cy="150" r="118" fill="{SAGE}"/>',
            figure(96, 290, 0.8, GREEN),
            figure(178, 262, 0.9, INK),
            figure(260, 250, 1.0, GREEN),
            figure(342, 262, 0.9, INK),
            figure(424, 290, 0.8, GREEN),
            f'<ellipse cx="260" cy="306" rx="216" ry="62" fill="{INK}"/>',
            f'<ellipse cx="260" cy="296" rx="216" ry="62" fill="#7FB29B"/>',
            f'<ellipse cx="260" cy="296" rx="52" ry="24" fill="{GOLD}"/>',
            check(260, 296, 30, INK),
        ],
    )


def cultural_alignment():
    """Two groups becoming one firm: overlapping circles, with people meeting in the middle."""
    return (
        "Two overlapping circles, with figures from each side meeting in the middle",
        [
            f'<circle cx="186" cy="148" r="124" fill="{SAGE}"/>',
            f'<circle cx="334" cy="148" r="124" fill="{GOLD}"/>',
            f'<path d="M260,48.5 A124,124 0 0 1 260,247.5 A124,124 0 0 1 260,48.5 Z" fill="{GREEN}"/>',
            ground(30, 490, 350),
            figure(78, 350, 0.76, GREEN),
            figure(152, 350, 0.86, GREEN),
            figure(260, 350, 1.16, INK),
            figure(368, 350, 0.86, INK),
            figure(442, 350, 0.76, INK),
        ],
    )


def strategic_planning():
    """A plan with a clear aim: a route that ends at the centre of a target."""
    return (
        "Two figures beside a dotted line that runs to the centre of a target",
        [
            f'<circle cx="376" cy="166" r="126" fill="{SAGE}"/>',
            f'<circle cx="376" cy="166" r="90" fill="{WHITE}"/>',
            f'<circle cx="376" cy="166" r="56" fill="{GOLD}"/>',
            f'<circle cx="376" cy="166" r="22" fill="{GREEN}"/>',
            dotted("M96,196 C160,120 230,214 300,184"),
            f'<path d="M300,184 L352,170" stroke="{INK}" stroke-width="3" stroke-linecap="round"/>',
            f'<path d="M334,160 L354,169 L340,186" fill="none" stroke="{INK}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>',
            ground(30, 490, 350),
            figure(96, 350, 1.1, INK),
            figure(186, 350, 0.8, GREEN),
        ],
    )


def business_development_training():
    """Building relationships: people linked to one another, each link a new connection."""
    return (
        "Three figures linked by dotted arcs, each arc marked with a gold circle",
        [
            f'<circle cx="260" cy="210" r="150" fill="{SAGE}"/>',
            dotted("M92,270 C110,150 214,130 252,238"),
            dotted("M268,238 C306,130 410,150 428,270"),
            f'<circle cx="166" cy="166" r="26" fill="{GOLD}"/>',
            f'<path d="M154,166 H178 M166,154 V178" stroke="{INK}" stroke-width="4" stroke-linecap="round"/>',
            f'<circle cx="354" cy="166" r="26" fill="{GOLD}"/>',
            f'<path d="M342,166 H366 M354,154 V178" stroke="{INK}" stroke-width="4" stroke-linecap="round"/>',
            ground(30, 490, 352),
            figure(92, 352, 0.86, GREEN),
            figure(260, 352, 1.1, INK),
            figure(428, 352, 0.86, GREEN),
        ],
    )


def growth_management():
    """Growth that people can carry: rising bars with a figure on each and an upward line."""
    bars = [(60, 270, SAGE), (170, 228, "#7FB29B"), (280, 180, GOLD), (390, 124, GREEN)]
    body = [f'<circle cx="150" cy="132" r="100" fill="{SAGE}" opacity=".7"/>']
    for x, y, c in bars:
        body.append(f'<rect x="{x}" y="{y}" width="86" height="{350 - y}" rx="6" fill="{c}"/>')
    body.append(ground(30, 500, 350))
    for (x, y, c), s, f in zip(bars, (0.55, 0.62, 0.7, 0.8), (GREEN, INK, INK, INK)):
        body.append(figure(x + 43, y, s, f))
    body.append(dotted("M70,150 C160,150 230,96 318,70"))
    body.append(f'<path d="M306,56 L334,66 L314,88" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>')
    return ("Four rising bars with a figure standing on each, and a dotted line climbing above them", body)


def value_creation():
    """What the firm is worth: a gem held up between two figures."""
    return (
        "A gold gem above two figures with raised arms",
        [
            f'<circle cx="260" cy="170" r="140" fill="{SAGE}"/>',
            f'<path d="M196,84 H324 L372,142 L260,268 L148,142 Z" fill="{GOLD}"/>',
            f'<path d="M148,142 H372 M196,84 L228,142 L260,84 L292,142 L324,84 M228,142 L260,268 L292,142" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>',
            spark(410, 78, 26, GREEN),
            spark(110, 100, 14, INK),
            ground(30, 490, 352),
            figure(104, 352, 0.92, INK),
            figure(416, 352, 0.92, GREEN),
        ],
    )


def change_management():
    """From the old way to the new: people walking a path from one shape to another."""
    return (
        "Three figures moving along a dotted path from a square to a circle marked with a tick",
        [
            f'<rect x="34" y="150" width="150" height="150" rx="14" fill="{SAGE}"/>',
            f'<rect x="34" y="150" width="150" height="150" rx="14" fill="none" stroke="{INK}" stroke-width="2.5" stroke-dasharray="1 11" stroke-linecap="round"/>',
            f'<circle cx="396" cy="170" r="110" fill="{GOLD}"/>',
            f'<circle cx="396" cy="170" r="78" fill="{GREEN}"/>',
            check(396, 170, 78, WHITE),
            dotted("M110,225 C190,225 230,330 300,330 C340,330 352,300 372,268"),
            ground(60, 500, 352),
            figure(120, 352, 0.72, GREEN),
            figure(216, 352, 0.86, INK),
            figure(318, 352, 1.0, INK),
        ],
    )


def ai_strategy():
    """AI in support of people: one large spark connected to each member of the team."""
    return (
        "A large gold spark above three figures, joined to each by a dotted line",
        [
            f'<rect x="150" y="26" width="220" height="190" rx="30" fill="{GREEN}"/>',
            spark(260, 120, 78, GOLD),
            spark(336, 62, 18, WHITE),
            spark(186, 180, 12, WHITE),
            dotted("M196,216 C170,236 138,248 122,268"),
            dotted("M260,218 V252"),
            dotted("M324,216 C350,236 382,248 398,268"),
            ground(30, 490, 356),
            figure(120, 356, 0.84, GREEN),
            figure(260, 356, 1.0, INK),
            figure(400, 356, 0.84, GREEN),
        ],
    )


def fractional_coo():
    """Keeping the firm running: a board of work with owners ticked off, and the person who runs it."""
    rows = []
    for i, y in enumerate([96, 152, 208, 264]):
        done = i < 3
        rows.append(f'<circle cx="92" cy="{y}" r="17" fill="{GREEN if done else WHITE}" stroke="{INK}" stroke-width="2.5"/>')
        if done:
            rows.append(check(92, y, 17))
        rows.append(f'<path d="M128,{y} H{[262, 236, 276, 214][i]}" stroke="{INK}" stroke-width="7" stroke-linecap="round" stroke-opacity="{1 if done else .35}"/>')
    return (
        "A board listing four pieces of work, three ticked off, beside the leader who runs it and two team members",
        [
            f'<circle cx="404" cy="140" r="100" fill="{GOLD}"/>',
            f'<rect x="46" y="52" width="264" height="256" rx="22" fill="{SAGE}"/>',
            *rows,
            ground(30, 500, 350),
            figure(372, 350, 1.2, INK),
            figure(452, 350, 0.76, GREEN),
        ],
    )


def executive_coaching():
    """One leader, one coach: a conversation that lifts the leader a step higher."""
    return (
        "A coach standing beside a leader who is one step up, with a gold spark above the leader",
        [
            f'<circle cx="170" cy="170" r="112" fill="{SAGE}"/>',
            f'<rect x="262" y="262" width="218" height="98" rx="8" fill="{GREEN}"/>',
            ground(24, 500, 360),
            dotted("M190,176 C232,120 286,104 338,112"),
            spark(372, 84, 34),
            figure(150, 360, 0.94, GREEN),
            figure(372, 262, 1.12, INK),
        ],
    )


def board_leadership():
    """Governing well: the firm's leaders under one roof, each with a clear place."""
    cols = "".join(f'<rect x="{x}" y="150" width="22" height="182" rx="4" fill="{GREEN}"/>' for x in (86, 194, 304, 412))
    return (
        "A building with a gold roof and four columns, with a figure standing in each of the three spaces between them",
        [
            f'<circle cx="260" cy="200" r="150" fill="{SAGE}"/>',
            f'<path d="M260,34 L470,132 H50 Z" fill="{GOLD}" stroke="{INK}" stroke-width="2.5" stroke-linejoin="round"/>',
            f'<rect x="62" y="132" width="396" height="18" rx="4" fill="{INK}"/>',
            cols,
            f'<rect x="50" y="332" width="420" height="22" rx="5" fill="{INK}"/>',
            figure(151, 332, 0.64, INK),
            figure(260, 332, 0.74, INK),
            figure(369, 332, 0.64, INK),
        ],
    )


def mergers_pe_integration():
    """Two firms joined: people crossing a bridge from each side and meeting in the middle."""
    return (
        "Two platforms joined by a gold bridge, with figures from each side walking toward one another",
        [
            f'<circle cx="260" cy="120" r="96" fill="{SAGE}"/>',
            f'<path d="M150,300 Q260,196 370,300 Z" fill="{GOLD}" stroke="{INK}" stroke-width="2.5" stroke-linejoin="round"/>',
            f'<rect x="20" y="300" width="170" height="70" rx="8" fill="{GREEN}"/>',
            f'<rect x="330" y="300" width="170" height="70" rx="8" fill="{INK}"/>',
            figure(66, 300, 0.74, GREEN),
            figure(138, 300, 0.86, GREEN),
            figure(260, 248, 1.0, INK),
            figure(382, 300, 0.86, INK),
            figure(454, 300, 0.74, INK),
        ],
    )


def programs():
    """Training in the room: a facilitator at a board with a group learning together."""
    return (
        "A facilitator standing beside a board with a rising line, facing four seated-height figures",
        [
            f'<circle cx="372" cy="250" r="128" fill="{SAGE}"/>',
            f'<rect x="40" y="56" width="230" height="150" rx="16" fill="{GREEN}"/>',
            f'<path d="M72,168 L122,132 L166,150 L236,92" fill="none" stroke="{GOLD}" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>',
            f'<circle cx="236" cy="92" r="10" fill="{GOLD}"/>',
            f'<path d="M96,206 L70,262 M214,206 L240,262" stroke="{INK}" stroke-width="3" stroke-linecap="round"/>',
            ground(24, 500, 350),
            figure(150, 350, 1.14, INK),
            figure(290, 350, 0.6, GREEN),
            figure(350, 350, 0.6, INK),
            figure(410, 350, 0.6, GREEN),
            figure(470, 350, 0.6, INK),
        ],
    )


def home_hero():
    """The home page picture: people growing together, in the same style as the rest of the site."""
    return (
        "Three figures with raised arms, each taller than the last, in front of a gold circle",
        [
            f'<rect x="0" y="0" width="600" height="400" fill="{SAGE}"/>',
            f'<circle cx="96" cy="70" r="150" fill="{CREAM}"/>',
            f'<circle cx="404" cy="176" r="150" fill="{GOLD}"/>',
            f'<circle cx="404" cy="176" r="176" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 11"/>',
            f'<rect x="0" y="352" width="600" height="48" fill="{GREEN}"/>',
            figure(146, 352, 1.0, GREEN),
            figure(272, 352, 1.42, INK),
            figure(424, 352, 1.9, INK),
            spark(528, 62, 24, INK),
            spark(54, 300, 12, GREEN),
        ],
        "0 0 600 400",
    )


def who_we_serve():
    """One primary audience and three related ones."""
    return (
        "One large gold circle holding a figure, linked by dotted lines to three smaller circles each holding a figure",
        [
            f'<circle cx="176" cy="200" r="150" fill="{GOLD}"/>',
            dotted("M300,128 C330,112 344,108 366,104"),
            dotted("M326,214 C356,222 374,226 398,232"),
            dotted("M282,300 C304,318 316,324 338,330"),
            f'<circle cx="420" cy="92" r="64" fill="{SAGE}"/>',
            f'<circle cx="452" cy="232" r="56" fill="#7FB29B"/>',
            f'<circle cx="392" cy="336" r="60" fill="{GREEN}"/>',
            figure(176, 316, 1.5, INK),
            figure(420, 140, 0.6, GREEN),
            figure(452, 272, 0.54, INK),
            figure(392, 380, 0.58, WHITE),
        ],
    )


# Pictures that are not tied to one service: file name -> drawing.
EXTRA = {"home-hero": home_hero, "who-we-serve": who_we_serve, "programs": programs}

# Service slug -> drawing. The alt text for each is the first item it returns.
ART = {
    "fractional-hr": fractional_hr,
    "fractional-coo": fractional_coo,
    "people-strategy": people_strategy,
    "hr-talent-advisory": hr_talent_advisory,
    "recruiting": recruiting,
    "leadership-development": leadership_development,
    "executive-coaching": executive_coaching,
    "partner-retreats": partner_retreats,
    "cultural-alignment": cultural_alignment,
    "board-leadership": board_leadership,
    "strategic-planning": strategic_planning,
    "business-development-training": business_development_training,
    "growth-management": growth_management,
    "value-creation": value_creation,
    "mergers-pe-integration": mergers_pe_integration,
    "change-management": change_management,
    "ai-strategy": ai_strategy,
}

if __name__ == "__main__":
    for slug, draw in ART.items():
        title, body = draw()
        (OUT / f"service-{slug}.svg").write_text(svg(title, body), encoding="utf-8")
        print("wrote", f"service-{slug}.svg")
    for name, draw in EXTRA.items():
        title, body, *box = draw()
        (OUT / f"{name}.svg").write_text(svg(title, body, *box), encoding="utf-8")
        print("wrote", f"{name}.svg")
