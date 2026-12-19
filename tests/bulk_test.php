<?php
// Run: php tests/bulk_test.php
// Isolated mocks; not a replacement for MODX integration tests.

$root = sys_get_temp_dir() . '/sfp-test-' . bin2hex(random_bytes(5));

mkdir($root);

define('MODX_CORE_PATH', $root . '/core/');
define('MODX_BASE_PATH', $root . '/');

require dirname(__DIR__)
    . '/core/components/staticfilesplus/model/bulk.php';

class FakeModx
{
    public $categories = [];

    function getOption($key, $options = null, $default = null)
    {
        return $default;
    }

    function getObject($class, $id)
    {
        return $this->categories[$id] ?? null;
    }

    function filterPathSegment($s)
    {
        return strtolower($s);
    }

    function log($level, $s)
    {
    }
}

class FakeElement
{
    public $fields;
    public $saved = false;
    public $saveResult = true;

    function __construct($fields)
    {
        $this->fields = $fields + [
            'static' => 0,
            'category' => 0,
            'content' => '',
            'id' => 1,
        ];
    }

    function get($key)
    {
        return $this->fields[$key] ?? null;
    }

    function set($key, $value)
    {
        $this->fields[$key] = $value;
    }

    function save()
    {
        $this->saved = true;
        return $this->saveResult;
    }
}

function check($ok, $message)
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function clean($path)
{
    if (is_link($path) || is_file($path)) {
        unlink($path);
        return;
    }

    foreach (array_diff(scandir($path), ['.', '..']) as $file) {
        clean($path . '/' . $file);
    }

    rmdir($path);
}

try {
    $modx = new FakeModx();
    $service = new StaticFilesPlusBulk($modx);

    $modx->categories[1] = new FakeElement([
        'category' => 'News',
        'parent' => 0,
    ]);

    $chunk = new FakeElement([
        'name' => 'Header',
        'content' => '<h1>Hello</h1>',
        'category' => 1,
    ]);

    check(
        $service->convert($chunk, 'chunks') === 'converted',
        'chunk conversion'
    );

    check(
        $chunk->saved
        && $chunk->get('source') === 0
        && $chunk->get('static') === 1,
        'element metadata'
    );

    check(
        file_get_contents($chunk->get('static_file')) === '<h1>Hello</h1>',
        'chunk contents'
    );

    check(
        $service->convert($chunk, 'chunks') === 'already_static',
        'existing static'
    );

    $clash = new FakeElement([
        'name' => 'Header',
        'content' => 'do not overwrite',
        'category' => 1,
    ]);

    check(
        $service->convert($clash, 'chunks') === 'file_exists',
        'collision'
    );

    check(
        file_get_contents($chunk->get('static_file')) === '<h1>Hello</h1>'
        && !$clash->saved,
        'no overwrite'
    );

    $template = new FakeElement([
        'templatename' => 'Main',
        'content' => 'template',
    ]);

    check(
        $service->convert($template, 'templates') === 'converted',
        'template name field'
    );

    check(
        file_get_contents($template->get('static_file')) === 'template',
        'template contents'
    );

    $russian = new FakeElement([
        'name' => 'Новый',
        'content' => 'Пример',
    ]);

    check(
        $service->convert($russian, 'chunks', false) === 'converted',
        'transliteration for manager save'
    );

    check(
        basename($russian->get('static_file')) === 'noviy.tpl',
        'Russian filename'
    );

    $russianClash = new FakeElement([
        'name' => 'noviy',
        'content' => 'different',
    ]);

    check(
        $service->convert($russianClash, 'chunks') === 'file_exists',
        'transliterated collision'
    );

    check(
        file_get_contents($russian->get('static_file')) === 'Пример',
        'collision does not overwrite'
    );

    $russianTemplate = new FakeElement([
        'templatename' => 'Новый',
        'content' => 'Шаблон',
    ]);

    check(
        $service->convert($russianTemplate, 'templates') === 'converted',
        'bulk transliteration'
    );

    check(
        basename($russianTemplate->get('static_file')) === 'noviy.tpl',
        'template filename'
    );

    $script = new FakeElement([
        'name' => 'Hello',
        'content' => 'return 123;',
    ]);

    check(
        $service->convert($script, 'snippets') === 'converted',
        'snippet'
    );

    check(
        file_get_contents($script->get('static_file')) === "<?php\nreturn 123;",
        'script contents'
    );

    $bad = new FakeElement(['name' => '../escape']);

    check(
        $service->convert($bad, 'chunks') === 'unsafe_name',
        'traversal'
    );

    $self = new FakeElement(['name' => 'StaticFilesPlus']);

    check(
        $service->convert($self, 'plugins') === 'self',
        'self skip'
    );

    $unsaved = new FakeElement([
        'name' => 'Deferred',
        'content' => 'ok',
    ]);

    check(
        $service->convert($unsaved, 'chunks', false) === 'converted'
        && !$unsaved->saved,
        'manager deferred save'
    );

    $fail = new FakeElement(['name' => 'Uncertain']);
    $fail->saveResult = false;

    check(
        $service->convert($fail, 'chunks') === 'save_uncertain'
        && file_exists($fail->get('static_file')),
        'uncertain save retained'
    );

    $modx->categories[2] = new FakeElement([
        'category' => 'loop',
        'parent' => 2,
    ]);

    $cycle = new FakeElement([
        'name' => 'Cycle',
        'category' => 2,
    ]);

    check(
        $service->convert($cycle, 'chunks') === 'category_cycle',
        'category cycle'
    );

    echo "OK: conversion, Russian filename transliteration, collisions, "
        . "templates, PHP, traversal, deferred save, uncertain save, "
        . "category cycle\n";
} finally {
    clean($root);
}
