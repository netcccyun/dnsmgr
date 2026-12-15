<?php

namespace app\lib\dns;

use app\lib\DnsInterface;
use Exception;

/**
 * Dynadot DNS 驱动（基于 Dynadot API3 JSON 接口）
 * @see https://www.dynadot.com/domain/api3.html
 */
class dynadot implements DnsInterface
{
    private const MAX_MAIN_RECORDS = 20;
    private const MAX_SUB_RECORDS = 100;
    private const MIN_TTL = 300;
    private const DEFAULT_TTL = 3600;

    private string $apikey;
    private string $baseUrl = 'https://api.dynadot.com/api3.json';
    private ?string $error = null;
    private string $domain;
    private bool $proxy;
    private int $lockDepth = 0;

    /**
     * 系统记录类型 -> Dynadot API3 类型映射
     */
    private const TO_API_TYPE = [
        'A' => 'a',
        'AAAA' => 'aaaa',
        'CNAME' => 'cname',
        'TXT' => 'txt',
        'MX' => 'mx',
        'SRV' => 'srv',
        'REDIRECT_URL' => 'forward',
        'FORWARD_URL' => 'stealth',
    ];

    /**
     * Dynadot API3 类型 -> 系统记录类型映射
     */
    private const FROM_API_TYPE = [
        'a' => 'A',
        'aaaa' => 'AAAA',
        'cname' => 'CNAME',
        'txt' => 'TXT',
        'mx' => 'MX',
        'srv' => 'SRV',
        'forward' => 'REDIRECT_URL',
        'stealth' => 'FORWARD_URL',
    ];

    /**
     * Dynadot set_dns2 要求必须提供 recordx 的类型
     */
    private const EXTRA_REQUIRED_TYPES = ['mx', 'forward', 'stealth', 'email'];

    public function __construct($config)
    {
        $this->apikey = trim((string)($config['apikey'] ?? ''));
        $this->domain = trim((string)($config['domain'] ?? ''));
        $this->proxy = isset($config['proxy']) ? ($config['proxy'] == 1) : false;
    }

    public function getError()
    {
        return $this->error;
    }

    public function check()
    {
        return $this->getDomainList() !== false;
    }

