<?php

namespace app\lib\deploy;

use app\lib\DeployInterface;
use Exception;

class ikuai implements DeployInterface
{
    private const CERT_PATH = '/api/v4.0/system/key-manager';

    private $logger;
    private $url;
    private $token;
    private $proxy;

    public function __construct($config)
    {
        $this->url = rtrim($config['url'], '/');
        $this->token = trim($config['token']);
        $this->proxy = $config['proxy'] == 1;
    }

    public function check()
    {
        if (empty($this->url) || empty($this->token)) throw new Exception('请填写面板地址和API令牌');
        $this->request(self::CERT_PATH);
    }

    public function deploy($fullchain, $privatekey, $config, &$info)
    {
        $cert_hash = openssl_x509_fingerprint($fullchain, 'sha256');
        if (!$cert_hash) throw new Exception('证书解析失败');

        $result = $this->request(self::CERT_PATH);
        $current = $result['results']['data'][0] ?? [];
        if (($current['enabled'] ?? '') == 'yes' && !empty($current['ca'])) {
            $current_hash = @openssl_x509_fingerprint($this->unescapePem($current['ca']), 'sha256');
            if ($current_hash && $current_hash == $cert_hash) {
                $this->log('爱快管理页面证书已是最新，无需更新');
                return;
            }
        }

        $params = [
            'enabled' => 'yes',
            'comment' => $current['comment'] ?? '',
            'ca' => $this->escapePem($fullchain),
            'key' => $this->escapePem($privatekey),
        ];
        $this->request(self::CERT_PATH, $params, 'PUT');
        $this->log('爱快管理页面证书更新成功！');
    }

    // 爱快接口不允许参数中出现空格和换行，换行需替换为@，空格需替换为#
    private function escapePem($pem)
    {
        $pem = trim(str_replace(["\r\n", "\r"], "\n", $pem)) . "\n";
        return str_replace(["\n", ' ', "\t"], ['@', '#', '#'], $pem);
    }

    private function unescapePem($pem)
    {
        return str_replace(['@', '#'], ["\n", ' '], $pem);
    }

    private function request($path, $params = null, $method = null)
    {
        $headers = ['Authorization' => 'Bearer ' . $this->token];
        $body = $params ? json_encode($params, JSON_UNESCAPED_SLASHES) : null;
        $response = http_request($this->url . $path, $body, null, null, $headers, $this->proxy, $method);
        $result = json_decode($response['body'], true);
        if ($response['code'] == 200 && isset($result['code']) && $result['code'] === 0) {
            return $result;
        } elseif ($response['code'] == 401) {
            throw new Exception('API令牌无效或已过期');
        } elseif ($response['code'] == 403) {
            throw new Exception('API令牌没有系统证书的操作权限');
        } elseif (isset($result['code']) && $result['code'] == 2005) {
            // 该错误的message会带上原始参数值，可能包含私钥，不能写入日志
            throw new Exception('请求参数包含爱快不支持的字符(code=2005)');
        } elseif (isset($result['message'])) {
            throw new Exception($result['message'] . (isset($result['code']) ? '(code=' . $result['code'] . ')' : ''));
        } else {
            throw new Exception('请求失败(httpCode=' . $response['code'] . ')');
        }
    }

    public function setLogger($func)
    {
        $this->logger = $func;
    }

    private function log($txt)
    {
        if ($this->logger) {
            call_user_func($this->logger, $txt);
        }
    }
}
