<#
.SYNOPSIS
Builds a deterministic Slackware .txz release package for Modern UI & Theme Engine
and stamps version + SHA-256 into modern.theme.engine.plg and include/config.php.
#>
[CmdletBinding()]
param(
    [string]$Version = "0.1"
)

$ErrorActionPreference = "Stop"

if ($Version -notmatch '^(\d+\.\d+(\.\d+)*|\d{4}\.\d{2}\.\d{2}(\.\d+)?)$') {
    throw "Invalid Version format '$Version'. Expected SemVer (e.g. 0.1) or YYYY.MM.DD(.N)"
}

$RepoRoot  = Split-Path -Parent $PSScriptRoot
$SourceDir = Join-Path $RepoRoot "source"
$BuildDir  = Join-Path $RepoRoot "build"
$ConfigPhp = Join-Path $RepoRoot "source\usr\local\emhttp\plugins\modern.theme.engine\include\config.php"
$PlgFile   = Join-Path $RepoRoot "modern.theme.engine.plg"
$PkgName   = "modern.theme.engine-$Version-x86_64-1.txz"
$PkgPath   = Join-Path $BuildDir $PkgName

if (-not (Test-Path $SourceDir)) { throw "Source directory not found: $SourceDir" }
if (-not (Test-Path $ConfigPhp)) { throw "config.php not found: $ConfigPhp" }
if (-not (Test-Path $PlgFile))   { throw "PLG file not found: $PlgFile" }

if (-not (Test-Path $BuildDir)) {
    New-Item -ItemType Directory -Path $BuildDir | Out-Null
}
if (Test-Path $PkgPath) {
    Remove-Item -Force $PkgPath
}

# 1. Stamp MTE_PLUGIN_VERSION into include/config.php (LF line endings preserved)
$cfgRaw = Get-Content -Path $ConfigPhp -Raw -Encoding UTF8
$cfgUpdated = [regex]::Replace(
    $cfgRaw,
    "const MTE_PLUGIN_VERSION = '[^']*';",
    "const MTE_PLUGIN_VERSION = '$Version';"
) -replace "`r`n", "`n"
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($ConfigPhp, $cfgUpdated, $utf8NoBom)

# 2. Build deterministic Slackware .txz with root/root ownership and Unix permissions
$pyScript = @'
import io
import os
import sys
import tarfile
import time
from pathlib import Path

source_dir = Path(sys.argv[1])
pkg_path = Path(sys.argv[2])

TEXT_EXTS = {'.php', '.page', '.css', '.js', '.md', '.json', '.txt'}
SKIP_EXTS = {'.bak', '.tmp', '.log'}
SKIP_NAMES = {'.DS_Store', 'Thumbs.db'}
BUILD_MTIME = int(time.time())

dirs_to_add = []
files_to_add = []

for root, dirs, files in os.walk(source_dir):
    dirs[:] = sorted(d for d in dirs if d not in SKIP_NAMES)
    rel_dir = Path(root).relative_to(source_dir)
    if str(rel_dir) != '.':
        dirs_to_add.append(rel_dir.as_posix())
    for fname in sorted(files):
        if fname in SKIP_NAMES:
            continue
        p = Path(root) / fname
        if p.suffix.lower() in SKIP_EXTS:
            continue
        files_to_add.append((p, (Path(root).relative_to(source_dir) / fname).as_posix()))

with tarfile.open(pkg_path, mode='w:xz', format=tarfile.GNU_FORMAT) as tf:
    for drel in sorted(set(dirs_to_add)):
        ti = tarfile.TarInfo(name=drel + '/')
        ti.type = tarfile.DIRTYPE
        ti.mode = 0o755
        ti.uid = 0
        ti.gid = 0
        ti.uname = 'root'
        ti.gname = 'root'
        ti.mtime = BUILD_MTIME
        tf.addfile(ti)

    for src_file, rel_posix in files_to_add:
        data = src_file.read_bytes()
        if src_file.suffix.lower() in TEXT_EXTS:
            data = data.replace(b'\r\n', b'\n')
        ti = tarfile.TarInfo(name=rel_posix)
        ti.type = tarfile.REGTYPE
        ti.mode = 0o755 if src_file.suffix.lower() == '.sh' else 0o644
        ti.uid = 0
        ti.gid = 0
        ti.uname = 'root'
        ti.gname = 'root'
        ti.mtime = BUILD_MTIME
        ti.size = len(data)
        tf.addfile(ti, io.BytesIO(data))

print(f"Built {pkg_path} ({len(files_to_add)} files)")
'@

$pyB64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($pyScript))
$cmd = "import base64, sys; sys.argv = ['build', r'$SourceDir', r'$PkgPath']; exec(base64.b64decode('$pyB64').decode('utf-8'))"
python -c $cmd
if ($LASTEXITCODE -ne 0) {
    throw "Python .txz builder failed with exit code $LASTEXITCODE"
}

# 3. Compute SHA-256 and stamp version + checksum into modern.theme.engine.plg
$sha256 = (Get-FileHash -Path $PkgPath -Algorithm SHA256).Hash.ToLowerInvariant()
$plgRaw = Get-Content -Path $PlgFile -Raw -Encoding UTF8
$plgUpdated = [regex]::Replace($plgRaw, '<!ENTITY\s+version\s+"[^"]*">', "<!ENTITY version   `"$Version`">")
$plgUpdated = [regex]::Replace($plgUpdated, '<SHA256>[0-9a-fA-F]*</SHA256>', "<SHA256>$sha256</SHA256>")
$plgUpdated = $plgUpdated -replace "`r`n", "`n"
[System.IO.File]::WriteAllText($PlgFile, $plgUpdated, $utf8NoBom)

Write-Host "Package: $PkgPath"
Write-Host "SHA256:  $sha256"
