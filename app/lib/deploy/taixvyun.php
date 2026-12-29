<?php

namespace app\lib\deploy;

use app\lib\DeployInterface;
use Exception;

class taixvyun implements DeployInterface
{
    private const ORIGIN = 'https://www.taixvyun.com';
    private const API = self::ORIGIN . '/api/website/v1/';
    private const CERT_FILTER = ['showAcme' => false, 'showExpire' => false];

    private $logger;
    private ?\CurlHandle $curl = null;

    public function __construct(private array $account)
    {
    }

    public function check()
    {
        $this->login();
        $this->listPage('ca/list', self::CERT_FILTER, 0);
        return true;
    }

    public function deploy($fullchain, $privatekey, $config, &$info)
    {
        $domains = $this->domains($config['domain'] ?? '');
        if (!$domains) throw new Exception('请填写太虚云加速域名');

        $fullchain = $this->normalizeChain($fullchain);
        $cert = openssl_x509_parse($fullchain);
        if (!$cert || !@openssl_x509_check_private_key($fullchain, $privatekey)) {
            throw new Exception('证书无效或与私钥不匹配');
        }
        if ($cert['validFrom_time_t'] > time()) throw new Exception('证书尚未生效');
        if ($cert['validTo_time_t'] <= time() + 14 * 86400) {
            throw new Exception('太虚云要求证书剩余有效期超过 14 天');
        }
        $san = $cert['extensions']['subjectAltName'] ?? '';
        preg_match_all('/(?:^|,\s*)DNS:([^,]+)/i', $san, $matches);
        $names = $san === '' ? ($cert['subject']['CN'] ?? '') : implode(',', $matches[1]);
        $this->checkCoverage($domains, $this->domains($names));

        // 先核对所有站点，避免有误的域名或平台自动证书导致部分部署。
        $this->login();
        $targets = [];
        foreach ($domains as $domain) {
            $id = $this->domainId($domain);
            $targets[$domain] = [$id, $this->boundCertificate($id)];
        }

        $certId = $this->certificateId($fullchain, $privatekey, $cert['validTo_time_t'], $domains);
        $info['cert_id'] = $certId;
        foreach ($targets as $domain => [$id, $current]) {
            if ($current === $certId) {
                $this->log("{$domain} 已绑定太虚云证书 {$certId}，跳过");
                continue;
            }
            $this->request('PATCH', "domain/{$id}/configuration", ['https' => ['cert' => $certId]]);
            if ($this->boundCertificate($id) !== $certId) {
                throw new Exception("未能确认 {$domain} 绑定太虚云证书 {$certId}，请稍后重试");
            }
            $this->log("{$domain} 已绑定太虚云证书 {$certId}");
        }
    }

    private function normalizeChain(string $pem): string
    {
        $count = preg_match_all('/-----BEGIN CERTIFICATE-----[^-]+-----END CERTIFICATE-----/', $pem, $matches);
        if (!$count || $count !== substr_count($pem, '-----BEGIN CERTIFICATE-----')
            || $count !== substr_count($pem, '-----END CERTIFICATE-----')) {
            throw new Exception('请提供完整的 PEM 证书链');
        }
        $chain = '';
        $previous = null;
        foreach ($matches[0] as $block) {
            $current = @openssl_x509_read($block);
            if (!$current || !openssl_x509_export($current, $normalized)) {
                throw new Exception('证书链中包含无效的 PEM 证书');
            }
            if ($previous && openssl_x509_verify($previous, $current) !== 1) {
                throw new Exception('证书链不匹配，请按站点证书、中间证书的顺序提供完整链');
            }
            $chain .= $normalized;
            $previous = $current;
        }
        return $chain;
    }

    private function certificateId(string $fullchain, string $privatekey, int $expires, array $domains): int
    {
        // 同一站点证书补齐中间证书后必须重新上传，不能复用旧的残缺链。
        $name = 'dnsmgr-' . substr(hash('sha256', $fullchain), 0, 24);
        $certificate = $this->findUnique('ca/list', self::CERT_FILTER, $name);
        if (!$certificate) {
            $this->request('POST', 'ca/add', ['name' => $name, 'pem' => $fullchain, 'key' => $privatekey]);
            $certificate = $this->findUnique('ca/list', self::CERT_FILTER, $name);
            if (!$certificate) throw new Exception('上传后未查到太虚云证书，请稍后重试');
        }
        if (!empty($certificate['isAcme']) || !is_string($certificate['domain'] ?? null)
            || intdiv((int)($certificate['endTime'] ?? 0), 1000) !== $expires) {
            throw new Exception('太虚云同名证书信息与本次部署不符，已停止绑定');
        }
        $this->checkCoverage($domains, $this->domains($certificate['domain']));
        return (int)$certificate['id'];
    }

    private function domains(string $value): array
    {
        $domains = [];
        foreach (explode(',', $value) as $item) {
            $item = trim($item);
            if ($item === '') continue;
            if (str_ends_with($item, '.')) $item = substr($item, 0, -1);
            $wildcard = str_starts_with($item, '*.');
            $host = idn_to_ascii($wildcard ? substr($item, 2) : $item, IDNA_NONTRANSITIONAL_TO_ASCII);
            if (!$host || !str_contains($host, '.') || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                throw new Exception('加速域名格式无效，请填写完整域名');
            }
            $domains[] = ($wildcard ? '*.' : '') . strtolower($host);
        }
        return array_unique($domains);
    }

    private function checkCoverage(array $domains, array $names): void
    {
        foreach ($domains as $domain) {
            $wildcard = '*' . strstr($domain, '.');
            if (!in_array($domain, $names, true) && !in_array($wildcard, $names, true)) {
                throw new Exception("证书不包含加速域名 {$domain}");
            }
        }
    }

