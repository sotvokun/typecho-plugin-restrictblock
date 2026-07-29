---
name: restrict-block-css
description: Theme CSS authoring for the RestrictBlock Typecho plugin. Use when styling .restrict-password, .restrict-blur, .restrict-hide blocks, or when a theme needs to adapt the locked/unlocked states of password-protected content.
---

# RestrictBlock CSS Authoring

Write theme styles for the RestrictBlock Typecho plugin. The plugin provides zero default CSS; all visual presentation is deferred to the theme. Styles must work in both light and dark modes when the theme supports them.

## HTML Structure

### Password block (locked)
```html
<div class="restrict-block restrict-password" data-restrict-cipher="..." data-restrict-uid="rbpw_xxx">
  <div class="restrict-form-wrap">
    <input type="password" class="restrict-input" placeholder="输入密码以查看内容" autocomplete="off" />
    <button type="button" class="restrict-btn">确认</button>
    <span class="restrict-error" style="display:none">密码错误</span>
    <span class="restrict-loading" style="display:none">验证中…</span>
  </div>
  <div class="restrict-content" id="rbpw_xxx" style="display:none"></div>
</div>
```

### Password block (unlocked)
After successful password entry, the JS sets `content.innerHTML`, shows `.restrict-content`, hides `.restrict-form-wrap`, and adds `data-restrict-unlocked="true"` to the `.restrict-password` container.

### Blur/Hide placeholder (non-author visitors)
```html
<div class="restrict-block restrict-blur">   <!-- or restrict-hide -->
  <div class="restrict-placeholder">
    <svg class="restrict-icon" viewBox="0 0 24 24" width="16" height="16" ...>...</svg>
    此内容仅文章作者可见
  </div>
</div>
```

### Blur/Hide content (post author)
When the visitor is the post author, the inner content is returned directly without any wrapper — only the raw HTML that was between the delimiters.

## Key Selectors

| Selector | Context |
|---|---|
| `.restrict-password` | Password block container (both locked and unlocked) |
| `.restrict-password[data-restrict-unlocked="true"]` | Unlocked state |
| `.restrict-password .restrict-form-wrap` | Form row (input + button + messages) |
| `.restrict-password .restrict-input` | Password input field |
| `.restrict-password .restrict-btn` | Submit button |
| `.restrict-password .restrict-error` | Wrong password message |
| `.restrict-password .restrict-loading` | "Verifying…" indicator |
| `.restrict-password .restrict-content` | Revealed content container |
| `.restrict-blur` / `.restrict-hide` | Blur/hide block containers |
| `.restrict-placeholder` | Author-only placeholder |
| `.restrict-icon` | SVG icon inside placeholder |

## Design Guidance

- **Locked state**: Must look like an interactive form. Use visible borders, distinct background, clear input/button styling. The input should be wide enough for reasonable passwords (suggest `min-width: 180px`).
- **Unlocked state**: Should fade into the background — the content is now readable. Avoid padding, borders, or backgrounds that would disrupt reading flow. A subtle indicator (thin line, slight tint) is acceptable but not required.
- **Placeholder**: Use a muted, non-intrusive style. Dashed borders work well. Keep the icon small and low-opacity.
- **Dark mode**: Use the theme's CSS custom properties. Never hardcode colors unless they are semantic (e.g., error red).
- **Spacing**: Respect the theme's existing vertical rhythm. The `.restrict-block` wrapper has its own margin; don't double up.
- `.restrict-error` and `.restrict-loading` start with `display:none` inline. JS toggles them. Do not override their `display` in CSS — style the visible state only.
