#!/usr/bin/env python3
"""Measure packaged assets without extracting or executing archive content."""
import argparse
import collections
import json
import pathlib
import tarfile

parser = argparse.ArgumentParser()
parser.add_argument("archive", type=pathlib.Path)
parser.add_argument("--output", type=pathlib.Path, required=True)
parser.add_argument("--revision", required=True)
args = parser.parse_args()
groups = collections.defaultdict(lambda: {"files": 0, "bytes": 0})
largest = []
with tarfile.open(args.archive, "r:gz") as archive:
    for member in archive:
        if not member.isfile():
            continue
        path = pathlib.PurePosixPath(member.name)
        ext = path.suffix.lower()
        if ext not in {".js", ".css", ".woff", ".woff2", ".svg", ".png", ".jpg", ".jpeg", ".webp", ".avif"}:
            continue
        group = "plugin" if member.name.startswith("custom/plugins/") else "core" if member.name.startswith("vendor/") else "public-bundles"
        key = group + ":" + ext
        groups[key]["files"] += 1
        groups[key]["bytes"] += member.size
        largest.append({"path": member.name, "bytes": member.size})
report = {
    "revision": args.revision,
    "scope": "packaged build assets; may include duplicate copies; not browser transfer size or compiled theme CSS",
    "archive_bytes": args.archive.stat().st_size,
    "groups": dict(sorted(groups.items())),
    "largest_files": sorted(largest, key=lambda x: (-x["bytes"], x["path"]))[:20],
}
args.output.parent.mkdir(parents=True, exist_ok=True)
args.output.write_text(json.dumps(report, indent=2) + "\n")
print(json.dumps(report, indent=2))
