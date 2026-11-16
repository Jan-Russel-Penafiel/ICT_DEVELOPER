# Auto-organize Markdown files into DOC folder
# This hook runs after any file is saved

param($file)

# Only process .md files
if ($file -notmatch '\.md$') {
    exit 0
}

# Convert to relative path from workspace root
$relativePath = $file -replace '^.*\\ict\\', ''

# Skip if already in DOC folder
if ($relativePath -match '^DOC\\') {
    exit 0
}

# Skip if in vendor, node_modules, or .kiro directories
if ($relativePath -match '^(vendor|node_modules|\.kiro)\\') {
    exit 0
}

# Skip root README.md
if ($relativePath -eq 'README.md') {
    exit 0
}

# Ensure DOC folder exists
$docPath = Join-Path $PSScriptRoot "..\..\DOC"
if (-not (Test-Path $docPath)) {
    New-Item -Path $docPath -ItemType Directory -Force | Out-Null
}

# Move the file to DOC folder
$fileName = Split-Path $file -Leaf
$destination = Join-Path $docPath $fileName

try {
    Move-Item -Path $file -Destination $destination -Force
    Write-Output "HOOK_INSTRUCTION: Moved $fileName to DOC folder to maintain documentation organization."
} catch {
    Write-Output "HOOK_INSTRUCTION: Could not move $fileName to DOC folder: $_"
}
