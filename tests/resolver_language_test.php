<?php
class xPDOTransport { const PACKAGE_ACTION='action'; const ACTION_INSTALL=1; const ACTION_UPGRADE=2; }
class modX { const LOG_LEVEL_INFO=1; const LOG_LEVEL_ERROR=3; }
class M {
    public $culture;
    function getOption($key,$opts,$default) { if (is_array($opts) && array_key_exists($key,$opts)) return $opts[$key]; return $key === 'cultureKey' ? $this->culture : $default; }
    function log(...$args) {} function removeCollection(...$args) {} 
}
class P {
    public $xpdo; public $description;
    function set($key,$v) { if ($key === 'description') $this->description = $v; }
    function get($key) { return 42; }
    function save() { return true; }
}
function runResolver($lang, $culture) {
    $_SESSION = $lang === null ? [] : ['manager_language'=>$lang];
    $object = new P(); $object->xpdo = new M(); $object->xpdo->culture = $culture;
    $options = ['action'=>1]; include dirname(__DIR__) . '/_build/resolvers/resolve.setup.php';
    return $object->description;
}
if (strpos(runResolver('ru','en'), 'Автоматически') === false || strpos(runResolver('en','ru'), 'Automatically') === false || strpos(runResolver(null,'ru'), 'Автоматически') === false) throw new Exception('Resolver locale failed');
echo "OK: plugin description uses manager session, then cultureKey\n";
