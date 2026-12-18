<?php
/** StaticFilesPlus: convert a non-static element on its first manager save. */
$eventTypes = [
    'OnBeforeChunkFormSave' => ['chunks', isset($chunk) ? $chunk : null],
    'OnBeforeTempFormSave' => ['templates', isset($template) ? $template : null],
    'OnBeforeSnipFormSave' => ['snippets', isset($snippet) ? $snippet : null],
    'OnBeforePluginFormSave' => ['plugins', isset($plugin) ? $plugin : null],
];
$name = $modx->event->name;
if (!isset($eventTypes[$name]) || !$eventTypes[$name][1]) return;
$element = $eventTypes[$name][1];
if ($element->get('static')) return;
$serviceFile = MODX_CORE_PATH . 'components/staticfilesplus/model/bulk.php';
if (!is_file($serviceFile)) {
    $modx->log(1, 'StaticFilesPlus: converter is missing.');
    return;
}
require_once $serviceFile;
$result = (new StaticFilesPlusBulk($modx))->convert($element, $eventTypes[$name][0], false);
if ($result !== 'converted' && $result !== 'self') {
    $modx->log(1, 'StaticFilesPlus: conversion skipped (' . $result . ').');
}
