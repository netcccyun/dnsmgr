<?php

// php tests/taixvyun.php — 使用临时自签证书，所有接口均在内存中模拟。
require dirname(__DIR__) . '/vendor/autoload.php';

use app\lib\DeployHelper;
use app\lib\deploy\taixvyun;

function expect(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function expectFailure(callable $run, string $message): void
{
    try {
        $run();
    } catch (Exception $e) {
        expect(str_contains($e->getMessage(), $message), $e->getMessage());
        expect(!str_contains($e->getMessage(), 'sensitive'), '错误信息包含接口返回的敏感内容');
        return;
    }
    throw new RuntimeException("预期失败但成功了（{$message}）");
}

function certificate(int $days, ?array $issuer = null): array
{
    $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $csr = openssl_csr_new(['commonName' => '*.example.org'], $key);
    $cert = openssl_csr_sign($csr, $issuer[0] ?? null, $issuer[1] ?? $key, $days);
    openssl_x509_export($cert, $pem);
    openssl_pkey_export($key, $private);
    return [$pem, $private];
}

class FakeTaixvyun extends taixvyun
{
    public array $login = [];
    public array $certificates = [];
    public array $bindings = [10 => 1, 11 => null];
    public array $writes = [];
    public bool $auto = false;
    public bool $failSecond = false;
    public bool $delay = false;
    public bool $rejectLogin = false;
    public ?int $providerError = null;

    protected function send(string $method, string $path, ?array $data): array
    {
        if ($method === 'POST' && $path === 'account/auth/login') {
            $this->login = $data;
            return $this->rejectLogin ? [401, 'sensitive'] : [204, ''];
        }
        if ($method === 'POST' && $path === 'domain/list') {
            $rows = [
                ['id' => 100, 'ascii' => 'prefix.' . $data['domain'], 'hosting' => false],
                ['id' => 10, 'domain' => 'a.example.org', 'hosting' => false],
                ['id' => 11, 'ascii' => 'b.example.org', 'hosting' => true],
            ];
            return $this->page($rows, $data);
        }
        if ($method === 'GET' && $path === 'domain/11/acme') {
            return [200, json_encode(['enable' => $this->auto])];
        }
        if ($method === 'POST' && $path === 'ca/list') {
            expect(!$data['showAcme'] && !$data['showExpire'], '证书列表筛选条件错误');
            return $this->page($this->certificates, $data);
        }
        if ($method === 'POST' && $path === 'ca/add') {
            expect(openssl_x509_check_private_key($data['pem'], $data['key']), '上传的证书和私钥不匹配');
            $this->certificates[] = [
                'id' => 20 + count($this->certificates), 'name' => $data['name'], 'domain' => '*.example.org',
                'endTime' => openssl_x509_parse($data['pem'])['validTo_time_t'] * 1000,
            ];
            return [204, ''];
        }
        if (preg_match('~^domain/(10|11)/configuration$~', $path, $m)) {
            $id = (int)$m[1];
            if ($method === 'GET') return [200, json_encode(['https' => ['cert' => $this->bindings[$id]]])];
            expect($method === 'PATCH' && $data === ['https' => ['cert' => $data['https']['cert']]], '只应更新 https.cert');
            $this->writes[] = $id;
            if ($this->providerError) return [600, json_encode(['code' => $this->providerError, 'msg' => 'sensitive'])];
            if ($this->failSecond && $id === 11) return [600, '{"code":91,"msg":"sensitive"}'];
            if (!$this->delay) $this->bindings[$id] = $data['https']['cert'];
            return [204, ''];
        }
        throw new RuntimeException("未预期的请求 {$method} {$path}");
    }

    private function page(array $rows, array $data): array
    {
        // 限制每页只有一行，确保能找到后续页面的域名和证书。
        return [200, json_encode(['data' => array_slice($rows, $data['page']['start'], 1), 'total' => count($rows)])];
    }
}

$account = ['username' => 'test', 'password' => ' test '];
expect(DeployHelper::getModel2('taixvyun', $account) instanceof taixvyun, '模块加载失败');
$main = new FakeTaixvyun($account);
expect($main->check() && $main->login === ['username' => 'test', 'password' => md5(' test ')], '主账号登录参数错误');
$main->rejectLogin = true;
expectFailure(fn() => $main->check(), '登录失败');

$api = new FakeTaixvyun($account + ['parent' => '42']);
[$pem, $key] = certificate(90);
[$next, $nextKey] = certificate(91);
[$short, $shortKey] = certificate(14);
$task = ['domain' => 'A.example.org, b.example.org,a.example.org'];
$info = [];
expectFailure(fn() => $api->deploy($short, $shortKey, $task, $info), '14 天');
expectFailure(fn() => $api->deploy($pem, $nextKey, $task, $info), '私钥不匹配');
expectFailure(fn() => $api->deploy($pem, $key, ['domain' => 'x.a.example.org'], $info), '证书不包含');
expect(!$api->login, '本地校验失败时不应登录');
expectFailure(fn() => $api->deploy($pem, $key, ['domain' => 'c.example.org'], $info), '未找到');
$api->auto = true;
expectFailure(fn() => $api->deploy($pem, $key, $task, $info), '自动证书');
expect(!$api->certificates && !$api->writes, '站点预检未通过时不应写入');

$api->auto = false;
$api->failSecond = true;
expectFailure(fn() => $api->deploy($pem, $key, $task, $info), '错误码 91');
expect($api->login['parent'] === '42' && $api->bindings === [10 => 20, 11 => null], '子账号部署状态错误');
$api->failSecond = false;
$api->deploy($pem, $key, $task, $info);
expect(count($api->certificates) === 1 && $api->writes === [10, 11, 11], '重试不应重复上传或改动已绑定的站点');
expect($api->bindings === [10 => 20, 11 => 20] && $info === ['cert_id' => 20], '首次部署未完成');
$api->delay = true;
expectFailure(fn() => $api->deploy($next, $nextKey, $task, $info), '未能确认');
$api->delay = false;
$api->deploy($next, $nextKey, $task, $info);
expect(count($api->certificates) === 2 && $api->bindings === [10 => 21, 11 => 21], '续签未切换证书');
$writes = $api->writes;
$api->certificates[1]['endTime'] -= 1000;
expectFailure(fn() => $api->deploy($next, $nextKey, $task, $info), '同名证书');
$api->certificates[] = ['id' => 22] + $api->certificates[1];
expectFailure(fn() => $api->deploy($next, $nextKey, $task, $info), '多个匹配项');
expect($api->writes === $writes, '证书冲突时不应更新绑定');

// 站点证书不变，仅补齐缺失的签发证书。必须上传新版本，重试时则应复用完整链。
$api = new FakeTaixvyun($account);
$issuer = certificate(120);
[$leaf, $leafKey] = certificate(60, $issuer);
$api->providerError = 50000002;
expectFailure(fn() => $api->deploy($leaf, $leafKey, $task, $info), '错误码 50000002');
$api->providerError = null;
expectFailure(fn() => $api->deploy($leaf . $pem, $leafKey, $task, $info), '证书链不匹配');
expectFailure(fn() => $api->deploy($leaf . '-----BEGIN CERTIFICATE-----', $leafKey, $task, $info), '完整的 PEM');
$chain = $leaf . $issuer[0];
$api->deploy($chain, $leafKey, $task, $info);
expect($api->bindings === [10 => 21, 11 => 21], '补齐证书链后不应复用旧证书');
expect($api->certificates[1]['name'] === 'dnsmgr-' . substr(hash('sha256', $chain), 0, 24), '应按完整链命名');
$api->deploy(str_replace("\n", "\r\n", trim($chain)), $leafKey, $task, $info);
expect(count($api->certificates) === 2 && $api->writes === [10, 10, 11], 'PEM 换行格式不应触发重复部署');
echo "太虚云 CDN 部署测试通过\n";
