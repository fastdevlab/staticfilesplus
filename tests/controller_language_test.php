<?php
namespace MODX\Revolution {
    abstract class modManagerController { public $modx; }
}
namespace {
    define('MODX_CORE_PATH', dirname(__DIR__) . '/core/');
    class FakeModxLang {
        public $culture = 'en';
        function getOption($key, $opts, $default) {
            if (is_array($opts) && array_key_exists($key, $opts)) return $opts[$key];
            return $key === 'cultureKey' ? $this->culture : $default;
        }
    }
    require dirname(__DIR__) . '/core/components/staticfilesplus/controllers/home.class.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $controller = new \StaticfilesplusHomeManagerController();
    $controller->modx = new FakeModxLang();
    $_SESSION = ['manager_language' => 'ru'];
    $ru = $controller->process();
    $_SESSION = ['manager_language' => 'en'];
    $controller->modx->culture = 'ru';
    $en = $controller->process();
    $_SESSION = [];
    $fallback = $controller->process();
    if (strpos($ru, 'Массовый перевод') === false || strpos($en, 'Bulk conversion') === false || strpos($fallback, 'Массовый перевод') === false) throw new \Exception('Controller locale failed');
    echo "OK: controller language follows manager session, then cultureKey\n";
}
