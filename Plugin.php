<?php

namespace TypechoPlugin\RestrictBlock;

use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Utils\Helper;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * RestrictBlock — 内容限制查看插件
 *
 * 扩展 Markdown 语法，提供三种内容限制查看方式：
 * - password: 密码查看，内容加密存储，通过 AJAX 服务端解密后返回
 * - blur: 模糊内容，仅文章作者可见
 * - hide: 隐藏内容，仅文章作者可见
 *
 * @package RestrictBlock
 * @author svdu
 * @version 1.0.0
 * @link https://github.com/svdu
 */
class Plugin implements PluginInterface
{
    public static function activate()
    {
        \Typecho\Plugin::factory('Widget\Base\Contents')->contentEx = __CLASS__ . '::parseRestrictBlocks';
        \Typecho\Plugin::factory('Widget\Archive')->header = __CLASS__ . '::headerOutput';
        \Typecho\Plugin::factory('Widget\Archive')->footer = __CLASS__ . '::footerOutput';
        Helper::addAction('restrict-block', __NAMESPACE__ . '\Verify');
        \Typecho\Plugin::factory('admin/editor-js.php')->markdownEditor = __CLASS__ . '::editorButtons';
    }

    public static function deactivate()
    {
        Helper::removeAction('restrict-block');
    }

    public static function config(Form $form)
    {
    }

    public static function personalConfig(Form $form)
    {
    }

    /**
     * Parse restrict block syntax in rendered HTML.
     */
    public static function parseRestrictBlocks(string $content, $widget): string
    {
        $pattern = '/<!--restrict:(password|blur|hide)(?::([^>]*))?-->(.*?)<!--\/restrict-->/s';

        return preg_replace_callback($pattern, function ($matches) use ($widget) {
            $type = $matches[1];
            $arg = $matches[2] ?? '';
            $inner = $matches[3];

            switch ($type) {
                case 'password':
                    return self::renderPassword($inner, $arg);
                case 'blur':
                    return self::renderBlur($inner, $widget);
                case 'hide':
                    return self::renderHide($inner, $widget);
                default:
                    return $inner;
            }
        }, $content);
    }

    /**
     * Render password-protected block.
     * Content is AES-256-CBC encrypted with the password as key. Cipher text is
     * stored in data attribute. Real content is only decrypted server-side on AJAX verify.
     */
    private static function renderPassword(string $inner, string $password): string
    {
        if ($password === '') {
            return $inner;
        }

        $key = hash('sha256', $password, true);
        $iv = random_bytes(16);
        $plaintext = 'RESTRICTBLOCK:' . $inner;
        $encrypted = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        $cipher = base64_encode($iv . $encrypted);
        $uid = 'rbpw_' . substr(md5(uniqid('', true)), 0, 8);

        return '<div class="restrict-block restrict-password" data-restrict-cipher="'
            . htmlspecialchars($cipher, ENT_QUOTES) . '" data-restrict-uid="' . $uid . '">'
            . '<div class="restrict-form-wrap">'
            . '<input type="password" class="restrict-input" placeholder="输入密码以查看内容" autocomplete="off" />'
            . '<button type="button" class="restrict-btn">确认</button>'
            . '<span class="restrict-error" style="display:none">密码错误</span>'
            . '<span class="restrict-loading" style="display:none">验证中…</span>'
            . '</div>'
            . '<div class="restrict-content" id="' . $uid . '" style="display:none"></div>'
            . '</div>';
    }

    /**
     * Render blur block. Content is only visible to the post author.
     */
    private static function renderBlur(string $inner, $widget): string
    {
        if (self::isPostAuthor($widget)) {
            return $inner;
        }

        return '<div class="restrict-block restrict-blur">'
            . '<div class="restrict-placeholder">'
            . '<svg class="restrict-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">'
            . '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>'
            . '</svg> 此内容仅文章作者可见'
            . '</div></div>';
    }

    /**
     * Render hide block. Content is only visible to the post author.
     */
    private static function renderHide(string $inner, $widget): string
    {
        if (self::isPostAuthor($widget)) {
            return $inner;
        }

        return '<div class="restrict-block restrict-hide">'
            . '<div class="restrict-placeholder">'
            . '<svg class="restrict-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">'
            . '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>'
            . '<path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>'
            . '<path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>'
            . '<line x1="1" y1="1" x2="23" y2="23"/>'
            . '</svg> 此内容仅文章作者可见'
            . '</div></div>';
    }

