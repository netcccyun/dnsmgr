<?php

namespace app\lib;

use Exception;

/**
 * WebAuthn（Passkeys）服务端校验
 *
 * 只实现 Passkeys 登录所需的部分：attestation 固定为 none（不校验认证器厂商），
 * 签名算法支持 ES256、RS256，并强制要求用户验证（指纹/面容/PIN）。
 */
class WebAuthn
{
    const ALG_ES256 = -7;
    const ALG_RS256 = -257;

    const FLAG_USER_PRESENT = 0x01;
    const FLAG_USER_VERIFIED = 0x04;
    const FLAG_ATTESTED_DATA = 0x40;

    private string $rpId;

    public function __construct(string $rpId)
    {
        $this->rpId = strtolower($rpId);
    }

    /**
     * 校验注册结果
     *
     * @param string $challenge         下发的挑战值（base64url）
     * @param string $clientDataJSON    base64url
     * @param string $attestationObject base64url
     * @return array{credential_id: string, public_key: string, sign_count: int}
     */
    public function verifyRegistration(string $challenge, string $clientDataJSON, string $attestationObject): array
    {
        $this->checkClientData(self::base64urlDecode($clientDataJSON), 'webauthn.create', $challenge);

        $offset = 0;
        $attestation = self::cborDecode(self::base64urlDecode($attestationObject), $offset);
        if (!is_array($attestation) || !is_string($attestation['authData'] ?? null)) {
            throw new Exception('Passkey注册数据格式错误');
        }
        $authData = $attestation['authData'];
        $flags = $this->checkAuthData($authData);
        if (!($flags & self::FLAG_ATTESTED_DATA) || strlen($authData) < 55) {
            throw new Exception('Passkey注册数据缺少凭证信息');
        }

        // rpIdHash(32) + flags(1) + signCount(4) + aaguid(16) + credentialIdLength(2) + credentialId + publicKey
        $idLength = unpack('n', substr($authData, 53, 2))[1];
        $credentialId = substr($authData, 55, $idLength);
        if ($idLength < 1 || $idLength > 1023 || strlen($credentialId) !== $idLength) {
            throw new Exception('Passkey凭证ID长度错误');
        }
        $offset = 55 + $idLength;
        $publicKey = self::coseToPem(self::cborDecode($authData, $offset));

        return [
            'credential_id' => self::base64urlEncode($credentialId),
            'public_key' => $publicKey,
            'sign_count' => self::signCount($authData),
        ];
    }

    /**
     * 校验登录签名，返回认证器的签名计数
     */
    public function verifyAssertion(string $challenge, string $clientDataJSON, string $authenticatorData, string $signature, string $publicKey, int $signCount): int
    {
        $clientData = self::base64urlDecode($clientDataJSON);
        $this->checkClientData($clientData, 'webauthn.get', $challenge);

        $authData = self::base64urlDecode($authenticatorData);
        $this->checkAuthData($authData);

        $result = openssl_verify($authData . hash('sha256', $clientData, true), self::base64urlDecode($signature), $publicKey, OPENSSL_ALGO_SHA256);
        if ($result !== 1) {
            throw new Exception('Passkey签名验证失败');
        }

        // 多数云同步的Passkey计数恒为0，仅在使用计数时检查是否回退
        $newCount = self::signCount($authData);
        if (($newCount > 0 || $signCount > 0) && $newCount <= $signCount) {
            throw new Exception('Passkey签名计数异常，该凭证可能已被复制');
        }
        return $newCount;
    }

    private function checkClientData(string $json, string $type, string $challenge): void
    {
        $data = json_decode($json, true);
        if (!is_array($data) || ($data['type'] ?? null) !== $type) {
            throw new Exception('Passkey客户端数据错误');
        }
        if (!is_string($data['challenge'] ?? null) || $challenge === '' || !hash_equals($challenge, $data['challenge'])) {
            throw new Exception('Passkey挑战值不匹配，请重试');
        }
        if (!empty($data['crossOrigin'])) {
            throw new Exception('不允许跨域使用Passkey');
        }

        // 反向代理后端口与协议可能与浏览器不一致，因此只比较域名
        $origin = is_string($data['origin'] ?? null) ? parse_url($data['origin']) : false;
        $scheme = $origin['scheme'] ?? '';
        $host = strtolower($origin['host'] ?? '');
        $isLocal = $host === 'localhost' || str_ends_with($host, '.localhost');
        if ($host !== $this->rpId || !($scheme === 'https' || ($scheme === 'http' && $isLocal))) {
            throw new Exception('Passkey来源域名与当前网站不一致');
        }
    }

