<?php
namespace Brabo\Cli;

class Helper
{

    /**
     * Print string as the fixed width text column to the console
     * @param string $s String to print
     * @param int $len Column width in chars
     */
    public static function col($s, $len)
    {
        echo sprintf("%-' {$len}s", substr($s, 0, $len - 1));
    }

    /**
     * Print new line to the console
     */
    public static function nl()
    {
        echo "\n";
    }

    /**
     * Print horizontal line divider to the console
     * @param int $len Line width in characters
     */
    public static function hr($len)
    {
        nl();
        echo str_repeat('=', $len);
        nl();
    }

    /**
     * Parse command line params, or GET params (for web server call compatibility)
     * @global type $argv
     * @return array Parsed param as associative array
     */
    public static function parse_params()
    {
        global $argv;

        if (!$argv) {
            return $_GET;
        }

        $res = array();

        foreach ($argv as $param) {
            if (strpos($param, '--') === false) {
                continue;
            }

            $divider = strpos($param, '=');

            if ($divider === false) {
                $k = substr($param, 2);
                $v = true;
            } else {
                $k = substr($param, 2, $divider - 2);
                $v = substr($param, $divider + 1);
            }

            $res[$k] = $v;
        }

        return $res;
    }

    /**
     * Tests, whether all required params are set
     * @param array $params Associative params array
     * @param array $required Non-associative arrat of mandatory params
     * @return boolean
     */
    public static function check_required(array $params, array $required)
    {
        foreach ($required as $param) {
            if (empty($params[$param])) {
                return false;
            }
        }
        return true;
    }
}
