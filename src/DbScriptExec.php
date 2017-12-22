<?php
namespace Brabo\Cli;

require __DIR__ . '/../../../autoload.php';

class DbScriptExec
{

    private static $dsnMapping = [
        'host' => 'server',
        'dbname' => 'database',
    ];

    private static function parseDsnString($dsn)
    {
        $dsn = substr($dsn, strpos($dsn, ':') + 1);
        $res = [];
        foreach (explode(';', $dsn) as $param) {
            list($name, $value) = explode('=', $param, 2);

            if (isset(self::$dsnMapping[$name])) {
                $res[self::$dsnMapping[$name]] = $value;
            } else {
                $res[$name] = $value;
            }
        }
        return $res;
    }

    private static function parseConfigDsn(array $data)
    {
        $res = [];
        $res['user'] = $data['user'] ?? null;
        $res['password'] = $data['password'] ?? null;
        $res = array_merge($res, self::parseDsnString($data['dsn']));

        return $res;
    }

    private static function parseConfig(array $data)
    {
        $res = [];

        if (isset($data['parameters']['instance'])) {
            $res = array_merge($res, ['instance' => $data['parameters']['instance']]);
        }

        if (isset($data['database']['default']['dsn'])) {
            $res = array_merge($res, self::parseConfigDsn($data['database']['default']));
        } elseif (isset($data['database']['dsn'])) {
            $res = array_merge($res, self::parseConfigDsn($data['database']));
        } else {
            return $res;
        }

        if (isset($data['database']['hist']['dsn'])) {
            $dsn = self::parseDsnString($data['database']['hist']['dsn']);

            if ($dsn['server'] != $res['server']) {
                throw new \Exception("Hist database have to be on the same server asi primary database");
            }

            $res = array_merge($res, ['hst_database' => $dsn['database']]);
        }

        return $res;
    }

    private static function buildFullCommand($script, $params)
    {
        $s = $script;
        foreach ($params as $k => $v) {
            $s .= " --{$k}={$v}";
        }
        return $s;
    }

    private static function execute($command, $verbose)
    {
        if ($verbose) {
            echo $command . "\n";
        }
        $command .= ' 2>&1';
        passthru($command, $res);
        return $res == 0;
    }

    public static function run()
    {
        global $argv;

        $params = Helper::parse_params();
        $required = ['config-files', 'script'];

        if (!Helper::check_required($params, $required)) {
            echo "Usage: {$argv[0]} --config-files=<coma_separated> --script=<path> [--cwd=<cwd>] [--exec-verbose] [script_params]\n";
            exit(1);
        }

        $configs = explode(',', $params['config-files']);
        $script = $params['script'];
        $verbose = $params['exec-verbose'] ?? false;

        unset($params['config-files']);
        unset($params['script']);
        unset($params['exec-verbose']);

        foreach ($configs as $config) {
            if (!file_exists($config)) {
                echo "Config not exists '{$config}'\n";
                exit(2);
            }

            $neon = new \Nette\Neon\Neon();
            $params = array_merge($params, self::parseConfig($neon->decode(file_get_contents($config))));
        }

        if (isset($params['cwd'])) {
            if (!file_exists($params['cwd'])) {
                echo "Directory not exists {$params['cwd']}\n";
                exit(1);
            }
            chdir($params['cwd']);
            unset($params['cwd']);
        }

        if (!self::execute(self::buildFullCommand($script, $params), $verbose)) {
            echo "failed\n";
        }
    }
}

DbScriptExec::run();
