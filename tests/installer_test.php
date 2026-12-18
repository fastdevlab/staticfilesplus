<?php
class xPDOTransport { const PACKAGE_ACTION = 'action'; const ACTION_INSTALL = 1; const ACTION_UPGRADE = 2; }
class ModxStub {
    public $culture;
    function getOption($key, $opts, $default) {
        if (is_array($opts) && array_key_exists($key, $opts)) return $opts[$key];
        return $key === 'cultureKey' ? $this->culture : $default;
    }
}
function renderInstaller($sessionLanguage, $culture) {
    $_SESSION = $sessionLanguage === null ? [] : ['manager_language' => $sessionLanguage];
    $modx = new ModxStub(); $modx->culture = $culture; $options = ['action'=>1];
    return include dirname(__DIR__) . '/_build/setup.options.php';
}
$ru = renderInstaller('ru', 'en'); $en = renderInstaller('en', 'ru');
$fallback = renderInstaller(null, 'ru');
if (strpos($ru, 'Чанки') === false || strpos($en, 'Chunks') === false || strpos($fallback, 'Чанки') === false || substr_count($ru, 'events[]') !== 4 || substr_count($en, 'events[]') !== 4) throw new Exception('Installer translations failed');
echo "OK: installer language follows manager session, then cultureKey\n";
