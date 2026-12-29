<?php

namespace app\lib\deploy;

use app\lib\DeployInterface;
use app\lib\TOTP;
use Exception;

/**
 * 绿联NAS（UGOS Pro）证书部署
 *
 * UGOS 不允许直接导入同名证书（错误码 8306），续期时需要删除旧证书后重新导入。
 * 如果旧证书已经分配给 WebServer/FTPS/WebDAV 等服务，会先把服务临时切换到
 * 备用证书，导入新证书后再切回，避免删除证书后服务没有可用证书。
 */
class ugreen implements DeployInterface
{
    private $logger;
    private $url;
    private $base;
    private $username;
    private $password;
    private $otpSecret;
    private $proxy;
    private $clientId;
    private $referer;

    private $token;
    private $publicKey;
    private $sealedToken;
    private $cookie;
    private $useQueryToken = false;

    public function __construct($config)
    {
        $url = rtrim(trim($config['url'] ?? ''), '/');
        if (substr($url, -10) === '/ugreen/v1') {
            $url = substr($url, 0, -10);
        } elseif (substr($url, -7) === '/ugreen') {
            $url = substr($url, 0, -7);
        }
        $this->url = $url;
        $this->base = $url . '/ugreen/v1';
        $this->username = trim($config['username'] ?? '');
        $this->password = $config['password'] ?? '';
        $this->otpSecret = trim($config['otp_secret'] ?? '');
        $this->proxy = ($config['proxy'] ?? 0) == 1;
        $this->clientId = self::generateClientId();
        $this->referer = $url . '/ctlmgr/?_ctlmgr=' . bin2hex(random_bytes(4));
    }

    public function check()
    {
        if (empty($this->url) || empty($this->username) || empty($this->password)) {
            throw new Exception('请填写面板地址、登录账号和密码');
        }
        if (!preg_match('#^https?://#i', $this->url)) {
            throw new Exception('面板地址需以 http:// 或 https:// 开头');
        }
        $this->login();
        $this->getCertList();
    }