    private function checkAuthData(string $authData): int
    {
        if (strlen($authData) < 37) {
            throw new Exception('Passkey认证器数据格式错误');
        }
        if (!hash_equals(hash('sha256', $this->rpId, true), substr($authData, 0, 32))) {
            throw new Exception('Passkey所属域名与当前网站不一致');
        }
        $flags = ord($authData[32]);
        if (!($flags & self::FLAG_USER_PRESENT) || !($flags & self::FLAG_USER_VERIFIED)) {
            throw new Exception('Passkey未完成用户身份验证');
        }
        return $flags;
    }

    private static function signCount(string $authData): int
    {
        return unpack('N', substr($authData, 33, 4))[1];
    }

    /**
     * COSE 公钥转换为 PEM
     */
    private static function coseToPem($key): string
    {
        $kty = is_array($key) ? ($key[1] ?? null) : null;
        $alg = is_array($key) ? ($key[3] ?? null) : null;

        if ($kty === 2 && $alg === self::ALG_ES256) {
            $x = $key[-2] ?? null;
            $y = $key[-3] ?? null;
            if (($key[-1] ?? null) !== 1 || !is_string($x) || !is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
                throw new Exception('Passkey公钥格式错误');
            }
            // SubjectPublicKeyInfo: id-ecPublicKey + prime256v1，未压缩点
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . "\x04" . $x . $y;
        } elseif ($kty === 3 && $alg === self::ALG_RS256) {
            $n = $key[-1] ?? null;
            $e = $key[-2] ?? null;
            if (!is_string($n) || !is_string($e) || strlen(ltrim($n, "\x00")) < 256 || $e === '') {
                throw new Exception('Passkey公钥格式错误');
            }
            $rsaKey = self::der(0x30, self::derUnsignedInt($n) . self::derUnsignedInt($e));
            // SubjectPublicKeyInfo: rsaEncryption
            $der = self::der(0x30, hex2bin('300d06092a864886f70d0101010500') . self::der(0x03, "\x00" . $rsaKey));
        } else {
            throw new Exception('不支持该Passkey的签名算法');
        }

        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        if (!openssl_pkey_get_public($pem)) {
            throw new Exception('Passkey公钥无效');
        }
        return $pem;
    }

    private static function der(int $tag, string $value): string
    {
        $length = strlen($value);
        if ($length < 0x80) {
            return chr($tag) . chr($length) . $value;
        }
        $bytes = ltrim(pack('N', $length), "\x00");
        return chr($tag) . chr(0x80 | strlen($bytes)) . $bytes . $value;
    }

    private static function derUnsignedInt(string $value): string
    {
        $value = ltrim($value, "\x00");
        if ($value === '' || ord($value[0]) & 0x80) {
            $value = "\x00" . $value;
        }
        return self::der(0x02, $value);
    }

    /**
     * 解码一个 CBOR 数据项（WebAuthn 使用的 CTAP2 规范子集，不含不定长与浮点数）
     */
    private static function cborDecode(string $data, int &$offset, int $depth = 0)
    {
        if ($depth > 8) {
            throw new Exception('CBOR数据嵌套过深');
        }
        $head = ord(self::read($data, $offset, 1));
        $type = $head >> 5;
        $info = $head & 0x1f;

        if ($type === 7) {
            switch ($info) {
                case 20: return false;
                case 21: return true;
                case 22: return null;
            }
            throw new Exception('不支持的CBOR数据类型');
        }

        if ($info < 24) {
            $value = $info;
        } elseif ($info === 24) {
            $value = ord(self::read($data, $offset, 1));
        } elseif ($info === 25) {
            $value = unpack('n', self::read($data, $offset, 2))[1];
        } elseif ($info === 26) {
            $value = unpack('N', self::read($data, $offset, 4))[1];
        } else {
            throw new Exception('不支持的CBOR数据长度');
        }

        switch ($type) {
            case 0:
                return $value;
            case 1:
                return -1 - $value;
            case 2:
            case 3:
                return self::read($data, $offset, $value);
            case 4:
                $list = [];
                for ($i = 0; $i < $value; $i++) {
                    $list[] = self::cborDecode($data, $offset, $depth + 1);
                }
                return $list;
            case 5:
                $map = [];
                for ($i = 0; $i < $value; $i++) {
                    $key = self::cborDecode($data, $offset, $depth + 1);
                    if (!is_int($key) && !is_string($key)) {
                        throw new Exception('不支持的CBOR键类型');
                    }
                    $map[$key] = self::cborDecode($data, $offset, $depth + 1);
                }
                return $map;
        }
        throw new Exception('不支持的CBOR数据类型');
    }

    private static function read(string $data, int &$offset, int $length): string
    {
        if ($length > strlen($data) - $offset) {
            throw new Exception('CBOR数据不完整');
        }
        $value = substr($data, $offset, $length);
        $offset += $length;
        return $value;
    }

    public static function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64urlDecode(string $data): string
    {
        $result = base64_decode(strtr($data, '-_', '+/'), true);
        if ($result === false || $result === '') {
            throw new Exception('Passkey数据编码错误');
        }
        return $result;
    }
}