    // 获取域名列表
    public function getDomainList($KeyWord = null, $PageNumber = 1, $PageSize = 20)
    {
        $data = $this->sendRequest('list_domain');
        if ($data === false) {
            return false;
        }

        $domains = $this->normalizeList($data['MainDomains'] ?? []);
        $list = [];
        foreach ($domains as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string)($row['Name'] ?? ''));
            if ($name === '') {
                continue;
            }
            if (!isNullOrEmpty($KeyWord) && stripos($name, (string)$KeyWord) === false) {
                continue;
            }
            $list[] = [
                'DomainId' => $name,
                'Domain' => $name,
                'RecordCount' => 0,
            ];
        }

        $total = count($list);
        $PageNumber = max(1, intval($PageNumber));
        $PageSize = max(1, intval($PageSize));
        $list = array_slice($list, ($PageNumber - 1) * $PageSize, $PageSize);

        return ['total' => $total, 'list' => $list];
    }

    // 获取解析记录列表
    public function getDomainRecords($PageNumber = 1, $PageSize = 20, $KeyWord = null, $SubDomain = null, $Value = null, $Type = null, $Line = null, $Status = null)
    {
        $settings = $this->fetchDnsSettings();
        if ($settings === false) {
            return false;
        }

        if (!$this->isDynadotDns($settings['type'])) {
            $current = $settings['type'] !== '' ? $settings['type'] : '未知';
            $this->setError('该域名当前未使用 Dynadot DNS 解析（当前：' . $current . '），请先在 Dynadot 后台切换为 Dynadot DNS');
            return false;
        }

        $list = $this->buildRecordList($settings);

        if (!isNullOrEmpty($SubDomain)) {
            $targetSub = $this->normalizeHost($SubDomain);
            $list = array_values(array_filter($list, function ($v) use ($targetSub) {
                return strcasecmp($v['Name'], $targetSub) === 0;
            }));
        } else {
            if (!isNullOrEmpty($KeyWord)) {
                $kw = (string)$KeyWord;
                $list = array_values(array_filter($list, function ($v) use ($kw) {
                    return stripos($v['Name'], $kw) !== false || stripos((string)$v['Value'], $kw) !== false;
                }));
            }
            if (!isNullOrEmpty($Value)) {
                $val = (string)$Value;
                $list = array_values(array_filter($list, function ($v) use ($val) {
                    return (string)$v['Value'] === $val;
                }));
            }
        }

        if (!isNullOrEmpty($Type)) {
            $typeUpper = strtoupper((string)$Type);
            $list = array_values(array_filter($list, function ($v) use ($typeUpper) {
                return strtoupper($v['Type']) === $typeUpper;
            }));
        }
        if (!isNullOrEmpty($Line)) {
            $lineStr = (string)$Line;
            $list = array_values(array_filter($list, function ($v) use ($lineStr) {
                return (string)$v['Line'] === $lineStr;
            }));
        }
        if (!isNullOrEmpty($Status)) {
            $statusStr = (string)$Status;
            $list = array_values(array_filter($list, function ($v) use ($statusStr) {
                return (string)$v['Status'] === $statusStr;
            }));
        }

        return ['total' => count($list), 'list' => $list];
    }

    // 获取子域名解析记录列表
    public function getSubDomainRecords($SubDomain, $PageNumber = 1, $PageSize = 20, $Type = null, $Line = null)
    {
        if ($SubDomain === '' || $SubDomain === null) {
            $SubDomain = '@';
        }
        return $this->getDomainRecords($PageNumber, $PageSize, null, $SubDomain, null, $Type, $Line);
    }

    // 获取解析记录详细信息
    public function getDomainRecordInfo($RecordId)
    {
        $decoded = $this->decodeRecordId($RecordId);
        if (!$decoded) {
            $this->setError('记录ID无效');
            return false;
        }
        $records = $this->getDomainRecords(1, 200);
        if ($records === false) {
            return false;
        }
        foreach ($records['list'] as $row) {
            if ($row['RecordId'] === $RecordId) {
                return $row;
            }
        }
        return false;
    }

    // 添加解析记录
    public function addDomainRecord($Name, $Type, $Value, $Line = 'default', $TTL = 600, $MX = 1, $Weight = null, $Remark = null)
    {
        $prepared = $this->prepareRecord($Name, $Type, $Value, $MX);
        if ($prepared === false) {
            return false;
        }

        return $this->withLock(function () use ($prepared, $TTL) {
            $settings = $this->fetchDnsSettings();
            if ($settings === false) {
                return false;
            }
            if (!$this->isDynadotDns($settings['type'])) {
                $current = $settings['type'] !== '' ? $settings['type'] : '未知';
                $this->setError('该域名当前未使用 Dynadot DNS 解析（当前：' . $current . '），无法添加解析记录');
                return false;
            }

            $main = $settings['main'];
            $sub = $settings['sub'];
            $isMain = $prepared['scope'] === 'main';
            $bucket = $isMain ? $main : $sub;

            // 查重：避免添加完全一致的重复记录
            foreach ($bucket as $item) {
                if ($this->recordsEqual($item, $prepared)) {
                    $this->setError('已存在相同解析记录');
                    return false;
                }
            }

            if ($isMain) {
                if (count($main) >= self::MAX_MAIN_RECORDS) {
                    $this->setError('Dynadot 主域名（@）解析记录最多支持 ' . self::MAX_MAIN_RECORDS . ' 条');
                    return false;
                }
                $main[] = $prepared;
            } else {
                if (count($sub) >= self::MAX_SUB_RECORDS) {
                    $this->setError('Dynadot 子域名解析记录最多支持 ' . self::MAX_SUB_RECORDS . ' 条');
                    return false;
                }
                $sub[] = $prepared;
            }

            $ttl = $this->resolveWriteTtl($TTL, $settings['ttl']);
            if (!$this->saveDnsSettings($main, $sub, $ttl)) {
                return false;
            }

            return $this->encodeRecordId(
                $prepared['scope'],
                $prepared['name'],
                $prepared['rawType'],
                $prepared['value'],
                $prepared['extra'],
                0
            );
        });
    }

    // 修改解析记录
    public function updateDomainRecord($RecordId, $Name, $Type, $Value, $Line = 'default', $TTL = 600, $MX = 1, $Weight = null, $Remark = null)
    {
        $old = $this->decodeRecordId($RecordId);
        if (!$old) {
            $this->setError('记录ID无效');
            return false;
        }

        $prepared = $this->prepareRecord($Name, $Type, $Value, $MX);
        if ($prepared === false) {
            return false;
        }

        return $this->withLock(function () use ($old, $prepared, $TTL) {
            $settings = $this->fetchDnsSettings();
            if ($settings === false) {
                return false;
            }
            if (!$this->isDynadotDns($settings['type'])) {
                $current = $settings['type'] !== '' ? $settings['type'] : '未知';
                $this->setError('该域名当前未使用 Dynadot DNS 解析（当前：' . $current . '），无法修改解析记录');
                return false;
            }

            $main = $settings['main'];
            $sub = $settings['sub'];

            $targetIndex = $this->locateRecordIndex($old['scope'] === 'main' ? $main : $sub, $old, $prepared);
            if ($targetIndex === false) {
                $this->setError('未找到要修改的解析记录，可能已被修改或删除');
                return false;
            }

            $oldRecord = $old['scope'] === 'main' ? $main[$targetIndex] : $sub[$targetIndex];

            // 若修改的是隐性/显性转发且原记录有自定义 extra（如 302 码或自定义标题），则予以保留
            if ($prepared['rawType'] === $oldRecord['rawType'] && in_array($prepared['rawType'], ['forward', 'stealth'], true) && $oldRecord['extra'] !== '') {
                $prepared['extra'] = $oldRecord['extra'];
            }

            if ($old['scope'] === $prepared['scope']) {
                if ($prepared['scope'] === 'main') {
                    $main[$targetIndex] = $prepared;
                } else {
                    $sub[$targetIndex] = $prepared;
                }
            } else {
                // 跨主域(@)与子域移动
                if ($old['scope'] === 'main') {
                    if (count($sub) >= self::MAX_SUB_RECORDS) {
                        $this->setError('Dynadot 子域名解析记录最多支持 ' . self::MAX_SUB_RECORDS . ' 条');
                        return false;
                    }
                    array_splice($main, $targetIndex, 1);
                    $sub[] = $prepared;
                } else {
                    if (count($main) >= self::MAX_MAIN_RECORDS) {
                        $this->setError('Dynadot 主域名（@）解析记录最多支持 ' . self::MAX_MAIN_RECORDS . ' 条');
                        return false;
                    }
                    array_splice($sub, $targetIndex, 1);
                    $main[] = $prepared;
                }
            }

            $ttl = $this->resolveWriteTtl($TTL, $settings['ttl']);
            if (!$this->saveDnsSettings($main, $sub, $ttl)) {
                return false;
            }

            return $this->encodeRecordId(
                $prepared['scope'],
                $prepared['name'],
                $prepared['rawType'],
                $prepared['value'],
                $prepared['extra'],
                0
            );
        });
    }

    // 修改解析记录备注
    public function updateDomainRecordRemark($RecordId, $Remark)
    {
        $this->setError('Dynadot 不支持修改解析记录备注');
        return false;
    }

    // 删除解析记录
    public function deleteDomainRecord($RecordId)
    {
        $old = $this->decodeRecordId($RecordId);
        if (!$old) {
            $this->setError('记录ID无效');
            return false;
        }

        return $this->withLock(function () use ($old) {
            $settings = $this->fetchDnsSettings();
            if ($settings === false) {
                return false;
            }
            if (!$this->isDynadotDns($settings['type'])) {
                $current = $settings['type'] !== '' ? $settings['type'] : '未知';
                $this->setError('该域名当前未使用 Dynadot DNS 解析（当前：' . $current . '），无法删除解析记录');
                return false;
            }

            $main = $settings['main'];
            $sub = $settings['sub'];
            $bucket = $old['scope'] === 'main' ? $main : $sub;

            $targetIndex = $this->locateExactRecordIndex($bucket, $old);
            if ($targetIndex === false) {
                $this->setError('未找到要删除的解析记录，可能已被删除');
                return false;
            }

            if ($old['scope'] === 'main') {
                array_splice($main, $targetIndex, 1);
            } else {
                array_splice($sub, $targetIndex, 1);
            }

            if (!$this->saveDnsSettings($main, $sub, $settings['ttl'])) {
                return false;
            }

            return true;
        });
    }

    // 设置解析记录状态
    public function setDomainRecordStatus($RecordId, $Status)
    {
        $this->setError('Dynadot 不支持暂停/启用单条解析记录');
        return false;
    }

    // 获取解析记录操作日志
    public function getDomainRecordLog($PageNumber = 1, $PageSize = 20, $KeyWord = null, $StartDate = null, $endDate = null)
    {
        return false;
    }

    // 获取解析线路列表
    public function getRecordLine()
    {
        return ['default' => ['name' => '默认', 'parent' => null]];
    }

    // 获取域名信息
    public function getDomainInfo()
    {
        $res = $this->getDomainList($this->domain, 1, 100);
        if ($res && !empty($res['list'])) {
            foreach ($res['list'] as $row) {
                if (strcasecmp($row['Domain'], $this->domain) === 0) {
                    return $row;
                }
            }
            return $res['list'][0];
        }
        return false;
    }

    // 获取域名最低TTL
    public function getMinTTL()
    {
        return self::MIN_TTL;
    }

    public function addDomain($Domain)
    {
        $this->setError('Dynadot 不支持通过 API 添加外部域名');
        return false;
    }

    /**
     * 拉取并规范化当前域名的完整 DNS 设置
     *
     * @return array{type:string,ttl:int,main:array<int,array<string,string>>,sub:array<int,array<string,string>>}|false
     */
    private function fetchDnsSettings()
    {
        $domain = $this->domainAscii();
        if ($domain === '') {
            $this->setError('域名不能为空');
            return false;
        }

        $data = $this->sendRequest('get_dns', ['domain' => $domain]);
        if ($data === false) {
            return false;
        }

        $ns = $data['GetDns']['NameServerSettings'] ?? ($data['NameServerSettings'] ?? null);
        if (!is_array($ns)) {
            $this->setError('未能解析 Dynadot DNS 配置数据');
            return false;
        }

        $type = trim((string)($ns['Type'] ?? ''));
        $ttl = intval($ns['TTL'] ?? 0);
        if ($ttl < self::MIN_TTL) {
            $ttl = self::DEFAULT_TTL;
        }

        $main = [];
        foreach ($this->normalizeList($ns['MainDomains'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $parsed = $this->parseApiRecord('main', $row);
            if ($parsed !== null) {
                $main[] = $parsed;
            }
        }

        $sub = [];
        foreach ($this->normalizeList($ns['SubDomains'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $parsed = $this->parseApiRecord('sub', $row);
            if ($parsed !== null) {
                $sub[] = $parsed;
            }
        }

        return [
            'type' => $type,
            'ttl' => $ttl,
            'main' => $main,
            'sub' => $sub,
        ];
    }

    /**
     * 全量写回域名 DNS 记录（set_dns2）
     */
    private function saveDnsSettings(array $main, array $sub, int $ttl): bool
    {
        $params = [
            'domain' => $this->domainAscii(),
        ];

        foreach (array_values($main) as $i => $rec) {
            $params['main_record_type' . $i] = $rec['rawType'];
            $params['main_record' . $i] = $rec['value'];
            if ($rec['extra'] !== '' || in_array($rec['rawType'], self::EXTRA_REQUIRED_TYPES, true)) {
                $params['main_recordx' . $i] = $rec['extra'];
            }
        }

        foreach (array_values($sub) as $i => $rec) {
            $params['subdomain' . $i] = $rec['name'];
            $params['sub_record_type' . $i] = $rec['rawType'];
            $params['sub_record' . $i] = $rec['value'];
            if ($rec['extra'] !== '' || in_array($rec['rawType'], self::EXTRA_REQUIRED_TYPES, true)) {
                $params['sub_recordx' . $i] = $rec['extra'];
            }
        }

        if ($ttl > 0) {
            $params['ttl'] = (string)max(self::MIN_TTL, $ttl);
        }

        $data = $this->sendRequest('set_dns2', $params);
        return $data !== false;
    }

    /**
     * 将内部 DNS 设置转换为系统标准记录列表
     */
    private function buildRecordList(array $settings): array
    {
        $list = [];
        $ttl = $settings['ttl'];
        $occCounter = [];

        $append = function (array $rec) use (&$list, &$occCounter, $ttl) {
            $sysType = self::FROM_API_TYPE[$rec['rawType']] ?? null;
            if ($sysType === null) {
                // 非系统解析类型（例如 email 邮件转发）不在列表展示，写入时无损透传
                return;
            }

            $key = $this->recordFingerprint($rec);
            $occ = $occCounter[$key] ?? 0;
            $occCounter[$key] = $occ + 1;

            $mx = null;
            if ($sysType === 'MX') {
                $mx = $rec['extra'] !== '' ? intval($rec['extra']) : 0;
            }

            $list[] = [
                'RecordId' => $this->encodeRecordId(
                    $rec['scope'],
                    $rec['name'],
                    $rec['rawType'],
                    $rec['value'],
                    $rec['extra'],
                    $occ
                ),
                'Domain' => $this->domain,
                'Name' => $rec['name'],
                'Type' => $sysType,
                'Value' => $rec['value'],
                'Line' => 'default',
                'TTL' => $ttl,
                'MX' => $mx,
                'Status' => '1',
                'Weight' => null,
                'Remark' => null,
                'UpdateTime' => null,
            ];
        };

        foreach ($settings['main'] as $rec) {
            $append($rec);
        }
        foreach ($settings['sub'] as $rec) {
            $append($rec);
        }

        return $list;
    }

    /**
     * 解析 get_dns 返回的单条记录
     */
    private function parseApiRecord(string $scope, array $row): ?array
    {
        $rawType = strtolower(trim((string)($row['RecordType'] ?? '')));
        if ($rawType === '') {
            return null;
        }

        $name = '@';
        if ($scope === 'sub') {
            $subhost = trim((string)($row['Subhost'] ?? ($row['Subdomain'] ?? '')));
            if ($subhost === '') {
                return null;
            }
            $name = strtolower($subhost);
        }

        $value = (string)($row['Value'] ?? '');
        $extra = '';
        foreach (['Value2', 'Distance', 'ForwardType', 'Title', 'Alias'] as $extraKey) {
            if (isset($row[$extraKey]) && $row[$extraKey] !== '' && $row[$extraKey] !== null) {
                $extra = (string)$row[$extraKey];
                break;
            }
        }

        // 兼容部分 SRV 响应拆分字段形式
        if ($rawType === 'srv' && isset($row['Priority'], $row['Weight'])) {
            $port = $extra !== '' ? $extra : (string)($row['Port'] ?? '');
            $value = trim($row['Priority'] . ' ' . $row['Weight'] . ' ' . $port . ' ' . $value);
            $extra = '';
        }

        return [
            'scope' => $scope,
            'name' => $name,
            'rawType' => $rawType,
            'value' => $value,
            'extra' => $extra,
        ];
    }

    /**
     * 将系统入参规范化为内部记录结构
     */
    private function prepareRecord($Name, $Type, $Value, $MX)
    {
        $host = $this->normalizeHost($Name);
        $isMain = ($host === '@');
        $typeUpper = strtoupper(trim((string)$Type));

        if (!isset(self::TO_API_TYPE[$typeUpper])) {
            $this->setError('Dynadot 暂不支持 ' . $typeUpper . ' 记录类型');
            return false;
        }

        $rawType = self::TO_API_TYPE[$typeUpper];
        if ($isMain && $rawType === 'srv') {
            $this->setError('Dynadot 仅支持为子域名添加 SRV 记录');
            return false;
        }

        $val = trim((string)$Value);
        if ($val === '') {
            $this->setError('记录值不能为空');
            return false;
        }

        $extra = '';
        if ($rawType === 'mx') {
            $val = rtrim($val, '.');
            $extra = (string)max(0, intval($MX));
        } elseif ($rawType === 'cname') {
            $val = rtrim($val, '.');
        } elseif ($rawType === 'forward') {
            $extra = '1'; // 默认 301 永久重定向
        } elseif ($rawType === 'stealth') {
            $extra = $this->domain !== '' ? $this->domain : $host;
        }

        return [
            'scope' => $isMain ? 'main' : 'sub',
            'name' => $host,
            'rawType' => $rawType,
            'value' => $val,
            'extra' => $extra,
        ];
    }

    /**
     * 查找记录索引（精确匹配优先，兼容容灾/定时切换旧 RecordId 回切）
     */
    private function locateRecordIndex(array $bucket, array $old, array $newRecord)
    {
        $exact = $this->locateExactRecordIndex($bucket, $old);
        if ($exact !== false) {
            return $exact;
        }

        // 第二阶段：仅当主机名未变且该主机名下只有唯一一条同类记录时，兼容容灾回切
        if (strcasecmp($old['name'], $newRecord['name']) !== 0) {
            return false;
        }

        $addressTypes = ['a', 'aaaa', 'cname'];
        $oldIsAddr = in_array($old['rawType'], $addressTypes, true);
        $newIsAddr = in_array($newRecord['rawType'], $addressTypes, true);

        $candidates = [];
        foreach ($bucket as $idx => $item) {
            if (strcasecmp($item['name'], $old['name']) !== 0) {
                continue;
            }
            if ($item['rawType'] === $old['rawType'] || ($oldIsAddr && $newIsAddr && in_array($item['rawType'], $addressTypes, true))) {
                $candidates[] = $idx;
            }
        }

        if (count($candidates) === 1) {
            return $candidates[0];
        }

        return false;
    }

    /**
     * 按解码后的 RecordId 精确查找记录索引
     */
    private function locateExactRecordIndex(array $bucket, array $old)
    {
        $matches = [];
        foreach ($bucket as $idx => $item) {
            if ($this->recordsEqual($item, $old)) {
                $matches[] = $idx;
            }
        }
        if (empty($matches)) {
            return false;
        }
        $occ = intval($old['occ'] ?? 0);
        if (isset($matches[$occ])) {
            return $matches[$occ];
        }
        return end($matches);
    }

    private function recordsEqual(array $a, array $b): bool
    {
        return $a['scope'] === $b['scope']
            && strcasecmp($a['name'], $b['name']) === 0
            && $a['rawType'] === $b['rawType']
            && $a['value'] === $b['value']
            && $a['extra'] === $b['extra'];
    }

    private function recordFingerprint(array $rec): string
    {
        return $rec['scope'] . "\x1e" . strtolower($rec['name']) . "\x1e" . $rec['rawType'] . "\x1e" . $rec['value'] . "\x1e" . $rec['extra'];
    }

    private function encodeRecordId(string $scope, string $name, string $rawType, string $value, string $extra, int $occ): string
    {
        $payload = implode("\x1e", [$scope, strtolower($name), $rawType, $value, $extra, (string)$occ]);
        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }

    private function decodeRecordId($recordId)
    {
        if (!is_scalar($recordId) || (string)$recordId === '') {
            return false;
        }
        $str = (string)$recordId;
        if (preg_match('/^[A-Za-z0-9_\-]+$/', $str) !== 1) {
            return false;
        }
        $decoded = base64_decode(strtr($str, '-_', '+/'), true);
        if ($decoded === false) {
            return false;
        }
        $parts = explode("\x1e", $decoded);
        if (count($parts) !== 6) {
            return false;
        }
        if ($parts[0] !== 'main' && $parts[0] !== 'sub') {
            return false;
        }
        return [
            'scope' => $parts[0],
            'name' => $parts[1],
            'rawType' => $parts[2],
            'value' => $parts[3],
            'extra' => $parts[4],
            'occ' => intval($parts[5]),
        ];
    }

    private function normalizeHost($name): string
    {
        $host = trim((string)$name);
        if ($host === '' || $host === '@') {
            return '@';
        }
        $host = rtrim($host, '.');
        $domain = rtrim($this->domain, '.');
        $domainAscii = $this->domainAscii();

        if ($domain !== '' && (strcasecmp($host, $domain) === 0 || strcasecmp($host, $domainAscii) === 0)) {
            return '@';
        }
        foreach (array_unique(array_filter([$domain, $domainAscii])) as $d) {
            $suffix = '.' . $d;
            if (strlen($host) > strlen($suffix) && strcasecmp(substr($host, -strlen($suffix)), $suffix) === 0) {
                $host = substr($host, 0, -strlen($suffix));
                break;
            }
        }
        return $host === '' ? '@' : strtolower($host);
    }

    private function domainAscii(): string
    {
        $domain = rtrim($this->domain, '.');
        if ($domain !== '' && function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii) {
                return $ascii;
            }
        }
        return $domain;
    }

    private function isDynadotDns(string $nsType): bool
    {
        return strcasecmp(trim($nsType), 'Dynadot DNS') === 0;
    }

    private function resolveWriteTtl($requestedTtl, int $currentTtl): int
    {
        $ttl = intval($requestedTtl);
        if ($ttl >= self::MIN_TTL) {
            return $ttl;
        }
        return max(self::MIN_TTL, $currentTtl);
    }

    private function normalizeList($items): array
    {
        if (!is_array($items) || empty($items)) {
            return [];
        }
        if (array_is_list($items)) {
            return $items;
        }
        return [$items];
    }

    /**
     * 按 API Key 维度加可重入文件互斥锁，保障串行请求与 Read-Modify-Write 一致性
     */
    private function withLock(callable $callback)
    {
        if ($this->lockDepth > 0) {
            return $callback();
        }

        $lockDir = function_exists('runtime_path') ? runtime_path() : sys_get_temp_dir() . DIRECTORY_SEPARATOR;
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0755, true);
        }
        $lockFile = rtrim($lockDir, '/\\') . DIRECTORY_SEPARATOR . 'dynadot_' . md5($this->apikey ?: 'default') . '.lock';
        $fp = @fopen($lockFile, 'c');

        if ($fp !== false) {
            @flock($fp, LOCK_EX);
        }

        $this->lockDepth++;
        try {
            return $callback();
        } finally {
            $this->lockDepth--;
            if ($fp !== false) {
                @flock($fp, LOCK_UN);
                @fclose($fp);
            }
        }
    }

    protected function httpGet(string $url): array
    {
        return http_request($url, null, null, null, null, $this->proxy, 'GET', 30);
    }

    private function sendRequest(string $command, array $params = [])
    {
        if ($this->apikey === '') {
            $this->setError('API Key 不能为空');
            return false;
        }

        return $this->withLock(function () use ($command, $params) {
            $query = array_merge([
                'key' => $this->apikey,
                'command' => $command,
            ], $params);

            $url = $this->baseUrl . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

            try {
                $response = $this->httpGet($url);
            } catch (Exception $e) {
                $this->setError($e->getMessage());
                return false;
            }

            if (($response['code'] ?? 0) !== 200) {
                $this->setError('HTTP 请求失败，状态码：' . ($response['code'] ?? 'unknown'));
                return false;
            }

            $body = (string)($response['body'] ?? '');
            $arr = json_decode($body, true);
            if (!is_array($arr)) {
                $this->setError('响应解析失败：' . mb_substr($body, 0, 200));
                return false;
            }

            // 解包顶层响应节点（ListDomainInfoResponse / GetDnsResponse / SetDnsResponse / Response 等）
            $payload = $arr;
            if (!isset($payload['ResponseCode']) && !isset($payload['Status'])) {
                $first = reset($arr);
                if (is_array($first)) {
                    $payload = $first;
                }
            }

            $responseCode = isset($payload['ResponseCode']) ? (string)$payload['ResponseCode'] : '';
            $status = strtolower((string)($payload['Status'] ?? ''));

            if ($responseCode === '0' && ($status === '' || $status === 'success')) {
                return $payload;
            }

            $err = $payload['Error'] ?? ($payload['Message'] ?? ($payload['Status'] ?? ''));
            $this->setError($err !== '' ? (string)$err : ('未知错误：' . mb_substr($body, 0, 200)));
            return false;
        });
    }

    private function setError($message): void
    {
        $this->error = (string)$message;
    }
}
