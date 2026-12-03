<?php

declare(strict_types=1);

namespace app\command;

use Exception;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;
use think\facade\Db;
use think\facade\Config;
use app\service\TaskRunner;

class Dmtask extends Command
{
    protected function configure()
    {
        // 指令配置
        $this->setName('dmtask')
            ->setDescription('容灾切换任务');
    }

    protected function execute(Input $input, Output $output)
    {
        $res = Db::name('config')->cache('configs', 0)->column('value', 'key');
        Config::set($res, 'sys');

        if (\app\lib\DbHelper::isSqlite()) {
            $output->writeln('[Info] SQLite数据库模式下不支持容灾切换功能，进程不执行任务');
            // 保持进程空闲而非退出，避免被 supervisor 等进程守护反复重启
            while (true) {
                sleep(3600);
            }
        }

        config_set('run_error', '');
        if (!extension_loaded('swoole')) {
            $output->writeln('[Error] 未安装Swoole扩展');
            config_set('run_error', '未安装Swoole扩展');
            return;
        }
        try {
            $output->writeln('进程启动成功.');
            $this->runtask();
        } catch (Exception $e) {
            $output->writeln('[Error] ' . $e->getMessage());
            config_set('run_error', $e->getMessage());
        }
    }

    private function runtask()
    {
        $hookFlags = SWOOLE_HOOK_ALL;
        if (!function_exists('proc_open') && defined('SWOOLE_HOOK_PROC')) {
            $hookFlags &= ~SWOOLE_HOOK_PROC;
        }
        \Swoole\Coroutine::set(['hook_flags' => $hookFlags]);
        \Swoole\Coroutine\run(function () {
            $date = date("Ymd");
            $count = config_get('run_count', null, true) ?? 0;
            while (true) {
                sleep(1);
                if ($date != date("Ymd")) {
                    $count = 0;
                    $date = date("Ymd");
                }

                $rows = Db::name('dmtask')->where('checknexttime', '<=', time())->where('active', 1)->order('id', 'ASC')->select();
                foreach ($rows as $row) {
                    \go(function () use ($row) {
                        try {
                            (new TaskRunner())->execute($row);
                        } catch (\Swoole\ExitException $e) {
                            echo $e->getStatus() . "\n";
                        } catch (Exception $e) {
                            echo $e->__toString() . "\n";
                        }
                    });
                    Db::name('dmtask')->where('id', $row['id'])->update([
                        'checktime' => time(),
                        'checknexttime' => time() + $row['frequency']
                    ]);
                    $count++;
                }

                config_set('run_time', date("Y-m-d H:i:s"));
                config_set('run_count', $count);
            }
        });
    }
}
