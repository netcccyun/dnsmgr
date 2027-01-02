<?php

namespace app\service;

use app\lib\WebAuthn;
use Exception;
use think\facade\Db;

/**
 * Passkeys 绑定与登录
 */
class PasskeyService
{
    const TIMEOUT = 300; //挑战值有效期（秒）
    const MAX_COUNT = 20; //每个用户最多绑定数量

    private string $rpId;

    /**
     * @param string $host 当前访问的域名（不含端口），作为 WebAuthn 的 RP ID
     */
    public function __construct(string $host)
    {
        $this->rpId = strtolower($host);
    }

    /**
     * 是否已在登录设置开启（程序更新后数据表尚未创建时视为未开启）
     */
    public static function isEnabled(): bool
    {
        return config_get('passkey_login', '0') == '1' && checkTableExists('passkey');
    }

    public static function getList(int $uid): array
    {
        return Db::name('passkey')->where('uid', $uid)->field('id,name,rpid,addtime,lasttime')->order('id', 'asc')->select()->toArray();
    }

    /**
     * 生成绑定参数
     */
    public function registerOptions(array $user): array
    {
        $this->checkHost();
        $rows = Db::name('passkey')->where('uid', $user['id'])->field('rpid,credential_id')->select()->toArray();
        if (count($rows) >= self::MAX_COUNT) {
            throw new Exception('最多只能绑定' . self::MAX_COUNT . '个Passkey');
        }
        $exclude = [];
        foreach ($rows as $row) {
            if ($row['rpid'] === $this->rpId) {
                $exclude[] = ['type' => 'public-key', 'id' => $row['credential_id']];
            }
        }

        return [
            'challenge' => $this->createChallenge('register', $user['id']),
            'rp' => ['id' => $this->rpId, 'name' => '聚合DNS管理系统'],
            'user' => [
                'id' => WebAuthn::base64urlEncode((string)$user['id']),
                'name' => $user['username'],
                'displayName' => $user['username'],
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => WebAuthn::ALG_ES256],
                ['type' => 'public-key', 'alg' => WebAuthn::ALG_RS256],
            ],
            'authenticatorSelection' => [
                'residentKey' => 'required',
                'requireResidentKey' => true,
                'userVerification' => 'required',
            ],
            'excludeCredentials' => $exclude,
            'attestation' => 'none',
            'timeout' => self::TIMEOUT * 1000,
        ];
    }

    /**
     * 校验并保存新绑定的 Passkey
     */
    public function register(array $user, string $name, string $clientDataJSON, string $attestationObject): void
    {
        $challenge = $this->pullChallenge('register', $user['id']);
        $result = (new WebAuthn($this->rpId))->verifyRegistration($challenge, $clientDataJSON, $attestationObject);

        $hash = hash('sha256', $result['credential_id']);
        if (Db::name('passkey')->where('credential_hash', $hash)->find()) {
            throw new Exception('该Passkey已被绑定');
        }
        Db::name('passkey')->insert([
            'uid' => $user['id'],
            'name' => $name,
            'rpid' => $this->rpId,
            'credential_hash' => $hash,
            'credential_id' => $result['credential_id'],
            'public_key' => $result['public_key'],
            'sign_count' => $result['sign_count'],
            'addtime' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 生成登录参数，不指定凭证，由浏览器列出当前域名可用的 Passkey
     */
    public function loginOptions(): array
    {
        $this->checkHost();
        return [
            'challenge' => $this->createChallenge('login'),
            'rpId' => $this->rpId,
            'userVerification' => 'required',
            'timeout' => self::TIMEOUT * 1000,
        ];
    }

    /**
     * 校验登录签名，返回对应的用户
     */
    public function login(string $id, string $clientDataJSON, string $authenticatorData, string $signature, string $userHandle): array
    {
        $challenge = $this->pullChallenge('login');
        $passkey = Db::name('passkey')->where('credential_hash', hash('sha256', $id))->find();
        if (!$passkey) {
            throw new Exception('该Passkey未绑定或已被删除');
        }
        if ($userHandle !== '' && WebAuthn::base64urlDecode($userHandle) !== (string)$passkey['uid']) {
            throw new Exception('Passkey与用户不匹配');
        }
        $signCount = (new WebAuthn($this->rpId))->verifyAssertion($challenge, $clientDataJSON, $authenticatorData, $signature, $passkey['public_key'], (int)$passkey['sign_count']);

        $user = Db::name('user')->where('id', $passkey['uid'])->find();
        if (!$user) {
            throw new Exception('用户不存在');
        }
        if ($user['status'] == 0) {
            throw new Exception('此用户已被封禁');
        }
        Db::name('passkey')->where('id', $passkey['id'])->update(['sign_count' => $signCount, 'lasttime' => date('Y-m-d H:i:s')]);
        return $user;
    }

    /**
     * 根据 User-Agent 生成 Passkey 名称，如：Chrome (Windows)
     */
    public static function browserName(string $ua): string
    {
        // 多数浏览器的UA同时包含Chrome、Safari字样，需先匹配特征更具体的
        $browsers = [
            'Edge' => '/\bEdg(e|A|iOS)?\//',
            'Opera' => '/\b(OPR|OPT|Opera)\//',
            'Samsung Internet' => '/\bSamsungBrowser\//',
            'QQ浏览器' => '/\bM?QQBrowser\//',
            '小米浏览器' => '/\bMiuiBrowser\//',
            '华为浏览器' => '/\bHuaweiBrowser\//',
            'Firefox' => '/\b(Firefox|FxiOS)\//',
            'Chrome' => '/\b(Chrome|CriOS)\//',
            'Safari' => '/\bSafari\//',
        ];
        $systems = [
            'Windows' => '/Windows/',
            'Android' => '/Android/',
            'iPhone' => '/iPhone/',
            'iPad' => '/iPad/',
            'macOS' => '/Macintosh/',
            'ChromeOS' => '/\bCrOS\b/',
            'Linux' => '/Linux/',
        ];
        $match = function (array $rules) use ($ua) {
            foreach ($rules as $name => $pattern) {
                if (preg_match($pattern, $ua)) return $name;
            }
            return '';
        };
        $browser = $match($browsers) ?: 'Passkey';
        $system = $match($systems);
        return $system === '' ? $browser : $browser . ' (' . $system . ')';
    }

    private function checkHost(): void
    {
        if ($this->rpId === '' || filter_var(trim($this->rpId, '[]'), FILTER_VALIDATE_IP) || str_starts_with($this->rpId, '[')) {
            throw new Exception('Passkeys不支持通过IP地址访问，请使用域名访问');
        }
    }

    private function createChallenge(string $scene, int $uid = 0): string
    {
        $challenge = WebAuthn::base64urlEncode(random_bytes(32));
        session('passkey_' . $scene, ['challenge' => $challenge, 'uid' => $uid, 'time' => time()]);
        return $challenge;
    }

    /**
     * 取出挑战值，只能使用一次
     */
    private function pullChallenge(string $scene, int $uid = 0): string
    {
        $data = session('passkey_' . $scene);
        session('passkey_' . $scene, null);
        if (!is_array($data) || $data['uid'] !== $uid || $data['time'] < time() - self::TIMEOUT) {
            throw new Exception('Passkey验证已过期，请重试');
        }
        return $data['challenge'];
    }
}
