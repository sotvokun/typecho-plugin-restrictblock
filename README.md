# RestrictBlock

Typecho 插件 — 扩展 Markdown 语法，为文章内容提供三种限制查看方式。

A Typecho plugin that extends Markdown syntax with three content restriction modes.

## 语法 / Syntax

```
<!--restrict:password:your-password-->
需密码查看的内容。Content that requires a password.
<!--/restrict-->

<!--restrict:blur-->
仅文章作者可见。Visible only to the post author.
<!--/restrict-->

<!--restrict:hide-->
仅文章作者可见。Visible only to the post author.
<!--/restrict-->
```

## 三种模式 / Three Modes

| 模式 Mode | 行为 Behavior |
|---|---|
| `password` | 内容经 AES-256-CBC 加密存储于 HTML 中，正确输入密码后通过 AJAX 服务端解密展示。Content is AES-256-CBC encrypted in the HTML; decrypted server-side on correct password entry. |
| `blur` | 仅文章作者可见，其他访问者看到占位提示。Author-only; others see a placeholder. |
| `hide` | 仅文章作者可见，其他访问者看到占位提示。Author-only; others see a placeholder. |

## 主题适配 / Theme Customization

插件不提供默认样式。主题作者可通过以下 CSS 类和数据属性编写适配样式：

The plugin provides no default styles. Theme authors target these CSS classes and data attributes:

### CSS 类 / Classes

| 类 Class | 说明 Description |
|---|---|
| `.restrict-block` | 所有限制块的公共容器 Common wrapper for all restrict blocks |
| `.restrict-password` | 密码块容器 Password block container |
| `.restrict-form-wrap` | 密码表单容器 Password form wrapper |
| `.restrict-input` | 密码输入框 Password input field |
| `.restrict-btn` | 确认按钮 Submit button |
| `.restrict-error` | 密码错误提示 Error message |
| `.restrict-loading` | 验证中提示 Loading indicator |
| `.restrict-content` | 解密后的内容容器 Decrypted content container |
| `.restrict-placeholder` | blur/hide 的占位提示 Placeholder for blur/hide |
| `.restrict-icon` | 占位提示中的图标 SVG icon in placeholder |

### 数据属性 / Data Attributes

| 属性 Attribute | 说明 Description |
|---|---|
| `data-restrict-cipher` | 密码块的加密内容（仅密码模式）Encrypted payload (password mode only) |
| `data-restrict-uid` | 密码块的唯一标识 Unique block identifier |
| `data-restrict-unlocked="true"` | 密码验证通过后添加 Added after successful password verification |

## 许可 / License

[The Unlicense](https://unlicense.org)
