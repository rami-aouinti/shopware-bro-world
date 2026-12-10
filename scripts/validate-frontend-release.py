#!/usr/bin/env python3
"""Validate the exact artifact contract before any live file is changed."""
import hashlib
import pathlib
import re
import sys
import tarfile

release = pathlib.Path(sys.argv[1])
expected = sys.argv[2]
names = {"assets.tar.gz", "revision", "shopware-version"}
checks = {}
for line in (release / "SHA256SUMS").read_text().splitlines():
    digest, name = line.split(maxsplit=1)
    if name not in names or name in checks or not re.fullmatch(r"[a-f0-9]{64}", digest):
        raise SystemExit("Invalid checksum manifest")
    checks[name] = digest
if set(checks) != names:
    raise SystemExit("Incomplete checksum manifest")
for name, digest in checks.items():
    with (release / name).open("rb") as stream:
        if hashlib.file_digest(stream, "sha256").hexdigest() != digest:
            raise SystemExit(f"Checksum mismatch: {name}")
if (release / "revision").read_text().strip() != expected or not re.fullmatch(r"[a-f0-9]{40}", expected):
    raise SystemExit("Unexpected release revision")
if (release / "shopware-version").read_text().strip() != "6.7.2.2":
    raise SystemExit("Unexpected Shopware version")
plugins = "AdvancedPricing Analytics CampaignManager CustomerLoyalty ErpConnector ImportExport OrderAutomation PimConnector ProductRecommendation Theme Tracking".split()
allowed = {"public/bundles", "vendor/shopware/storefront/Resources/app/storefront/dist/storefront",
           "custom/plugins/BroWorldCampaignManager/src/Resources/app/storefront/dist/storefront"}
allowed.update(f"custom/plugins/BroWorld{x}/src/Resources/public" for x in plugins)
required = {"public/bundles", "vendor/shopware/storefront/Resources/app/storefront/dist/storefront",
            "custom/plugins/BroWorldCampaignManager/src/Resources/app/storefront/dist/storefront",
            "custom/plugins/BroWorldCampaignManager/src/Resources/public",
            "custom/plugins/BroWorldTheme/src/Resources/public"}
roots, seen = set(), set()
total = 0
with tarfile.open(release / "assets.tar.gz", "r:gz") as archive:
    for member in archive:
        name = member.name.rstrip("/")
        if any(x in ("", ".", "..") for x in name.split("/")) or name in seen:
            raise SystemExit(f"Unsafe or duplicate path: {name}")
        seen.add(name)
        matches = [r for r in allowed if name == r or name.startswith(r + "/")]
        if len(matches) != 1 or not (member.isdir() or member.isfile()):
            raise SystemExit(f"Unsupported archive entry: {name}")
        if name == matches[0]:
            if not member.isdir():
                raise SystemExit(f"Root is not a directory: {name}")
            roots.add(name)
        total += member.size
        if total > 1024**3 or len(seen) > 50000:
            raise SystemExit("Archive exceeds safety limits")
if not required <= roots:
    raise SystemExit("Missing required asset roots")
for name in required:
    if not any(p.startswith(name + "/") and p.endswith(".js") for p in seen):
        raise SystemExit(f"No JavaScript found in {name}")
print("\n".join(sorted(roots)))
