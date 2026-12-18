<?php
// Find an installed MODX core. A local build.config.php is optional and may
// define MODX_CORE_PATH for installations with a relocated core.
@set_time_limit(0);
error_reporting(E_ALL);
ini_set('display_errors', '1');
$localConfig = __DIR__ . '/build.config.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}
if (!defined('MODX_CORE_PATH')) {
    $core = getenv('MODX_CORE_PATH');
    if ($core !== false && trim($core) !== '') {
        $core = rtrim($core, '/\\');
        if (!is_file($core . '/config/config.inc.php')) {
            fwrite(STDERR, "MODX_CORE_PATH does not contain config/config.inc.php: {$core}\n");
            exit(1);
        }
    } else {
        $core = null;
        $dir = __DIR__;
        do {
            $candidate = $dir . '/core';
            if (is_file($candidate . '/config/config.inc.php')) {
                $core = $candidate;
                break;
            }
            $parent = dirname($dir);
            if ($parent === $dir) break;
            $dir = $parent;
        } while (true);
    }
    if (!$core) {
        fwrite(STDERR, "MODX core not found. Place the extra under the MODX root, set the MODX_CORE_PATH environment variable, or define MODX_CORE_PATH in _build/build.config.php.\n");
        exit(1);
    }
    define('MODX_CORE_PATH', rtrim($core, '/\\') . '/');
}
$bootstrap = rtrim(MODX_CORE_PATH, '/\\') . '/model/modx/modx.class.php';
if (!is_file($bootstrap)) {
    fwrite(STDERR, "MODX bootstrap not found: {$bootstrap}\n");
    exit(1);
}
require_once $bootstrap;

$modx = new modX();
$modx->initialize('mgr');
$modx->setLogLevel(modX::LOG_LEVEL_INFO);
$modx->setLogTarget('ECHO');

$modx->loadClass('transport.modPackageBuilder', '', false, true);

// Если класс не найден в глобальной области, используем полный путь MODX 3
if (!class_exists('modPackageBuilder')) {
    /** @var \MODX\Revolution\Transport\modPackageBuilder $builder */
    $builder = new \MODX\Revolution\Transport\modPackageBuilder($modx);
} else {
    $builder = new modPackageBuilder($modx);
}

// Имя пакета
$builder->createPackage('StaticFilesPlus', '1.0.1', 'pl');
$builder->registerNamespace('staticfilesplus', false, true, '{core_path}components/staticfilesplus/');

// 1. Создаем объект Плагина
$plugin = $modx->newObject('modPlugin');
$plugin->set('id', 1);
$plugin->set('name', 'StaticFilesPlus');
$plugin->set('description', 'Automatically creates static files for Elements organized by categories.');
$plugin->set('plugincode', file_get_contents(dirname(dirname(__FILE__)) . '/core/components/staticfilesplus/elements/plugins/staticfilesplus.php'));
$plugin->set('category', 0);

// ВАЖНО: Мы НЕ добавляем $plugin->addMany($events) здесь, 
// так как события будут добавлены резолвером динамически!

// 2. Создаем Vehicle для Плагина
$attr = [
    xPDOTransport::UNIQUE_KEY => 'name',
    xPDOTransport::PRESERVE_KEYS => false,
    xPDOTransport::UPDATE_OBJECT => true,
    xPDOTransport::RELATED_OBJECTS => false, // false, так как события мы не тянем
];
$vehicle = $builder->createVehicle($plugin, $attr);

// 3. Прикрепляем файлы (код плагина, лицензии)
$vehicle->resolve('file', [
    'source' => dirname(dirname(__FILE__)) . '/core/components/staticfilesplus/',
    'target' => "return MODX_CORE_PATH . 'components/';",
]);

// 4. Прикрепляем наш PHP Резолвер (который обработает чекбоксы)
$vehicle->resolve('php', [
    'source' => dirname(__FILE__) . '/resolvers/resolve.setup.php',
]);

$builder->putVehicle($vehicle);

// Manager menu for the bulk converter. The controller additionally requires sudo.
$menu = $modx->newObject('modMenu');
$menu->fromArray([
    'text' => 'StaticFilesPlus',
    'parent' => 'components',
    'action' => 'home',
    'namespace' => 'staticfilesplus',
    'description' => '',
    'menuindex' => 0,
], '', true, true);
$menuVehicle = $builder->createVehicle($menu, [
    xPDOTransport::UNIQUE_KEY => 'text',
    xPDOTransport::PRESERVE_KEYS => true,
    xPDOTransport::UPDATE_OBJECT => true,
]);
$builder->putVehicle($menuVehicle);

// 5. Добавляем Setup Options (форма с чекбоксами)
$builder->setPackageAttributes([
    'license' => file_get_contents(dirname(dirname(__FILE__)) . '/core/components/staticfilesplus/docs/license.txt'),
    'readme' => file_get_contents(dirname(dirname(__FILE__)) . '/core/components/staticfilesplus/docs/readme.txt'),
    'changelog' => file_get_contents(dirname(dirname(__FILE__)) . '/core/components/staticfilesplus/docs/changelog.txt'),
    'setup-options' => [
        'source' => dirname(__FILE__) . '/setup.options.php',
    ],
]);

if (!$builder->pack()) {
    fwrite(STDERR, "Package build failed; see MODX output above.\n");
    exit(1);
}
echo "\nPackage created: " . $builder->directory . $builder->filename . "\n";
exit();
