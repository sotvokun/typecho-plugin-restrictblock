# AGENTS.md — RestrictBlock Plugin

## Overview

A Typecho plugin that adds custom Markdown block syntax for restricting content visibility. Three modes: password-protected (AES-256-CBC encrypted, server-side decryption via AJAX), blur (author-only), and hide (author-only).

## File Layout

```
usr/plugins/RestrictBlock/
├── Plugin.php       # Main plugin class
├── Verify.php       # AJAX endpoint for password decryption
└── skill/
    └── SKILL.md     # Theme CSS authoring guide
```

## Architecture

### Plugin.php

- **Namespace**: `TypechoPlugin\RestrictBlock`
- **Class**: `Plugin` implements `PluginInterface`

**Hooks registered on activation**:

| Hook | Type | Method | Purpose |
|---|---|---|---|
| `Widget\Base\Contents::contentEx` | filter | `parseRestrictBlocks` | Post-processes rendered HTML to replace `<!--restrict:...-->` blocks |
| `Widget\Archive::header` | call | `headerOutput` | No-op; reserved for future use |
| `Widget\Archive::footer` | call | `footerOutput` | Injects JS for password form handling |
| `admin/editor-js.php::markdownEditor` | call | `editorButtons` | Adds toolbar buttons to the admin Markdown editor |

**Core methods**:

- `parseRestrictBlocks($content, $widget)` — regex callback on rendered HTML. Finds `<!--restrict:TYPE[:ARG]-->...<!--/restrict-->` and dispatches to render methods.
- `renderPassword($inner, $password)` — encrypts inner HTML with `openssl_encrypt` (AES-256-CBC, key=sha256(password)), stores cipher in `data-restrict-cipher`.
- `renderBlur($inner, $widget)` / `renderHide($inner, $widget)` — checks `isPostAuthor()`; returns inner content for author, placeholder HTML for others.
- `isPostAuthor($widget)` — uses `\Widget\User::alloc()` (global singleton) to compare logged-in UID against `$widget->authorId`.

### Verify.php

- **Namespace**: `TypechoPlugin\RestrictBlock`
- **Class**: `Verify` extends `Widget\Base\Options`, implements `ActionInterface`
- Registered via `Helper::addAction('restrict-block', ...)`
- Handles `POST /index.php/action/restrict-block?do=verify`
- Parameters: `cipher` (base64 IV+ciphertext), `password`
- Returns JSON: `{"ok":true,"content":"..."}` or `{"ok":false,"error":"..."}`

### Block Syntax

```
<!--restrict:password:PASSWORD-->...content...<!--/restrict-->
<!--restrict:blur-->...content...<!--/restrict-->
<!--restrict:hide-->...content...<!--/restrict-->
```

HTML comments are used because HyperDown treats single-line `<!--...-->` as pass-through ahtml blocks, allowing inner Markdown to be processed normally. The `contentEx` filter receives post-Markdown HTML.

## Key Design Decisions

- **Password security**: Content is AES-256-CBC encrypted with a key derived via SHA-256 of the password. The ciphertext is stored in a `data-restrict-cipher` attribute. The AJAX endpoint decrypts server-side. The raw content never appears in the HTML source.
- **Author check**: Uses the global `\Widget\User::alloc()` singleton, not `$widget->user`, because `Widget\Archive::execute()` does not call `parent::execute()` and therefore never initializes `$this->user`.
- **No default CSS**: The `headerOutput` hook is a no-op. All styling is deferred to themes.

## Dependencies

- PHP `openssl` extension (for AES-256-CBC encryption)
- Browser support for `crypto.subtle` API (for password mode client-side — actually not used after v2 since decryption moved server-side)
- Browser support for `fetch` API

## Constraints

- Never modify files outside `usr/plugins/RestrictBlock/`.
- Follow Typecho plugin conventions: PSR-4-like namespace mapping, `PluginInterface`, `Helper::addAction`/`removeAction`.
- Keep the `contentEx` regex pattern compatible with HyperDown's HTML comment handling.
