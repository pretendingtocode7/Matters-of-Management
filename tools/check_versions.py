#!/usr/bin/env python3
"""Check that the plugin and theme version numbers agree (and match a tag, if given)."""
import pathlib
import re
import sys

root = pathlib.Path(__file__).resolve().parent.parent
plugin = (root / "plugins/mom-core/mom-core.php").read_text()
assessment = (root / "plugins/mom-ai-assessment/mom-ai-assessment.php").read_text()
theme = (root / "themes/matters-of-management/style.css").read_text()

found = {
    "plugin header": re.search(r"^\s*\*\s*Version:\s*(\S+)", plugin, re.M).group(1),
    "plugin constant": re.search(r"MOM_CORE_VERSION', '([^']+)'", plugin).group(1),
    "assessment header": re.search(r"^\s*\*\s*Version:\s*(\S+)", assessment, re.M).group(1),
    "assessment constant": re.search(r"MOM_AIA_VERSION', '([^']+)'", assessment).group(1),
    "theme header": re.search(r"^Version:\s*(\S+)", theme, re.M).group(1),
}
if len(sys.argv) > 1:
    found["tag"] = sys.argv[1]

print(found)
if len(set(found.values())) != 1:
    sys.exit("Version numbers do not match. Update all of them to the same value.")