    /**
     * Check if the current visitor is the post author.
     */
    private static function isPostAuthor($widget): bool
    {
        $user = \Widget\User::alloc();
        if (!$user->hasLogin()) {
            return false;
        }
        if (!isset($widget->authorId)) {
            return false;
        }
        return (string) $user->uid === (string) $widget->authorId;
    }

    /**
     * Add restrict block buttons to the Markdown editor toolbar.
     */
    public static function editorButtons($content)
    {
        echo '
(function() {
  var spacer = $(\'<li class="wmd-spacer"></li>\');

  var btnPwd = $(\'<li title="Password Protected"><span style="font-size:14px;line-height:20px">\ud83d\udd12</span></li>\');
  btnPwd.click(function() {
    var pwd = prompt("Enter password:");
    if (pwd === null) return;
    var sel = $("#text").getSelection();
    var text = sel.text || "";
    var syntax = "\\n<!--restrict:password:" + pwd + "-->\\n" + text + "\\n<!--/restrict-->\\n";
    $("#text").replaceSelection(syntax);
    $("#text").trigger("input");
  });

  var btnBlur = $(\'<li title="Blur Content (author only)"><span style="font-size:14px;line-height:20px">\ud83d\udc41</span></li>\');
  btnBlur.click(function() {
    var sel = $("#text").getSelection();
    var text = sel.text || "";
    var syntax = "\\n<!--restrict:blur-->\\n" + text + "\\n<!--/restrict-->\\n";
    $("#text").replaceSelection(syntax);
    $("#text").trigger("input");
  });

  var btnHide = $(\'<li title="Hide Content (author only)"><span style="font-size:14px;line-height:20px">\ud83d\udd76</span></li>\');
  btnHide.click(function() {
    var sel = $("#text").getSelection();
    var text = sel.text || "";
    var syntax = "\\n<!--restrict:hide-->\\n" + text + "\\n<!--/restrict-->\\n";
    $("#text").replaceSelection(syntax);
    $("#text").trigger("input");
  });

  function addButtons() {
    var r = $("#wmd-button-row");
    if (!r.length) { setTimeout(addButtons, 50); return; }
    r.append(spacer.clone()).append(btnPwd).append(btnBlur).append(btnHide);
  }
  addButtons();
})();
';
    }

    public static function headerOutput($header, $widget)
    {
        // No default styles — themes should provide their own CSS.
        // CSS classes: .restrict-block, .restrict-password, .restrict-blur, .restrict-hide,
        //   .restrict-form-wrap, .restrict-input, .restrict-btn, .restrict-error,
        //   .restrict-loading, .restrict-content, .restrict-placeholder, .restrict-icon
        // Data attributes: data-restrict-cipher, data-restrict-uid (password),
        //   data-restrict-unlocked="true" (password after unlock)
    }

    public static function footerOutput($widget)
    {
        $actionUrl = rtrim($widget->options->siteUrl, '/') . '/index.php/action/restrict-block';
        echo '<script>'
            . 'var RB_ACTION_URL=' . json_encode($actionUrl) . ';'
            . '(function(){'
            . 'document.querySelectorAll(".restrict-password").forEach(function(el){'
            . 'var input=el.querySelector(".restrict-input");'
            . 'var btn=el.querySelector(".restrict-btn");'
            . 'var errEl=el.querySelector(".restrict-error");'
            . 'var loadEl=el.querySelector(".restrict-loading");'
            . 'var content=el.querySelector(".restrict-content");'
            . 'var cipher=el.getAttribute("data-restrict-cipher");'
            . 'var checking=false;'
            . 'function check(){'
            . 'var v=input.value;if(!v||checking)return;checking=true;'
            . 'errEl.style.display="none";loadEl.style.display="";'
            . 'var fd=new FormData();fd.append("cipher",cipher);fd.append("password",v);'
            . 'fetch(RB_ACTION_URL+"?do=verify",{method:"POST",body:fd})'
            . '.then(function(r){return r.json();})'
            . '.then(function(d){'
            . 'checking=false;loadEl.style.display="none";'
            . 'if(d.ok){content.innerHTML=d.content.trim();content.style.display="";el.setAttribute("data-restrict-unlocked","true");'
            . 'el.querySelector(".restrict-form-wrap").style.display="none";}'
            . 'else{errEl.style.display="";}'
            . '})'
            . '.catch(function(){checking=false;loadEl.style.display="none";errEl.style.display="";});'
            . '}'
            . 'btn.addEventListener("click",check);'
            . 'input.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();check();}});'
            . '});'
            . '})();'
            . '</script>';
    }
}
