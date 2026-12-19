<?php
use MODX\Revolution\modManagerController;
class StaticfilesplusHomeManagerController extends modManagerController
{
    public function checkPermissions()
    {
        return (bool) $this->modx->user->get('sudo');
    }
    public function getPageTitle()
    {
        return 'StaticFilesPlus';
    }
    public function loadCustomCssJs()
    {
    }
    public function getTemplateFile()
    {
        return '';
    }
    public function process(array $scriptProperties = [])
    {
        require_once MODX_CORE_PATH
            . 'components/staticfilesplus/model/bulk.php';

        $language = $this->modx->getOption(
            'manager_language',
            $_SESSION ?? [],
            $this->modx->getOption('cultureKey', null, 'en')
        );
        $ru = strpos(strtolower((string) $language), 'ru') === 0;
        $t = $ru ? [
            'title' => 'Массовый перевод в статические файлы',
            'warning' => 'Перед запуском создайте резервные копии базы '
                . 'данных и файлов. Проверьте работу на тестовой копии '
                . 'сайта. Операция изменяет элементы и создает файлы; '
                . 'автоматической отмены нет.',
            'info' => 'Выберите типы. Уже статические элементы и плагин '
                . 'StaticFilesPlus пропускаются, существующие файлы не '
                . 'перезаписываются. За один запуск переводится до 1000 '
                . 'элементов; при необходимости повторите запуск.',
            'chunks' => 'Чанки',
            'templates' => 'Шаблоны',
            'snippets' => 'Сниппеты',
            'plugins' => 'Плагины',
            'choose' => 'Выберите типы элементов',
            'choose_hint' => 'Отметьте элементы, которые нужно перевести в файлы.',
            'backup_title' => 'Сначала сделайте резервную копию',
            'how_title' => 'Как работает перевод',
            'chunks_hint' => 'Фрагменты разметки · .tpl',
            'templates_hint' => 'Шаблоны страниц · .tpl',
            'snippets_hint' => 'PHP-код сниппетов · .php',
            'plugins_hint' => 'Плагины событий · .php',
            'submit' => 'Перевести выбранные элементы',
            'confirm' => 'Созданы резервные копии? Начать перевод выбранных элементов?',
            'bad' => 'Недействительный запрос или токен. Обновите страницу.',
            'none' => 'Выберите хотя бы один тип.',
            'results' => 'Результат',
            'converted' => 'Переведено',
            'skipped' => 'Пропущено',
            'errors' => 'Ошибки и конфликты',
            'limit' => 'Достигнут лимит 1000 элементов. '
                . 'Запустите еще раз для оставшихся элементов.',
            'cache' => 'После проверки результата очистите кеш MODX вручную.',
        ] : [
            'title' => 'Bulk conversion to static files',
            'warning' => 'Back up your database and files first. '
                . 'Test on a staging copy. This changes elements and '
                . 'creates files; there is no automatic undo.',
            'info' => 'Select types. Existing static elements and the '
                . 'StaticFilesPlus plugin are skipped; existing files are '
                . 'never overwritten. Up to 1000 elements are converted '
                . 'per run; repeat if needed.',
            'chunks' => 'Chunks',
            'templates' => 'Templates',
            'snippets' => 'Snippets',
            'plugins' => 'Plugins',
            'choose' => 'Choose element types',
            'choose_hint' => 'Select the elements you want to convert to files.',
            'backup_title' => 'Back up your site first',
            'how_title' => 'How conversion works',
            'chunks_hint' => 'Markup fragments · .tpl',
            'templates_hint' => 'Page templates · .tpl',
            'snippets_hint' => 'Snippet PHP code · .php',
            'plugins_hint' => 'Event plugins · .php',
            'submit' => 'Convert selected elements',
            'confirm' => 'Have you backed up your site? Start conversion?',
            'bad' => 'Invalid request or token. Reload the page.',
            'none' => 'Select at least one type.',
            'results' => 'Results',
            'converted' => 'Converted',
            'skipped' => 'Skipped',
            'errors' => 'Errors and conflicts',
            'limit' => 'The limit of 1000 conversions was reached. '
                . 'Run again for remaining elements.',
            'cache' => 'Check the results and clear the MODX cache manually.',
        ];
        $h = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $out = <<<'CSS'
<style>
.sfp-page {
    box-sizing: border-box;
    max-width: 1040px;
    padding: 28px 28px 56px;
    color: #263542;
    font: 14px/1.5 Arial, sans-serif;
}

.sfp-page * {
    box-sizing: border-box;
}

.sfp-page h2,
.sfp-page h3,
.sfp-page p {
    margin: 0;
}

.sfp-page .sfp-eyebrow {
    color: #547687;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.sfp-page h2 {
    font-size: 27px;
    line-height: 1.22;
    color: #24343d;
    font-weight: 600;
    margin-bottom: 20px;
}

.sfp-page .sfp-panel {
    background: #fff;
    border: 1px solid #dce5e8;
    border-radius: 10px;
    box-shadow: 0 3px 14px rgba(31, 58, 71, .05);
    margin-bottom: 18px;
}

.sfp-page .sfp-notice {
    display: flex;
    gap: 14px;
    padding: 19px 21px;
    background: #fffaf1;
    border: 1px solid #f1dfb9;
    border-radius: 9px;
    margin-bottom: 18px;
    color: #665333;
}

.sfp-page .sfp-notice-icon {
    flex: 0 0 27px;
    height: 27px;
    text-align: center;
    line-height: 27px;
    border-radius: 50%;
    font-weight: bold;
    background: #f3d9a0;
    color: #725014;
}

.sfp-page .sfp-notice h3,
.sfp-page .sfp-intro h3 {
    font-size: 14px;
    color: inherit;
    margin: 0 0 4px;
    font-weight: 700;
}

.sfp-page .sfp-notice p,
.sfp-page .sfp-intro p {
    line-height: 1.55;
}

.sfp-page .sfp-intro {
    padding: 19px 21px;
    color: #50636e;
    border-left: 4px solid #77a7ad;
}

.sfp-page .sfp-form {
    padding: 24px;
}

.sfp-page .sfp-form h3 {
    font-size: 17px;
    color: #263a44;
    margin-bottom: 3px;
}

.sfp-page .sfp-hint {
    color: #687c86;
    margin-bottom: 17px;
    font-size: 13px;
}

.sfp-page .sfp-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 22px;
}

.sfp-page .sfp-option {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 15px;
    border: 1px solid #dce6e8;
    border-radius: 8px;
    cursor: pointer;
    background: #fff;
    transition: border-color .15s, background .15s;
}

.sfp-page .sfp-option:hover {
    background: #f6fbfa;
    border-color: #8ab6b4;
}

.sfp-page .sfp-option:focus-within {
    outline: 2px solid #539f9a;
    outline-offset: 2px;
}

.sfp-page .sfp-option input {
    width: 17px;
    height: 17px;
    flex: none;
    margin: 0;
    accent-color: #348e7c;
    cursor: pointer;
}

.sfp-page .sfp-option strong {
    display: block;
    color: #30464f;
    font-size: 14px;
}

.sfp-page .sfp-option small {
    display: block;
    color: #7b8b92;
    font-size: 12px;
    margin-top: 1px;
}

.sfp-page .sfp-actions {
    border-top: 1px solid #edf1f2;
    padding-top: 19px;
}

.sfp-page .sfp-button {
    display: inline-block;
    border: 0;
    border-radius: 6px;
    background: #398e7d;
    color: #fff;
    font-size: 14px;
    line-height: 20px;
    font-weight: 700;
    padding: 11px 19px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(30, 90, 78, .16);
}

.sfp-page .sfp-button:hover {
    background: #2f786b;
}

.sfp-page .sfp-button:focus-visible {
    outline: 3px solid #9ad4c8;
    outline-offset: 2px;
}

.sfp-page .sfp-result {
    padding: 21px 24px;
}

.sfp-page .sfp-result h3 {
    font-size: 17px;
    color: #263a44;
    margin-bottom: 11px;
}

.sfp-page .sfp-result p {
    margin: 8px 0;
    color: #536a74;
}

.sfp-page .sfp-result pre {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    background: #f5f8f9;
    border: 1px solid #e0e8eb;
    border-radius: 6px;
    padding: 12px;
    color: #8a4e3e;
}

.sfp-page .sfp-alert {
    padding: 13px 16px;
    border-radius: 7px;
    background: #fff2ef;
    color: #a63d2f;
    border: 1px solid #f0c8bf;
    margin-bottom: 18px;
}

@media (max-width: 640px) {
    .sfp-page {
        padding: 20px 14px 40px;
    }

    .sfp-page h2 {
        font-size: 22px;
    }

    .sfp-page .sfp-grid {
        grid-template-columns: 1fr;
    }

    .sfp-page .sfp-form {
        padding: 18px;
    }

    .sfp-page .sfp-button {
        width: 100%;
        text-align: center;
    }
}
</style>
CSS;

