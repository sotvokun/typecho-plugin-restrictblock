<?php

namespace TypechoPlugin\RestrictBlock;

use Widget\ActionInterface;
use Widget\Base\Options;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

class Verify extends Options implements ActionInterface
{
    public function action()
    {
        if (!$this->request->isPost()) {
            $this->response->throwJson(['ok' => false, 'error' => 'Method not allowed']);
        }

        $cipherB64 = $this->request->get('cipher', '');
        $password = $this->request->get('password', '');

        if ($cipherB64 === '' || $password === '') {
            $this->response->throwJson(['ok' => false, 'error' => 'Missing parameters']);
        }

        $data = base64_decode($cipherB64, true);
        if ($data === false || strlen($data) < 32) {
            $this->response->throwJson(['ok' => false, 'error' => 'Invalid cipher']);
        }

        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);

        $key = hash('sha256', $password, true);

        $plaintext = openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

        if ($plaintext === false || substr($plaintext, 0, 14) !== 'RESTRICTBLOCK:') {
            $this->response->throwJson(['ok' => false, 'error' => '密码错误']);
        }

        $content = substr($plaintext, 14);
        $this->response->throwJson(['ok' => true, 'content' => $content]);
    }
}