    public function deploy($fullchain, $privatekey, $config, &$info)
    {
        $cert = $this->parseCertificate($fullchain, $privatekey);
        $this->login();

        $certs = $this->getCertList();
        $existing = $this->findCert($certs, $cert['subject']);

        if ($existing && $this->certExpiry($existing) == $cert['expires']) {
            $this->log('证书 ' . $cert['subject'] . ' 已是最新，无需更新');
            $this->finishPending($info, $existing['subject'], $cert['expires']);
            return;
        }

        if ($existing && $this->isDefaultCert($existing)) {
            throw new Exception('证书 ' . $existing['subject'] . ' 是绿联系统默认证书，无法替换或删除');
        }

        if ($existing && isset($config['replace']) && $config['replace'] == '0') {
            throw new Exception('绿联NAS中已存在证书 ' . $existing['subject'] . '，当前任务已设置为不替换同名证书');
        }

        $settings = null;
        $services = [];
        if ($existing) {
            $settings = $this->getSettings();
            $services = $this->getServicesUsing($settings, $existing);
        }

        // 部分新固件支持 cover=1 直接覆盖同名证书，优先尝试，避免删除重建
        if ($existing && $this->tryCoverImport($cert, $privatekey, $existing)) {
            $this->log('证书 ' . $cert['subject'] . ' 覆盖导入成功');
            if (!empty($services)) {
                $this->switchServices($this->getSettings(), $services, $cert['subject']);
            }
            $this->finishPending($info, $cert['subject'], $cert['expires']);
            return;
        }

        if (!$existing) {
            $this->importCertificate($cert, $privatekey, 0);
            $this->verifyImported($cert);
            $this->log('证书 ' . $cert['subject'] . ' 部署成功');
            $this->finishPending($info, $cert['subject'], $cert['expires']);
            return;
        }

        $standby = null;
        // 覆盖失败后重新读取配置，确保使用最新的服务分配
        $settings = $this->getSettings();
        $services = $this->getServicesUsing($settings, $existing);
        if (!empty($services)) {
            $standby = $this->pickStandby($certs, $existing['subject'], trim($config['standby'] ?? ''));
        }
        $backup = $this->exportCertificate($existing['subject']);

        $switched = false;
        $deleted = false;
        $imported = false;
        if (!empty($services)) {
            $info['ugreen_pending'] = [
                'subject' => $cert['subject'],
                'expires' => $cert['expires'],
                'services' => $services,
            ];
            $this->log('证书正被服务 ' . implode('、', $services) . ' 使用，临时切换到备用证书 ' . $standby);
            $this->switchServices($settings, $services, $standby);
            $switched = true;
        }

        try {
            $this->deleteCertificate($existing['subject']);
            $deleted = true;
            $this->log('旧证书 ' . $existing['subject'] . ' 已删除');

            $this->importCertificate($cert, $privatekey, 0);
            $imported = true;

            $installed = $this->verifyImported($cert);
            if ($switched) {
                $this->switchServices($this->getSettings(), $services, $installed['subject']);
                $info['ugreen_pending'] = null;
            }
            $this->log('证书 ' . $cert['subject'] . ' 部署成功');
            $this->finishPending($info, $cert['subject'], $cert['expires']);
        } catch (Exception $e) {
            $restoredCert = false;
            $restoredServices = false;
            if ($deleted && !$imported && $backup) {
                try {
                    $this->importCertificate($backup, $backup['privatekey'], 0);
                    if ($switched) {
                        $this->switchServices($this->getSettings(), $services, $existing['subject']);
                    }
                    $restoredCert = true;
                } catch (Exception $restoreError) {
                    $this->log('恢复原证书失败：' . $restoreError->getMessage());
                }
            } elseif ($switched && !$deleted) {
                try {
                    $this->switchServices($this->getSettings(), $services, $existing['subject']);
                    $restoredServices = true;
                } catch (Exception $restoreError) {
                    $this->log('恢复服务证书分配失败：' . $restoreError->getMessage());
                }
            }
            if ($restoredCert) {
                $info['ugreen_pending'] = null;
                throw new Exception('证书部署失败，已恢复原证书：' . $e->getMessage(), 0, $e);
            }
            if ($restoredServices) {
                $info['ugreen_pending'] = null;
                throw new Exception('服务证书分配已恢复，但部署失败：' . $e->getMessage(), 0, $e);
            }
            throw $e;
        }
    }

    /**
     * 解析 fullchain，分离叶子证书和中间证书，并校验私钥。
     */
    private function parseCertificate($fullchain, $privatekey)
    {
        $fullchain = str_replace("\r\n", "\n", trim($fullchain));
        if (!preg_match_all('/-----BEGIN CERTIFICATE-----.*?-----END CERTIFICATE-----/s', $fullchain, $matches)) {
            throw new Exception('证书内容格式不正确');
        }
        $certs = array_map('trim', $matches[0]);
        $leafIndex = null;
        foreach ($certs as $i => $item) {
            if (@openssl_x509_check_private_key($item, $privatekey)) {
                $leafIndex = $i;
                break;
            }
        }
        if ($leafIndex === null) {
            throw new Exception('证书与私钥不匹配，或私钥格式不正确');
        }
        $leaf = $certs[$leafIndex];
        unset($certs[$leafIndex]);
        $chain = implode("\n", $certs);

        $parsed = openssl_x509_parse($leaf, true);
        if (!$parsed) {
            throw new Exception('证书解析失败');
        }
        $cn = $parsed['subject']['CN'] ?? null;
        if (is_array($cn)) {
            $cn = reset($cn);
        }
        if (empty($cn)) {
            throw new Exception('证书缺少 CN（通用名），绿联UGOS需要 CN 作为证书名称');
        }

        return [
            'leaf' => $leaf,
            'chain' => $chain,
            'subject' => (string)$cn,
            'expires' => intval($parsed['validTo_time_t'] ?? 0),
        ];
    }

