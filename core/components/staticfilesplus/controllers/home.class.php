<?php
use MODX\Revolution\modManagerController;

class StaticfilesplusHomeManagerController extends modManagerController
{
    public function checkPermissions() { return (bool) $this->modx->user->get('sudo'); }
    public function getPageTitle() { return 'StaticFilesPlus'; }
    public function loadCustomCssJs() {}
    public function getTemplateFile() { return ''; }
    public function process(array $scriptProperties = [])
    {
        require_once MODX_CORE_PATH . 'components/staticfilesplus/model/bulk.php';
        $ru = strpos(strtolower((string)$this->modx->getOption('manager_language', $_SESSION ?? [], $this->modx->getOption('cultureKey', null, 'en'))), 'ru') === 0;
        $t = $ru ? [
            'title'=>'Массовый перевод в статические файлы',
            'warning'=>'Перед запуском создайте резервные копии базы данных и файлов. Проверьте работу на тестовой копии сайта. Операция изменяет элементы и создаёт файлы; автоматической отмены нет.',
            'info'=>'Выберите типы. Уже статические элементы и плагин StaticFilesPlus пропускаются; существующие файлы не перезаписываются. За один запуск обрабатывается до 1000 успешно переведённых элементов; при необходимости повторите запуск.',
            'chunks'=>'Чанки', 'templates'=>'Шаблоны', 'snippets'=>'Сниппеты', 'plugins'=>'Плагины',
            'submit'=>'Перевести выбранные элементы', 'confirm'=>'Созданы резервные копии? Начать перевод выбранных элементов?',
            'bad'=>'Недействительный запрос или токен. Обновите страницу.', 'none'=>'Выберите хотя бы один тип.',
            'results'=>'Результат', 'converted'=>'Переведено', 'skipped'=>'Пропущено', 'errors'=>'Ошибки и конфликты',
            'limit'=>'Достигнут лимит 1000 элементов. Запустите ещё раз для оставшихся элементов.',
            'cache'=>'После проверки результата очистите кеш MODX вручную.',
        ] : [
            'title'=>'Bulk conversion to static files',
            'warning'=>'Back up your database and files first. Test on a staging copy. This changes elements and creates files; there is no automatic undo.',
            'info'=>'Select types. Existing static elements and the StaticFilesPlus plugin are skipped; existing files are never overwritten. Up to 1000 elements are converted per run; repeat if needed.',
            'chunks'=>'Chunks', 'templates'=>'Templates', 'snippets'=>'Snippets', 'plugins'=>'Plugins',
            'submit'=>'Convert selected elements', 'confirm'=>'Have you backed up your site? Start conversion?',
            'bad'=>'Invalid request or token. Reload the page.', 'none'=>'Select at least one type.',
            'results'=>'Results', 'converted'=>'Converted', 'skipped'=>'Skipped', 'errors'=>'Errors and conflicts',
            'limit'=>'The limit of 1000 conversions was reached. Run again for remaining elements.',
            'cache'=>'Check the results and clear the MODX cache manually.',
        ];
        $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
        $out = '<div class="container" style="padding:20px;max-width:1000px"><h2>' . $h($t['title']) . '</h2><p><strong>' . $h($t['warning']) . '</strong></p><p>' . $h($t['info']) . '</p>';
        if (empty($_SESSION['staticfilesplus_csrf'])) $_SESSION['staticfilesplus_csrf'] = bin2hex(random_bytes(32));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = isset($_POST['sfp_token']) && is_string($_POST['sfp_token']) ? $_POST['sfp_token'] : '';
            if (!hash_equals($_SESSION['staticfilesplus_csrf'], $token)) {
                $out .= '<p>' . $h($t['bad']) . '</p>';
            } else {
                $_SESSION['staticfilesplus_csrf'] = bin2hex(random_bytes(32));
                $selected = isset($_POST['types']) && is_array($_POST['types']) ? array_intersect(array_keys(StaticFilesPlusBulk::TYPES), $_POST['types']) : [];
                if (!$selected) $out .= '<p>' . $h($t['none']) . '</p>';
                else {
                    $service = new StaticFilesPlusBulk($this->modx); $counts = ['converted'=>0,'skipped'=>0,'errors'=>0]; $messages = []; $attempts = 0; $limited = false;
                    foreach ($selected as $type) {
                        foreach ($this->modx->getIterator(StaticFilesPlusBulk::TYPES[$type][0]) as $element) {
                            if ($element->get('static') || ($type === 'plugins' && $element->get('name') === 'StaticFilesPlus')) { $counts['skipped']++; continue; }
                            if ($attempts >= 1000) { $limited = true; break 2; }
                            $result = $service->convert($element, $type);
                            if ($result === 'converted') { $counts['converted']++; $attempts++; }
                            elseif ($result === 'already_static' || $result === 'self') $counts['skipped']++;
                            else { $counts['errors']++; if (count($messages) < 100) $messages[] = $type . ' #' . $element->get('id') . ' ' . $element->get($type === 'templates' ? 'templatename' : 'name') . ': ' . $result; }
                        }
                    }
                    $out .= '<h3>' . $h($t['results']) . '</h3><p>' . $h($t['converted']) . ': ' . $counts['converted'] . '; ' . $h($t['skipped']) . ': ' . $counts['skipped'] . '; ' . $h($t['errors']) . ': ' . $counts['errors'] . '</p>';
                    if ($limited) $out .= '<p>' . $h($t['limit']) . '</p>';
                    if ($messages) $out .= '<pre style="white-space:pre-wrap">' . $h(implode("\n", $messages)) . '</pre>';
                    $out .= '<p>' . $h($t['cache']) . '</p>';
                }
            }
        }
        $out .= '<form method="post" onsubmit="return confirm(' . $h(json_encode($t['confirm'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) . ')"><input type="hidden" name="sfp_token" value="' . $h($_SESSION['staticfilesplus_csrf']) . '">';
        foreach (StaticFilesPlusBulk::TYPES as $type => $_) $out .= '<p><label><input type="checkbox" name="types[]" value="' . $h($type) . '"> ' . $h($t[$type]) . '</label></p>';
        return $out . '<button type="submit" class="primary-button">' . $h($t['submit']) . '</button></form></div>';
    }
}
