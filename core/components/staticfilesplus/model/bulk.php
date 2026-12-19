<?php
/**
 * Conservative one-way conversion.
 * Existing static elements/files are never overwritten.
 */
class StaticFilesPlusBulk
{
    const TYPES = [
        'chunks' => [\MODX\Revolution\modChunk::class, 'tpl'],
        'templates' => [\MODX\Revolution\modTemplate::class, 'tpl'],
        'snippets' => [\MODX\Revolution\modSnippet::class, 'php'],
        'plugins' => [\MODX\Revolution\modPlugin::class, 'php'],
    ];
    private $modx;
    public function __construct($modx)
    {
        $this->modx = $modx;
    }
    /**
     * Transliterate Russian element names.
     * Existing Latin-only names remain unchanged.
     */
    private function fileName($name)
    {
        if (!preg_match('/[А-Яа-яЁё]/u', $name)) {
            return $name;
        }
        $map = [
            'А' => 'a', 'Б' => 'b', 'В' => 'v', 'Г' => 'g',
            'Д' => 'd', 'Е' => 'e', 'Ё' => 'yo', 'Ж' => 'zh',
            'З' => 'z', 'И' => 'i', 'Й' => 'y', 'К' => 'k',
            'Л' => 'l', 'М' => 'm', 'Н' => 'n', 'О' => 'o',
            'П' => 'p', 'Р' => 'r', 'С' => 's', 'Т' => 't',
            'У' => 'u', 'Ф' => 'f', 'Х' => 'h', 'Ц' => 'ts',
            'Ч' => 'ch', 'Ш' => 'sh', 'Щ' => 'sch', 'Ъ' => '',
            'Ы' => 'i', 'Ь' => '', 'Э' => 'e', 'Ю' => 'yu',
            'Я' => 'ya',
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g',
            'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh',
            'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k',
            'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
            'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
            'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts',
            'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '',
            'ы' => 'i', 'ь' => '', 'э' => 'e', 'ю' => 'yu',
            'я' => 'ya',
        ];

        return strtolower(strtr($name, $map));
    }
    public function convert($element, $type, $save = true)
    {
        if (!isset(self::TYPES[$type])) {
            return 'invalid_type';
        }
        if ($element->get('static')) {
            return 'already_static';
        }
        if (
            $type === 'plugins'
            && $element->get('name') === 'StaticFilesPlus'
        ) {
            return 'self';
        }
        $name = (string) $element->get(
            $type === 'templates' ? 'templatename' : 'name'
        );
        if (
            $name === ''
            || $name === '.'
            || $name === '..'
            || preg_match('~[\\\\/\x00-\x1f<>:"|?*]~u', $name)
        ) {
            return 'unsafe_name';
        }
        $name = $this->fileName($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return 'unsafe_name';
        }
        $base = (string) $this->modx->getOption(
            'pdotools_elements_path',
            null,
            ''
        );
        if ($base === '') {
            $base = MODX_CORE_PATH . 'elements/';
        } elseif (!preg_match('~^(?:/|[A-Za-z]:[\\\\/])~', $base)) {
            $base = MODX_BASE_PATH . $base;
        }
        if (
            !is_dir($base)
            && !@mkdir($base, 0750, true)
            && !is_dir($base)
        ) {
            return 'mkdir_failed';
        }
        $base = realpath($base);
        if ($base === false) {
            return 'mkdir_failed';
        }
        $parts = [$type];
        $ids = [];
        $categories = [];
        $id = (int) $element->get('category');
        while ($id > 0) {
            if (isset($ids[$id]) || count($ids) >= 50) {
                return 'category_cycle';
            }
            $ids[$id] = true;
            $category = $this->modx->getObject(
                \MODX\Revolution\modCategory::class,
                $id
            );
            if (!$category) {
                return 'category_missing';
            }
            $segment = strtolower(
                str_replace(
                    [' ', '-'],
                    '_',
                    $this->modx->filterPathSegment(
                        (string) $category->get('category')
                    )
                )
            );
            if (
                $segment === ''
                || $segment === '.'
                || $segment === '..'
                || preg_match('~[\\\\/\x00-\x1f]~', $segment)
            ) {
                return 'unsafe_category';
            }
            array_unshift($categories, $segment);
            $id = (int) $category->get('parent');
        }
        $parts = array_merge($parts, $categories);
        $dir = $base;
        foreach ($parts as $part) {
            $dir .= DIRECTORY_SEPARATOR . $part;
            if (is_link($dir)) {
                return 'unsafe_directory';
            }
            if (
                !is_dir($dir)
                && !@mkdir($dir, 0750)
                && !is_dir($dir)
            ) {
                return 'mkdir_failed';
            }
            $real = realpath($dir);
            if (
                $real === false
                || strpos(
                    $real . DIRECTORY_SEPARATOR,
                    $base . DIRECTORY_SEPARATOR
                ) !== 0
            ) {
                return 'unsafe_directory';
            }
            $dir = $real;
        }
        $path = $dir
            . DIRECTORY_SEPARATOR
            . $name
            . '.'
            . self::TYPES[$type][1];
        // Exclusive creation: never overwrite an existing file.
        $file = @fopen($path, 'x');
        if (!$file) {
            return file_exists($path) || is_link($path)
                ? 'file_exists'
                : 'write_failed';
        }
        $content = (string) $element->get('content');
        if (self::TYPES[$type][1] === 'php') {
            $content = "<?php\n" . $content;
        }
        $length = strlen($content);
        $written = 0;
        while ($written < $length) {
            $n = fwrite($file, substr($content, $written));
            if ($n === false || $n === 0) {
                break;
            }
            $written += $n;
        }
        $closed = fclose($file);
        if ($written !== $length || !$closed) {
            @unlink($path);
            return 'write_failed';
        }
        // Source 0 uses an absolute filename.
        $element->set('source', 0);
        $element->set('static_file', $path);
        $element->set('static', 1);
        if (!$save) {
            return 'converted';
        }
        try {
            if (!$element->save()) {
                return 'save_uncertain';
            }
        } catch (Throwable $e) {
            $this->modx->log(1, 'StaticFilesPlus: ' . $e->getMessage());
            return 'save_uncertain';
        }
        return 'converted';
    }
}