    private function login()
    {
        if ($this->token) {
            return;
        }
        $headers = array_merge($this->commonHeaders(), [
            'UG-Client-Id' => $this->clientId,
            'Content-Type' => 'application/json',
        ]);
        $checkUrl = $this->base . '/verify/check';
        $response = http_request($checkUrl, ['username' => $this->username], null, null, $headers, $this->proxy, 'POST', 15);
        $result = $this->decodeResponse($response);
        if (($result['code'] ?? -1) != 200) {
            throw new Exception('获取登录公钥失败：' . $this->apiMessage($result));
        }
        $rsaToken = $this->getHeader($response['headers'], 'x-rsa-token');
        if (!$rsaToken) {
            $rsaToken = $result['data']['xRsaToken'] ?? null;
        }
        if (!$rsaToken) {
            throw new Exception('绿联NAS未返回登录公钥');
        }
        $publicKey = $this->loadPublicKey($rsaToken);
        $encrypted = $this->rsaEncryptLong($publicKey, $this->password);

        $loginUrl = $this->base . '/verify/login';
        $response = http_request($loginUrl, [
            'username' => $this->username,
            'password' => $encrypted,
            'keepalive' => true,
            'otp' => true,
            'is_simple' => false,
        ], null, null, $headers, $this->proxy, 'POST', 15);
        $result = $this->decodeResponse($response);
        if (($result['code'] ?? -1) != 200) {
            $message = $this->apiMessage($result);
            if (($result['code'] ?? -1) == 1003) {
                $message = '账号或密码错误';
            }
            throw new Exception('登录失败：' . $message, intval($result['code'] ?? 0));
        }
        $data = $result['data'] ?? [];
        $cookies = $this->parseCookies($response['headers']);

        if (!empty($data['enable_otp']) && empty($data['token'])) {
            if (empty($this->otpSecret)) {
                throw new Exception('该账号启用了二次验证，请在自动部署账户中填写「二次验证密钥」');
            }
            $response = http_request($this->base . '/verify/code/login', [
                'code' => $this->generateOtpCode(),
                'type' => 1,
                'token_id' => $data['token_id'] ?? '',
                'trust' => false,
                'trust_info' => [
                    'client_type' => 'web',
                    'system' => 'dnsmgr',
                    'dev_name' => 'dnsmgr',
                ],
            ], null, null, $headers, $this->proxy, 'POST', 15);
            $result = $this->decodeResponse($response);
            if (($result['code'] ?? -1) != 200) {
                throw new Exception('二次验证失败：' . $this->apiMessage($result), intval($result['code'] ?? 0));
            }
            $data = $result['data'] ?? [];
            $cookies = array_merge($cookies, $this->parseCookies($response['headers']));
        }

        if (empty($data['token'])) {
            throw new Exception('登录失败：未获取到会话令牌');
        }
        $this->token = $data['token'];
        $this->publicKey = $data['public_key'] ?? '';
        $this->useQueryToken = (!empty($data['auth_type']) && $data['auth_type'] === 'url') || empty($this->publicKey);
        $this->sealedToken = null;
        $this->cookie = $this->cookieString($cookies);
        $this->log('登录绿联NAS成功');
    }

    private function getCertList()
    {
        $result = $this->request('GET', 'security/ssl/list');
        $data = $result['data'] ?? null;
        if (is_array($data)) {
            if (isset($data['result']) && is_array($data['result'])) {
                return $data['result'];
            }
            if (array_is_list($data)) {
                return $data;
            }
        }
        throw new Exception('获取绿联NAS证书列表失败');
    }

    private function findCert(array $certs, $subject)
    {
        foreach ($certs as $cert) {
            if (!empty($cert['subject']) && strcasecmp($cert['subject'], $subject) === 0) {
                return $cert;
            }
        }
        return null;
    }

    private function certExpiry(array $cert)
    {
        $expired = intval($cert['expired'] ?? 0);
        if ($expired > 99999999999) {
            $expired = intval($expired / 1000);
        }
        return $expired;
    }

    private function isDefaultCert(array $cert)
    {
        return !empty($cert['isDefault']) || !empty($cert['default']);
    }