        $out .= '<div class="sfp-page">';
        $out .= '<div class="sfp-eyebrow">StaticFilesPlus</div>';
        $out .= '<h2>' . $h($t['title']) . '</h2>';

        $out .= '<div class="sfp-notice">';
        $out .= '<span class="sfp-notice-icon" aria-hidden="true">!</span>';
        $out .= '<div>';
        $out .= '<h3>' . $h($t['backup_title']) . '</h3>';
        $out .= '<p>' . $h($t['warning']) . '</p>';
        $out .= '</div></div>';

        $out .= '<div class="sfp-panel sfp-intro">';
        $out .= '<h3>' . $h($t['how_title']) . '</h3>';
        $out .= '<p>' . $h($t['info']) . '</p>';
        $out .= '</div>';

        if (empty($_SESSION['staticfilesplus_csrf'])) {
            $_SESSION['staticfilesplus_csrf'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = isset($_POST['sfp_token'])
                && is_string($_POST['sfp_token'])
                ? $_POST['sfp_token']
                : '';

            if (!hash_equals($_SESSION['staticfilesplus_csrf'], $token)) {
                $out .= '<div class="sfp-alert" role="alert">'
                    . $h($t['bad'])
                    . '</div>';
            } else {
                $_SESSION['staticfilesplus_csrf'] = bin2hex(random_bytes(32));

                $selected = isset($_POST['types'])
                    && is_array($_POST['types'])
                    ? array_intersect(
                        array_keys(StaticFilesPlusBulk::TYPES),
                        $_POST['types']
                    )
                    : [];

                if (!$selected) {
                    $out .= '<div class="sfp-alert" role="alert">'
                        . $h($t['none'])
                        . '</div>';
                } else {
                    $service = new StaticFilesPlusBulk($this->modx);

                    $counts = [
                        'converted' => 0,
                        'skipped' => 0,
                        'errors' => 0,
                    ];

                    $messages = [];
                    $attempts = 0;
                    $limited = false;

                    foreach ($selected as $type) {
                        $class = StaticFilesPlusBulk::TYPES[$type][0];

                        foreach ($this->modx->getIterator($class) as $element) {
                            if (
                                $element->get('static')
                                || (
                                    $type === 'plugins'
                                    && $element->get('name') === 'StaticFilesPlus'
                                )
                            ) {
                                $counts['skipped']++;
                                continue;
                            }

                            if ($attempts >= 1000) {
                                $limited = true;
                                break 2;
                            }

                            $result = $service->convert($element, $type);

                            if ($result === 'converted') {
                                $counts['converted']++;
                                $attempts++;
                            } elseif (
                                $result === 'already_static'
                                || $result === 'self'
                            ) {
                                $counts['skipped']++;
                            } else {
                                $counts['errors']++;

                                if (count($messages) < 100) {
                                    $nameField = $type === 'templates'
                                        ? 'templatename'
                                        : 'name';

                                    $messages[] = $type
                                        . ' #'
                                        . $element->get('id')
                                        . ' '
                                        . $element->get($nameField)
                                        . ': '
                                        . $result;
                                }
                            }
                        }
                    }

                    $out .= '<section class="sfp-panel sfp-result" '
                        . 'aria-live="polite">';

                    $out .= '<h3>' . $h($t['results']) . '</h3>';

                    $out .= '<p>'
                        . $h($t['converted']) . ': ' . $counts['converted']
                        . '; '
                        . $h($t['skipped']) . ': ' . $counts['skipped']
                        . '; '
                        . $h($t['errors']) . ': ' . $counts['errors']
                        . '</p>';

                    if ($limited) {
                        $out .= '<p>' . $h($t['limit']) . '</p>';
                    }

                    if ($messages) {
                        $out .= '<pre>'
                            . $h(implode("\n", $messages))
                            . '</pre>';
                    }

                    $out .= '<p>' . $h($t['cache']) . '</p>';
                    $out .= '</section>';
                }
            }
        }

        $confirm = $h(
            json_encode(
                $t['confirm'],
                JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT
            )
        );

        $out .= '<form class="sfp-panel sfp-form" method="post" '
            . 'onsubmit="return confirm(' . $confirm . ')">';

        $out .= '<input type="hidden" name="sfp_token" value="'
            . $h($_SESSION['staticfilesplus_csrf'])
            . '">';

        $out .= '<h3>' . $h($t['choose']) . '</h3>';
        $out .= '<p class="sfp-hint">' . $h($t['choose_hint']) . '</p>';
        $out .= '<div class="sfp-grid">';

        foreach (StaticFilesPlusBulk::TYPES as $type => $_) {
            $out .= '<label class="sfp-option">';
            $out .= '<input type="checkbox" name="types[]" value="'
                . $h($type)
                . '">';
            $out .= '<span><strong>' . $h($t[$type]) . '</strong>';
            $out .= '<small>' . $h($t[$type . '_hint']) . '</small></span>';
            $out .= '</label>';
        }

        $out .= '</div>';
        $out .= '<div class="sfp-actions">';
        $out .= '<button type="submit" class="sfp-button">'
            . $h($t['submit'])
            . '</button>';
        $out .= '</div></form></div>';

        return $out;
    }
}
