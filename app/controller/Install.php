<?php

namespace app\controller;

use PDO;
use Exception;
use app\BaseController;
use app\lib\DbHelper;
use think\facade\Cache;
use think\facade\Request;
use think\facade\View;
use think\facade\Db;

class Install extends BaseController
{
    /**
     * SQLite 数据库文件路径（相对项目根目录，不在网站运行目录 public 下）
     */
    const SQLITE_PATH = 'database/dnsmgr.db';

    public function index()
    {
        $dbconfig = '0';
        if (file_exists(app()->getRootPath() . '.env')) {
            if (DbHelper::isSqlite() && $dirError = $this->prepareSqliteDir(config('database.connections.sqlite.database'))) {
                return $dirError;
            }
            if (checkTableExists('config') || checkTableExists('user') || checkTableExists('domain')) {
                return '当前已经安装成功，如果需要重新安装，请手动删除根目录.env文件';
            } else {
                $dbconfig = '1';
            }
        }
        if (Request::isPost()) {
            $admin_username = input('post.admin_username', null, 'trim');
            $admin_password = input('post.admin_password', null, 'trim');
            if (!$admin_username || !$admin_password) {
                return json(['code' => 0, 'msg' => '必填项不能为空']);
            }

            if ($dbconfig == '1') {

                $sqlite = DbHelper::isSqlite();
                $errorMsg = $this->runInstallSql(DbHelper::prefix(), $sqlite, $admin_username, $admin_password, function ($sql, $bind = []) {
                    Db::execute($sql, $bind);
                }, $success);
                if ($errorMsg) {
                    return json(['code' => 0, 'msg' => $errorMsg]);
                }
                if ($sqlite) {
                    Db::query('PRAGMA journal_mode=WAL');
                }
                Cache::clear();
                return json(['code' => 1, 'msg' => '安装完成！成功执行SQL语句' . $success . '条']);
            }

            $db_type = input('post.db_type', 'mysql', 'trim') === 'sqlite' ? 'sqlite' : 'mysql';
            if ($db_type == 'sqlite') {
                $result = $this->connectSqlite();
            } else {
                $result = $this->connectMysql();
            }
            if (is_string($result)) {
                return json(['code' => 0, 'msg' => $result]);
            }
            [$DB, $prefix, $configData] = $result;

            $errorMsg = $this->runInstallSql($prefix, $db_type == 'sqlite', $admin_username, $admin_password, function ($sql, $bind = []) use ($DB) {
                $stmt = $DB->prepare($sql);
                if ($stmt === false || $stmt->execute($bind) === false) {
                    $dberror = $stmt ? $stmt->errorInfo() : $DB->errorInfo();
                    throw new Exception($dberror[2]);
                }
            }, $success);
            if ($errorMsg) {
                return json(['code' => 0, 'msg' => $errorMsg]);
            }
            if ($db_type == 'sqlite') {
                $DB->query('PRAGMA journal_mode=WAL');
            }
            if (!file_put_contents(app()->getRootPath() . '.env', $configData)) {
                return json(['code' => 0, 'msg' => '保存失败，请确保网站根目录有写入权限']);
            }
            Cache::clear();
            return json(['code' => 1, 'msg' => '安装完成！成功执行SQL语句' . $success . '条']);
        }
        View::assign('dbconfig', $dbconfig);
        View::assign('is_sqlite', $dbconfig == '1' && DbHelper::isSqlite());
        View::assign('sqlite_support', extension_loaded('pdo_sqlite'));
        return view();
    }

