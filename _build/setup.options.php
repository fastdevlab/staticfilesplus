<?php
/** @var modX $modx @var array $options */
$lang = strtolower((string) $modx->getOption('manager_language', $_SESSION ?? [], $modx->getOption('cultureKey', null, 'en')));
$ru = strpos($lang, 'ru') === 0;
$t = $ru ? [
    'error' => 'Для работы пакета требуется PHP 8.0 или новее. Текущая версия: ',
    'title' => 'Выберите события для отслеживания:',
    'description' => 'Плагин будет создавать файлы только для выбранных элементов.',
    'chunks' => 'Чанки', 'templates' => 'Шаблоны', 'snippets' => 'Сниппеты', 'plugins' => 'Плагины',
] : [
    'error' => 'This package requires PHP 8.0 or later. Current version: ',
    'title' => 'Select events to monitor:',
    'description' => 'The plugin will create files only for the selected elements.',
    'chunks' => 'Chunks', 'templates' => 'Templates', 'snippets' => 'Snippets', 'plugins' => 'Plugins',
];
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    return '<p>' . htmlspecialchars($t['error'] . PHP_VERSION, ENT_QUOTES, 'UTF-8') . '</p>';
}
$output = '';
switch ($options[xPDOTransport::PACKAGE_ACTION]) {
    case xPDOTransport::ACTION_INSTALL:
    case xPDOTransport::ACTION_UPGRADE:
        $events = [
            'OnBeforeChunkFormSave' => 'chunks',
            'OnBeforeTempFormSave' => 'templates',
            'OnBeforeSnipFormSave' => 'snippets',
            'OnBeforePluginFormSave' => 'plugins',
        ];
        $output = '<h3>' . $t['title'] . '</h3><p>' . $t['description'] . '</p><div style="margin-top:10px">';
        foreach ($events as $event => $label) {
            $output .= '<label><input type="checkbox" name="events[]" value="' . $event . '" checked> '
                . $t[$label] . ' (' . $event . ')</label><br>';
        }
        $output .= '</div>';
        break;
}
return $output;
