#!/usr/bin/env python3
"""Check balanced SCSS braces, ignoring comments and quoted strings."""
import re
from pathlib import Path
root = Path(__file__).resolve().parents[1] / "src/Resources/app/storefront/src/scss"
errors = []
for path in sorted(root.rglob("*.scss")):
    source = path.read_text()
    tokens = re.compile(r"""/\*.*?\*/|//[^\n]*|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|[{}]""", re.S)
    stack = []
    for match in tokens.finditer(source):
        token = match.group()
        if token == "{":
            stack.append(source.count("\n", 0, match.start()) + 1)
        elif token == "}":
            if stack:
                stack.pop()
            else:
                errors.append(f"{path.relative_to(root)}: unexpected closing brace")
    if stack:
        errors.append(f"{path.relative_to(root)}: unclosed blocks at lines {stack}")
if errors:
    raise SystemExit("\n".join(errors))
print("SCSS brace balance passed")
