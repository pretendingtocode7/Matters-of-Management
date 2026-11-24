#!/usr/bin/env python3
"""Build a single-file copy of the AI Readiness Assessment.

The website loads assessment.css and the two .js files from the plugin. This
script inlines the same three files into one HTML page, for sharing the tool
on its own (for example as a Claude artifact).

    python3 tools/build_assessment.py [output.html]
"""
import pathlib
import sys

root = pathlib.Path(__file__).resolve().parent.parent
src = root / "plugins" / "mom-ai-assessment" / "assets"
out = pathlib.Path(sys.argv[1]) if len(sys.argv) > 1 else root / "dist" / "ai-readiness-assessment.html"

css = (src / "assessment.css").read_text(encoding="utf-8")
data = (src / "assessment-data.js").read_text(encoding="utf-8")
app = (src / "assessment.js").read_text(encoding="utf-8")

html = f"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Readiness Assessment | Matters of Management</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700&display=swap" rel="stylesheet">
<style>
html, body {{ margin: 0; background: #ffffff; }}
body {{ padding: clamp(1.25rem, 4vw, 3rem) clamp(1rem, 4vw, 2rem) 4rem; }}
{css}
</style>
</head>
<body>
<main class="mra" id="mra-app"></main>
<script>
{data}
</script>
<script>
{app}
</script>
</body>
</html>
"""
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(html, encoding="utf-8")
print("wrote", out, len(html), "bytes")