    private function getSettings()
    {
        $result = $this->request('GET', 'security/ssl/getsettings');
        $data = $result['data'] ?? null;
        if (!is_array($data)) {
            throw new Exception('获取绿联NAS证书服务配置失败');
        }
        return $data;
    }

    /**
     * 找出正在使用指定证书的服务，并检查是否存在无法自动切换的服务。
     */
    private function getServicesUsing(array $settings, array $existing)
    {
        $subject = $existing['subject'];
        $services = [];
        foreach ($settings as $name => $value) {
            if ($this->isProtectedService($name)) {
                if ($this->settingUses($value, $subject)) {
                    throw new Exception('证书正被 ' . $name . ' 服务使用，无法自动替换');
                }
                continue;
            }
            if ($this->settingUses($value, $subject)) {
                $services[] = $name;
            }
        }

        $beUsed = $existing['beUsed'] ?? [];
        if (is_string($beUsed)) {
            $beUsed = array_filter(array_map('trim', explode(',', $beUsed)));
        }
        foreach ((array)$beUsed as $name) {
            if ($this->isProtectedService($name)) {
                throw new Exception('证书正被 ' . $name . ' 服务使用，无法自动替换');
            }
            if ($this->findSettingKey($settings, $name) === null) {
                throw new Exception('证书正被服务 ' . $name . ' 使用，无法自动切换，请先手动处理');
            }
        }
        return array_values(array_unique($services));
    }

    /**
     * UGREENlink 由系统自动管理证书，不能参与自动切换。
     */
    private function isProtectedService($name)
    {
        return in_array(strtolower($name), ['ug.link', 'ugreenlink', 'uglink'], true);
    }

