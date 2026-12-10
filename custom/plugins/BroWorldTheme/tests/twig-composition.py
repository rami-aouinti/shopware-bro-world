#!/usr/bin/env python3
"""Check custom Twig inheritance, local includes and duplicate blocks."""
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1] / "src/Resources/views"
errors = []
for path in sorted(root.rglob("*.twig")):
    source = re.sub(r"{#.*?#}", "", path.read_text(), flags=re.S)
    blocks = re.findall(r"{%\s*block\s+(\w+)\b", source)
    for name in set(blocks):
        if blocks.count(name) > 1:
            errors.append(f"{path.relative_to(root)}: duplicate block {name}")
    for include in re.findall(r"""['"]@BroWorldTheme/([^'"]+\.twig)['"]""", source):
        if not (root / include).is_file():
            errors.append(f"{path.relative_to(root)}: missing local template {include}")
    if re.search(r"{%\s*sw_extends\s+['\"]@BroWorldTheme/" + re.escape(str(path.relative_to(root))) + r"['\"]", source):
        errors.append(f"{path.relative_to(root)}: self inheritance")
if errors:
    raise SystemExit("\n".join(errors))
print("Twig static composition contracts passed")
