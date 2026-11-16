# Markdown File Organization Rule

## Standard Rule
All project Markdown (.md) files must be stored in the `DOC` folder.

## Exceptions
- `README.md` in the workspace root stays in place
- Vendor/third-party documentation in `vendor/` directories
- Documentation in `node_modules/`
- Kiro configuration files in `.kiro/`

## Implementation
When creating or modifying Markdown files:
1. Always place new .md files directly in the `DOC` folder
2. If creating documentation, use the path `DOC/filename.md`
3. A file save hook automatically moves misplaced .md files to DOC

## Purpose
Centralizes all project documentation in one location for easy discovery and maintenance.