    private function findSettingKey(array $settings, $name)
    {
        foreach ($settings as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $key;
            }
        }
        return null;
    }

    private function settingUses($value, $subject)
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (is_string($item) && strcasecmp($item, $subject) === 0) {
                    return true;
                }
            }
            return false;
        }
        return is_string($value) && strcasecmp($value, $subject) === 0;
    }

    private function pickStandby(array $certs, $subject, $preferred)
    {
        $now = time();
        if ($preferred !== '') {
            foreach ($certs as $cert) {
                if (!empty($cert['subject']) && strcasecmp($cert['subject'], $preferred) === 0) {
                    if (strcasecmp($cert['subject'], $subject) === 0) {
                        throw new Exception('备用证书不能与被替换的证书相同');
                    }
                    $expiry = $this->certExpiry($cert);
                    if ($expiry > 0 && $expiry <= $now) {
                        throw new Exception('备用证书 ' . $cert['subject'] . ' 已过期');
                    }
                    return $cert['subject'];
                }
            }
            throw new Exception('备用证书 ' . $preferred . ' 不存在');
        }

        foreach ($certs as $cert) {
            if (empty($cert['subject']) || strcasecmp($cert['subject'], $subject) === 0) {
                continue;
            }
            if ($this->isDefaultCert($cert) && !$this->isCertExpired($cert)) {
                return $cert['subject'];
            }
        }
        foreach ($certs as $cert) {
            if (empty($cert['subject']) || strcasecmp($cert['subject'], $subject) === 0) {
                continue;
            }
            if (!$this->isCertExpired($cert)) {
                return $cert['subject'];
            }
        }
        throw new Exception('没有可用的备用证书，无法安全替换正在使用的证书');
    }

    private function isCertExpired(array $cert)
    {
        $expiry = $this->certExpiry($cert);
        return $expiry > 0 && $expiry <= time();
    }

    /**
     * 修改服务证书配置，并等待配置生效。
     */
    private function switchServices(array $settings, array $services, $to)
    {
        $body = [];
        foreach ($settings as $name => $value) {
            if ($this->isProtectedService($name)) {
                continue;
            }
            if (is_array($value)) {
                if (count($value) > 1) {
                    throw new Exception('服务 ' . $name . ' 的证书配置包含多个值，无法自动切换');
                }
                $value = reset($value);
            }
            if (!is_scalar($value) && $value !== null) {
                throw new Exception('服务 ' . $name . ' 的证书配置格式不正确');
            }
            $body[$name] = (string)$value;
        }

        $need = false;
        foreach ($services as $name) {
            if (!array_key_exists($name, $body)) {
                throw new Exception('服务 ' . $name . ' 不在绿联NAS证书服务配置中');
            }
            if (strcasecmp($body[$name], $to) !== 0) {
                $need = true;
            }
            $body[$name] = $to;
        }
        if (!$need) {
            return;
        }

        $error = null;
        try {
            $this->request('POST', 'security/ssl/settings', $body, ['Content-Type' => 'application/json'], 30);
        } catch (Exception $e) {
            // WebServer 证书变更可能导致连接短暂中断，稍后通过读取配置确认结果
            $error = $e;
        }
        for ($i = 0; $i < 10; $i++) {
            usleep(500000);
            try {
                $current = $this->getSettings();
                $ok = true;
                foreach ($services as $name) {
                    $value = $current[$name] ?? null;
                    if (is_array($value)) {
                        $value = reset($value);
                    }
                    if (strcasecmp((string)$value, $to) !== 0) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok) {
                    if ($error) {
                        $this->log('服务证书配置已生效（连接中断，已自动确认）');
                    }
                    return;
                }
            } catch (Exception $e) {
                // 等待服务恢复后继续确认
            }
        }
        if ($error) {
            throw $error;
        }
        throw new Exception('服务证书配置未生效，请检查绿联NAS');
    }

    private function tryCoverImport(array $cert, $privatekey, array $existing)
    {
        try {
            $this->importCertificate($cert, $privatekey, 1);
        } catch (Exception $e) {
            if ($e->getCode() == 8306) {
                $this->log('绿联NAS不支持直接覆盖同名证书，改用删除后重新导入');
                return false;
            }
            try {
                if ($this->findCertAfterImport($cert['subject'], $cert['expires'], 2)) {
                    return true;
                }
            } catch (Exception $ignore) {
            }
            throw $e;
        }

        if ($this->findCertAfterImport($cert['subject'], $cert['expires'], 3)) {
            return true;
        }
        $now = $this->findCert($this->getCertList(), $cert['subject']);
        if ($now && $this->certExpiry($now) == $this->certExpiry($existing)) {
            $this->log('覆盖导入未生效，改用删除后重新导入');
            return false;
        }
        throw new Exception('覆盖导入后证书状态异常，请手动检查绿联NAS证书列表');
    }

    private function findCertAfterImport($subject, $expires, $times)
    {
        for ($i = 0; $i < $times; $i++) {
            if ($i > 0) {
                usleep(500000);
            }
            $cert = $this->findCert($this->getCertList(), $subject);
            if ($cert && $this->certExpiry($cert) == $expires) {
                return $cert;
            }
        }
        return null;
    }

    private function importCertificate(array $cert, $privatekey, $cover = 0)
    {
        $multipart = [
            [
                'name' => 'file',
                'filename' => 'privkey.pem',
                'contents' => $privatekey,
                'headers' => ['Content-Type' => 'application/octet-stream'],
            ],
            [
                'name' => 'file',
                'filename' => 'cert.pem',
                'contents' => $cert['leaf'],
                'headers' => ['Content-Type' => 'application/x-x509-ca-cert'],
            ],
        ];
        if (!empty($cert['chain'])) {
            $multipart[] = [
                'name' => 'file',
                'filename' => 'chain.pem',
                'contents' => $cert['chain'],
                'headers' => ['Content-Type' => 'application/x-x509-ca-cert'],
            ];
        }
        $this->request('POST', 'security/ssl/import?cover=' . ($cover ? 1 : 0), $multipart, ['Content-Type' => 'multipart/form-data'], 60);
    }

    private function verifyImported(array $cert)
    {
        $installed = $this->findCertAfterImport($cert['subject'], $cert['expires'], 5);
        if ($installed) {
            return $installed;
        }
        throw new Exception('证书导入后未能在绿联NAS证书列表中确认，请稍后检查');
    }

    private function deleteCertificate($subject)
    {
        $this->request('DELETE', 'security/ssl/cert/delete?cert=' . rawurlencode($subject), null, [], 30);
    }

    /**
     * 导出原证书用于失败回滚，PHP 未安装 zip 扩展时跳过。
     */
    private function exportCertificate($subject)
    {
        if (!class_exists('ZipArchive')) {
            $this->log('当前PHP未安装zip扩展，跳过原证书备份');
            return null;
        }
        try {
            $response = $this->send('GET', 'security/ssl/export?cert=' . rawurlencode($subject), null, [], 60);
            if ($response['code'] != 200) {
                $this->log('导出原证书失败(httpCode=' . $response['code'] . ')，跳过备份');
                return null;
            }
            $body = $response['body'];
            $json = json_decode($body, true);
            if (is_array($json) && isset($json['code']) && $json['code'] != 200) {
                $this->log('导出原证书失败：' . $this->apiMessage($json) . '，跳过备份');
                return null;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'ugreen');
            if (!$tmp) {
                return null;
            }
            file_put_contents($tmp, $body);
            $zip = new \ZipArchive();
            if ($zip->open($tmp) !== true) {
                @unlink($tmp);
                $this->log('解析原证书备份失败，跳过备份');
                return null;
            }
            $cert = $zip->getFromName('cert.pem');
            $key = $zip->getFromName('privkey.pem');
            $chain = $zip->getFromName('chain.pem');
            $zip->close();
            @unlink($tmp);
            if (!$cert || !$key) {
                $this->log('原证书备份内容不完整，跳过备份');
                return null;
            }
            return [
                'leaf' => trim($cert),
                'chain' => $chain ? trim($chain) : '',
                'subject' => $subject,
                'privatekey' => $key,
            ];
        } catch (Exception $e) {
            $this->log('导出原证书失败：' . $e->getMessage() . '，跳过备份');
            return null;
        }
    }

    /**
     * 上次部署中断时，把换回新证书的服务分配补上。
     */
    private function finishPending(&$info, $subject, $expires)
    {
        $pending = $info['ugreen_pending'] ?? null;
        if (!is_array($pending)) {
            return;
        }
        $services = $pending['services'] ?? [];
        if (empty($services)
            || empty($pending['subject'])
            || strcasecmp($pending['subject'], $subject) !== 0
            || intval($pending['expires'] ?? 0) !== intval($expires)) {
            $info['ugreen_pending'] = null;
            return;
        }
        $this->log('恢复服务证书分配：' . implode('、', $services));
        $this->switchServices($this->getSettings(), $services, $subject);
        $info['ugreen_pending'] = null;
    }

    private function request($method, $path, $data = null, $headers = [], $timeout = 15)
    {
        $response = $this->send($method, $path, $data, $headers, $timeout);
        $result = $this->decodeResponse($response);
        if (($result['code'] ?? -1) != 200) {
            throw new Exception('绿联NAS接口错误：' . $this->apiMessage($result), intval($result['code'] ?? 0));
        }
        return $result;
    }

    private function send($method, $path, $data = null, $headers = [], $timeout = 15)
    {
        $path = ltrim($path, '/');
        if ($this->useQueryToken && $this->token) {
            $path .= (strpos($path, '?') === false ? '?' : '&') . 'token=' . rawurlencode($this->token);
        }
        $allHeaders = array_merge($this->authHeaders(), $headers);
        return http_request($this->base . '/' . $path, $data, null, $this->cookie, $allHeaders, $this->proxy, $method, $timeout);
    }

    private function decodeResponse(array $response)
    {
        $result = json_decode($response['body'], true);
        if (!is_array($result)) {
            throw new Exception('绿联NAS返回数据格式错误(httpCode=' . $response['code'] . ')');
        }
        return $result;
    }

    private function apiMessage(array $result)
    {
        $message = trim($result['msg'] ?? '');
        return $message !== '' ? $message : 'code=' . ($result['code'] ?? 'unknown');
    }

    private function getHeader(array $headers, $name)
    {
        foreach ($headers as $key => $values) {
            if (strcasecmp($key, $name) === 0) {
                return is_array($values) ? ($values[0] ?? null) : $values;
            }
        }
        return null;
    }

    private function parseCookies(array $headers)
    {
        $cookies = [];
        foreach ($headers as $key => $values) {
            if (strcasecmp($key, 'set-cookie') !== 0) {
                continue;
            }
            foreach ((array)$values as $line) {
                $pair = trim(explode(';', $line, 2)[0]);
                if ($pair === '' || strpos($pair, '=') === false) {
                    continue;
                }
                [$name, $value] = explode('=', $pair, 2);
                $cookies[trim($name)] = $value;
            }
        }
        return $cookies;
    }

    private function cookieString(array $cookies)
    {
        $parts = [];
        foreach ($cookies as $name => $value) {
            $parts[] = $name . '=' . $value;
        }
        return implode('; ', $parts);
    }

    private function commonHeaders()
    {
        return [
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'zh-CN,zh;q=0.9',
            'Cache-Control' => 'no-cache',
            'client-id' => $this->clientId,
            'client-version' => '80752',
            'client-version-str' => '1.22.0',
            'ug-agent' => 'PC/WEB',
            'x-specify-language' => 'zh-CN',
            'Referer' => $this->referer,
        ];
    }

    private function authHeaders()
    {
        $headers = $this->commonHeaders();
        if (!$this->useQueryToken) {
            $headers['x-ugreen-security-key'] = md5($this->token);
            $headers['x-ugreen-token'] = $this->sealedToken();
        }
        return $headers;
    }

    private function sealedToken()
    {
        if ($this->sealedToken === null) {
            $publicKey = $this->loadPublicKey($this->publicKey);
            $this->sealedToken = $this->rsaEncryptLong($publicKey, $this->token);
        }
        return $this->sealedToken;
    }

    /**
     * 解析 base64 编码的 PEM 公钥，兼容 PKCS#1 与 SPKI 两种头。
     */
    private function loadPublicKey($value)
    {
        $pem = trim($value);
        if (strpos($pem, '-----BEGIN') === false) {
            $decoded = base64_decode($pem, true);
            if ($decoded !== false) {
                $pem = trim($decoded);
            }
        }
        $key = openssl_pkey_get_public($pem);
        if (!$key && strpos($pem, 'BEGIN RSA PUBLIC KEY') !== false) {
            $alt = str_replace(
                ['BEGIN RSA PUBLIC KEY', 'END RSA PUBLIC KEY'],
                ['BEGIN PUBLIC KEY', 'END PUBLIC KEY'],
                $pem
            );
            $key = openssl_pkey_get_public($alt);
        }
        if (!$key) {
            throw new Exception('解析绿联NAS公钥失败');
        }
        return $key;
    }

    /**
     * RSA PKCS#1 v1.5 分段加密，输出 base64。
     * 绿联NAS使用分段加密来封装会话令牌。
     */
    private function rsaEncryptLong($publicKey, $plaintext)
    {
        $details = openssl_pkey_get_details($publicKey);
        if (empty($details['bits'])) {
            throw new Exception('获取绿联NAS公钥长度失败');
        }
        $blockSize = intval($details['bits'] / 8) - 11;
        if ($blockSize <= 0) {
            throw new Exception('绿联NAS公钥长度不正确');
        }
        $result = '';
        $length = strlen($plaintext);
        for ($offset = 0; $offset < $length; $offset += $blockSize) {
            $chunk = substr($plaintext, $offset, $blockSize);
            if (!openssl_public_encrypt($chunk, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING)) {
                throw new Exception('RSA加密失败');
            }
            $result .= $encrypted;
        }
        return base64_encode($result);
    }

    private function generateOtpCode()
    {
        $secret = preg_replace('/\s+/', '', $this->otpSecret);
        $secret = rtrim($secret, '=');
        try {
            return TOTP::create($secret)->code();
        } catch (Exception $e) {
            throw new Exception('二次验证密钥格式不正确：' . $e->getMessage());
        }
    }

    private static function generateClientId()
    {
        $hex = bin2hex(random_bytes(16));
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-WEB';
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
