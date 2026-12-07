"""Build a private-app archive with compiled assets and locked runtime dependencies."""

import argparse
import hashlib
import json
import shutil
import subprocess
import tempfile
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1]
RUNTIME_DIRECTORIES = ("app", "config", "database/migrations", "database/seeders", "resources/views", "routes", "public/build", "public/images/categories", "public/images/branding", "public/images/social", "public/images/essentials", "public/images/catalog")
RUNTIME_FILES = (
    ".env.example", "artisan", "composer.json", "composer.lock", "bootstrap/app.php",
    "bootstrap/providers.php", "bootstrap/cache/.gitignore", "public/.htaccess", "public/index.php",
    "public/favicon.png", "public/images/technology-hero.webp",
    "public/licenses/Inter-OFL.txt", "public/licenses/Lucide-LICENSE.txt",
    "storage/app/private/.gitignore", "storage/app/public/.gitignore",
    "storage/framework/cache/data/.gitignore", "storage/framework/sessions/.gitignore",
    "storage/framework/views/.gitignore", "storage/logs/.gitignore",
)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", default="php")
    parser.add_argument("--composer-phar", type=Path)
    parser.add_argument("--enable-zip", action="store_true", help="Load the optional PHP zip extension")
    args = parser.parse_args()
    composer = ["composer"]
    if args.composer_phar:
        composer = [args.php]
        if args.enable_zip:
            composer.extend(["-d", "extension=zip"])
        composer.append(str(args.composer_phar.resolve(strict=True)))

    manifest_path = ROOT / "public/build/manifest.json"
    if not manifest_path.is_file():
        parser.error("Build frontend assets with npm run build first.")
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    for entry in ("resources/css/app.css", "resources/js/app.js"):
        if not (manifest_path.parent / manifest[entry]["file"]).is_file():
            parser.error(f"Missing built asset for {entry}. Rebuild frontend assets.")

    output = ROOT / "dist"
    output.mkdir(exist_ok=True)
    archive = output / "imtechrepair-namecheap.zip"
    with tempfile.TemporaryDirectory(prefix="imtechrepair-build-", dir=output) as work:
        stage = Path(work) / "app"
        stage.mkdir()
        for directory in RUNTIME_DIRECTORIES:
            shutil.copytree(ROOT / directory, stage / directory)
        for name in (*RUNTIME_FILES, *(doc.name for doc in ROOT.glob("*.md"))):
            target = stage / name
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(ROOT / name, target)
        subprocess.run(
            [*composer, "install", "--no-dev", "--no-interaction", "--optimize-autoloader", "--prefer-dist", "--no-scripts"],
            cwd=stage, check=True,
        )
        subprocess.run([*composer, "check-platform-reqs", "--no-dev"], cwd=stage, check=True)
        compiled_archive = Path(work) / archive.name
        with ZipFile(compiled_archive, "w", ZIP_DEFLATED, compresslevel=6) as release:
            for path in sorted(stage.rglob("*")):
                if path.is_file():
                    release.write(path, path.relative_to(stage).as_posix())
        compiled_archive.replace(archive)
    with archive.open("rb") as contents:
        checksum = hashlib.file_digest(contents, "sha256").hexdigest()
    archive.with_suffix(".zip.sha256").write_text(f"{checksum}  {archive.name}\n", encoding="ascii")
    print(f"{archive.name}     {checksum}")


if __name__ == "__main__":
    main()
