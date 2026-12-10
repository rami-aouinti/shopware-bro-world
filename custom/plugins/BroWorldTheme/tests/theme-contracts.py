#!/usr/bin/env python3
"""Static theme contract checks, no third-party dependencies."""
import json
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
resources = root / "src/Resources"
theme = json.loads((resources / "theme.json").read_text())
fields = theme["config"]["fields"]
styles = theme["style"]
assert len(styles) == len(set(styles)), "Duplicate SCSS entry"
for style in styles:
    if style.startswith("@"):
        continue
    path = resources / style
    assert path.is_file(), f"Missing style: {style}"
    for name in set(re.findall(r"\$(bw-[\w-]+)", path.read_text())):
        assert name in fields and fields[name].get("scss"), f"Unconfigured SCSS variable: {name}"
for path in (resources / "views").rglob("*.twig"):
    for name in re.findall(r"theme_config\('((?:bw-)[\w-]+)'\)", path.read_text()):
        assert name in fields, f"Unknown theme setting {name}: {path}"
    assert r"\[.]" not in path.read_text(), f"Broken literal-dot regex: {path}"
for path in resources.rglob("*.json"):
    if "node_modules" not in path.parts:
        json.loads(path.read_text())
presets = json.loads((resources / "app/administration/src/module/bw-theme-studio/palettes.json").read_text())
scss = (resources / "app/storefront/src/scss/overrides.scss").read_text()
for preset in presets:
    match = re.search(r"\$bw-color-preset == " + str(preset["id"]) + r" \{([^}]+)\}", scss)
    assert match, f"Missing preset {preset['id']}"
    colors = dict(re.findall(r"\$([\w-]+): (#[0-9a-f]{6})", match.group(1)))
    assert colors == preset["colors"], f"Studio/SCSS palette mismatch: {preset['name']}"
assert [p["id"] for p in presets] == list(range(1,8))
print("Theme static contracts passed")