    private function domainId(string $domain): int
    {
        $site = $this->findUnique('domain/list', ['domain' => $domain, 'area' => ''], $domain);
        if (!$site) throw new Exception("太虚云未找到加速域名 {$domain}");
        $id = (int)$site['id'];
        if (!isset($site['hosting'])) {
            $site = $this->request('GET', "domain/{$id}");
            if (!isset($site['hosting']) || $this->siteName($site) !== $domain) {
                throw new Exception("无法确认太虚云加速域名 {$domain} 的托管状态");
            }
        }
        if (!empty($site['hosting'])) {
            $acme = $this->request('GET', "domain/{$id}/acme");
            if (!empty($acme['enable'])) {
                throw new Exception("{$domain} 已启用太虚云自动证书，无法手动绑定");
            }
        }
        return $id;
    }

    private function siteName(array $site): string
    {
        $name = $site['ascii'] ?? $site['domain'] ?? '';
        if (!is_string($name) || $name === '') throw new Exception('太虚云未返回有效的站点域名');
        return strtolower((string)idn_to_ascii($name, IDNA_NONTRANSITIONAL_TO_ASCII));
    }

    private function boundCertificate(int $id): int
    {
        $config = $this->request('GET', "domain/{$id}/configuration");
        if ($config === null) throw new Exception("无法读取太虚云站点 {$id} 的配置");
        return (int)($config['https']['cert'] ?? 0);
    }

    private function findUnique(string $path, array $filter, string $value): ?array
    {
        $match = null;
        $start = 0;
        do {
            $page = $this->listPage($path, $filter, $start);
            foreach ($page['data'] as $row) {
                if (!is_array($row)) throw new Exception("太虚云列表项格式异常（{$path}）");
                $name = $path === 'domain/list' ? $this->siteName($row) : ($row['name'] ?? '');
                if ($name !== $value) continue;
                if ($match !== null) throw new Exception("太虚云存在多个匹配项 {$value}，无法确定部署目标");
                if (!filter_var($row['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                    throw new Exception("太虚云未返回有效的 ID（{$value}）");
                }
                $match = $row;
            }
            $start += count($page['data']);
        } while ($start < $page['total']);
        return $match;
    }

    private function listPage(string $path, array $filter, int $start): array
    {
        $filter['page'] = ['start' => $start, 'num' => 6];
        $page = $this->request('POST', $path, $filter);
        $total = filter_var($page['total'] ?? null, FILTER_VALIDATE_INT);
        if (!is_array($page['data'] ?? null) || !array_is_list($page['data'])
            || $total === false || $total < 0 || (!$page['data'] && $start < $total)) {
            throw new Exception("太虚云列表响应异常（{$path}）");
        }
        return $page;
    }

    private function login(): void
    {
        $username = trim($this->account['username'] ?? '');
        $password = $this->account['password'] ?? '';
        if ($username === '' || $password === '') throw new Exception('请填写太虚云登录账号和密码');
        $params = ['username' => $username, 'password' => md5($password)];
        $parent = trim($this->account['parent'] ?? '');
        if ($parent !== '') $params['parent'] = $parent;
        $this->curl = null;
        $this->request('POST', 'account/auth/login', $params);
    }

    private function request(string $method, string $path, ?array $data = null): ?array
    {
        [$status, $body] = $this->send($method, $path, $data);
        $result = json_decode($body, true);
        // 太虚云以 HTTP 600 表示业务错误。不要将可能含密码或私钥的原始响应写入任务日志。
        if ($status === 401 || ($path === 'account/auth/login' && $status === 600)) {
            throw new Exception('太虚云登录失败，请检查账号、密码和主账号 ID');
        }
        if ($status === 403) throw new Exception("太虚云账号无权执行该操作（{$path}）");
        if ($method === 'PATCH' && $status === 600 && (string)($result['code'] ?? '') === '50000002') {
            throw new Exception("太虚云配置下发失败（{$path}，错误码 50000002），请检查证书链是否完整及 CDN 服务商的错误日志");
        }
        if ($status < 200 || $status >= 300 || $result === false || str_starts_with(ltrim($body), '<')
            || ($method === 'GET' && trim($body) !== '' && json_last_error() !== JSON_ERROR_NONE)) {
            $code = is_numeric($result['code'] ?? null) ? '，错误码 ' . (int)$result['code'] : '';
            throw new Exception("太虚云请求失败（{$path}，HTTP {$status}{$code}）");
        }
        return is_array($result) ? $result : null;
    }

    protected function send(string $method, string $path, ?array $data): array
    {
        // 同一次部署使用独立的内存 Cookie，不跟随重定向，不将登录状态持久化。
        $ch = $this->curl ??= curl_init();
        curl_reset($ch);
        curl_setopt_array($ch, [
            CURLOPT_URL => self::API . $path,
            CURLOPT_USERAGENT => 'dnsmgr/taixvyun',
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json, text/plain, */*',
                'Content-Type: application/json',
                'Origin: ' . self::ORIGIN,
                'Referer: ' . self::ORIGIN . '/control/',
            ],
        ]);
        if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_THROW_ON_ERROR));
        if (!empty($this->account['proxy'])) {
            if (!config_get('proxy_server') || !config_get('proxy_port')) throw new Exception('代理服务器或端口未配置');
            curl_set_proxy($ch);
        }
        $body = curl_exec($ch);
        if ($body === false) throw new Exception("太虚云连接失败（{$path}，cURL " . curl_errno($ch) . '）');
        return [curl_getinfo($ch, CURLINFO_HTTP_CODE), $body];
    }

    public function setLogger($func)
    {
        $this->logger = $func;
    }

    private function log(string $text): void
    {
        if ($this->logger) call_user_func($this->logger, $text);
    }
}
