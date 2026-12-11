#!/usr/bin/env python3
"""Draws the four service-area illustrations in the site's figure style.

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


def svg(title, body):
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 520 400" role="img" aria-labelledby="t">\n'
        f'<title id="t">{title}</title>\n' + "\n".join(body) + "\n</svg>\n"
    )


def people():
    """The right person for the role: a line of figures, one picked out by a ring."""
    return svg(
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


def leadership():
    """Growing into leadership: figures on rising steps, the one at the top carrying a flag."""
    steps = []
    for i, (x, y, w) in enumerate([(40, 330, 150), (190, 270, 150), (340, 210, 150)]):
        steps.append(f'<rect x="{x}" y="{y}" width="{w}" height="{340 - y + 20}" rx="6" fill="{[SAGE, "#7FB29B", GREEN][i]}"/>')
    return svg(
        "Three figures standing on rising steps, the one at the top beside a gold flag",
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


def growth():
    """Growth that people can carry: rising bars with a figure on each and an upward line."""
    bars = [(60, 270, SAGE), (170, 228, "#C9DDD1"), (280, 180, GOLD), (390, 124, GREEN)]
    body = [f'<circle cx="150" cy="132" r="100" fill="{CREAM}"/>', f'<circle cx="150" cy="132" r="100" fill="{SAGE}" opacity=".55"/>']
    for x, y, c in bars:
        body.append(f'<rect x="{x}" y="{y}" width="86" height="{350 - y}" rx="6" fill="{c}"/>')
    body.append(ground(30, 500, 350))
    for (x, y, c), s, f in zip(bars, (0.55, 0.62, 0.7, 0.8), (GREEN, INK, INK, INK)):
        body.append(figure(x + 43, y, s, f))
    body.append(f'<path d="M70,150 C160,150 230,96 318,70" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 11"/>')
    body.append(f'<path d="M306,56 L334,66 L314,88" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>')
    return svg("Four rising bars with a figure standing on each, and a dotted line climbing above them", body)


def change():
    """Change with people at the centre: a path from an old shape to a new one, figures walking it."""
    return svg(
        "Three figures moving along a dotted path from a square to a circle marked with a spark",
        [
            f'<rect x="34" y="150" width="150" height="150" rx="14" fill="{SAGE}"/>',
            f'<rect x="34" y="150" width="150" height="150" rx="14" fill="none" stroke="{INK}" stroke-width="2.5" stroke-dasharray="1 11" stroke-linecap="round"/>',
            f'<circle cx="396" cy="170" r="110" fill="{GOLD}"/>',
            f'<circle cx="396" cy="170" r="78" fill="{GREEN}"/>',
            spark(396, 150, 44, GOLD),
            spark(440, 206, 16, WHITE),
            f'<path d="M110,225 C190,225 230,330 300,330 C340,330 352,300 372,268" fill="none" stroke="{INK}" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 11"/>',
            ground(60, 500, 352),
            figure(120, 352, 0.72, GREEN),
            figure(216, 352, 0.86, INK),
            figure(318, 352, 1.0, INK),
        ],
    )


if __name__ == "__main__":
    for name, draw in {"people": people, "leadership": leadership, "growth": growth, "change": change}.items():
        (OUT / f"area-{name}.svg").write_text(draw(), encoding="utf-8")
        print("wrote", f"area-{name}.svg")
