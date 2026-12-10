#!/usr/bin/env python3
"""Guard specific native storefront contracts that previously regressed."""
import re
from pathlib import Path

resources = Path(__file__).resolve().parents[1] / "src/Resources"
styles = resources / "app/storefront/src/scss"
views = resources / "views/storefront"
gallery = (views / "block/cms-block-gallery-buybox.html.twig").read_text()
assert "bw-detail-media" in gallery and "bw-detail-purchase" in gallery
assert "data-cms-element-id" in gallery
assert "bw-product-detail-grid" not in gallery, "Do not replace native CMS sibling columns"
for path in [styles / "product-detail.scss", styles / "material/_shopping.scss"]:
    source = re.sub(r"/\*.*?\*/|//[^\n]*", "", path.read_text(), flags=re.S)
    for selector, body in re.findall(r"([^{}]+)\{([^{}]*)\}", source):
        if "gallery-slider" in selector:
            assert not re.search(r"min-height\s*:\s*0(?:px|rem)?\s*(?:!important)?\s*[;}]?", body), f"Gallery height regression: {path.name}"
            assert not re.search(r"max-height\s*:\s*420px", body), f"Gallery clipping regression: {path.name}"
for name in ["address/index", "confirm/index", "finish/index"]:
    source = (views / f"page/checkout/{name}.html.twig").read_text()
    for part in ["header", "footer"]:
        assert f"block base_esi_{part}" in source and f"frontend.{part}" in source, f"Missing checkout chrome: {name} {part}"
for name in ["recover", "reset"]:
    source = (views / f"page/account/profile/{name}-password.html.twig").read_text()
    assert f"block('page_account_profile_{name}_password_form')" in source
print("Commerce regression contracts passed (static only)")