    /**
     * 连接 MySQL，返回 [PDO, 表前缀, .env内容] 或错误信息
     */
    private function connectMysql()
    {
        $mysql_host = input('post.mysql_host', null, 'trim');
        $mysql_port = intval(input('post.mysql_port', '3306'));
        $mysql_user = input('post.mysql_user', null, 'trim');
        $mysql_pwd = input('post.mysql_pwd', null, 'trim');
        $mysql_name = input('post.mysql_name', null, 'trim');
        $mysql_prefix = input('post.mysql_prefix', 'dnsmgr_', 'trim');

        if (!$mysql_host || !$mysql_user || !$mysql_pwd || !$mysql_name) {
            return '必填项不能为空';
        }

        try {
            $DB = new PDO("mysql:host=" . $mysql_host . ";dbname=" . $mysql_name . ";port=" . $mysql_port, $mysql_user, $mysql_pwd);
        } catch (Exception $e) {
            if ($e->getCode() == 2002) {
                return '连接数据库失败：数据库地址填写错误！';
            } elseif ($e->getCode() == 1045) {
                return '连接数据库失败：数据库用户名或密码填写错误！';
            } elseif ($e->getCode() == 1049) {
                return '连接数据库失败：数据库名不存在！';
            }
            return '连接数据库失败：' . $e->getMessage();
        }
        $DB->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
        $DB->exec("set sql_mode = ''");
        $DB->exec("set names utf8");

        $configData = $this->buildEnv('mysql', [$mysql_host, $mysql_name, $mysql_user, $mysql_pwd, $mysql_port, $mysql_prefix]);
        return [$DB, $mysql_prefix, $configData];
    }

    /**
     * 连接（创建）SQLite 数据库文件，返回 [PDO, 表前缀, .env内容] 或错误信息
     */
    private function connectSqlite()
    {
        if (!extension_loaded('pdo_sqlite')) {
            return '当前PHP未安装pdo_sqlite扩展，无法使用SQLite';
        }
        $sqlite_prefix = input('post.sqlite_prefix', 'dnsmgr_', 'trim');
        if (!preg_match('/^\w+$/', $sqlite_prefix)) {
            return '数据表前缀只能包含字母、数字和下划线';
        }

        $file = app()->getRootPath() . self::SQLITE_PATH;
        $dirError = $this->prepareSqliteDir($file);
        if ($dirError) {
            return $dirError;
        }

        try {
            $DB = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_TIMEOUT => 10]);
        } catch (Exception $e) {
            return '创建SQLite数据库失败：' . $e->getMessage();
        }
        $DB->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

        $configData = $this->buildEnv('sqlite', ['', self::SQLITE_PATH, '', '', '', $sqlite_prefix]);
        return [$DB, $sqlite_prefix, $configData];
    }

    /**
     * 执行安装SQL并创建管理员，返回错误信息（成功返回null）
     */
    private function runInstallSql(string $prefix, bool $sqlite, string $admin_username, string $admin_password, callable $exec, &$success)
    {
        $sqls = DbHelper::loadSqlFile(app()->getAppPath() . 'sql/install.sql', $prefix, $sqlite);
        $sqls[] = ["REPLACE INTO `" . $prefix . "config` VALUES ('sys_key', ?)", [random(16)]];
        $now = date('Y-m-d H:i:s');
        $sqls[] = ["INSERT INTO `" . $prefix . "user` (`username`,`password`,`level`,`regtime`,`lasttime`,`status`) VALUES (?, ?, 2, ?, ?, 1)", [$admin_username, password_hash($admin_password, PASSWORD_DEFAULT), $now, $now]];

        $success = 0;
        $errorMsg = null;
        foreach ($sqls as $sql) {
            [$sql, $bind] = is_array($sql) ? $sql : [$sql, []];
            try {
                $exec($sql, $bind);
                $success++;
            } catch (Exception $e) {
                $errorMsg .= $e->getMessage() . "\n";
            }
        }
        return $errorMsg;
    }

    private function buildEnv(string $type, array $values): string
    {
        $configData = file_get_contents(app()->getRootPath() . '.example.env');
        $configData = str_replace(['{dbtype}', '{dbhost}', '{dbname}', '{dbuser}', '{dbpwd}', '{dbport}', '{dbprefix}'], array_merge([$type], $values), $configData);
        if ($type == 'sqlite') {
            $configData = preg_replace('/^(HOSTNAME|USERNAME|PASSWORD|HOSTPORT|CHARSET) = .*\R/m', '', $configData);
        }
        return $configData;
    }

    /**
     * 确保 SQLite 数据库所在目录存在且可写
     */
    private function prepareSqliteDir(string $file)
    {
        $dir = dirname($file);
        $created = false;
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0755, true)) {
                return '创建目录失败，请确保有写入权限：' . $dir;
            }
            $created = true;
        }
        if (!is_writable($dir)) {
            return 'SQLite数据库所在目录不可写：' . $dir;
        }
        return null;
    }
}
