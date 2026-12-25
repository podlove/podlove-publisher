#!/usr/bin/env php
<?php

use PodlovePublisher_Vendor\Twig;

$classmap_path = __DIR__.'/../dist/vendor/composer/autoload_classmap.php';

if (!is_file($classmap_path)) {
    fwrite(STDERR, "Composer classmap not found: {$classmap_path}\n");
    exit(1);
}

$classmap = require $classmap_path;
$missing_files = [];

foreach ($classmap as $class_name => $class_file) {
    if (!is_file($class_file)) {
        $missing_files[$class_name] = $class_file;
    }
}

if ($missing_files) {
    foreach ($missing_files as $class_name => $class_file) {
        fwrite(STDERR, "Missing autoload file for {$class_name}: {$class_file}\n");
    }

    exit(1);
}

printf("Verified %d Composer classmap entries.\n", count($classmap));

$autoload_path = __DIR__.'/../dist/vendor/autoload.php';

if (!is_file($autoload_path)) {
    fwrite(STDERR, "Composer autoloader not found: {$autoload_path}\n");
    exit(1);
}

require $autoload_path;

$loader = new Twig\Loader\ArrayLoader([
    'macro' => '{% macro hello() %}hello{% endmacro %}',
    'page' => '{% import "macro" as macro %}{{ macro.hello() }}',
    "Editor's blocks" => '{% block title %}Welcome{% endblock %}',
    'trait-import' => "{% use \"Editor's blocks\" with title as heading %}{{ block('heading') }}",
    'missing-trait-block' => "{% use \"Editor's blocks\" with missing as heading %}",
]);
$twig = new Twig\Environment($loader, ['autoescape' => false]);

try {
    $result = $twig->render('page');
} catch (Throwable $error) {
    fwrite(STDERR, "Twig distribution smoke test failed: {$error->getMessage()}\n");
    exit(1);
}

if ('hello' !== $result) {
    fwrite(STDERR, "Twig distribution smoke test returned unexpected output: {$result}\n");
    exit(1);
}

fwrite(STDOUT, "Verified Twig macro rendering.\n");

$sandboxed_twig = new Twig\Environment($loader);
$policy = new Twig\Sandbox\SecurityPolicy(['use', 'block'], [], [], [], ['block']);
$sandboxed_twig->addExtension(new Twig\Extension\SandboxExtension($policy, true));

if ('Welcome' !== $sandboxed_twig->render('trait-import')) {
    throw new RuntimeException('Twig did not render the imported block.');
}

try {
    $sandboxed_twig->render('missing-trait-block');

    throw new RuntimeException('Twig accepted a missing trait block.');
} catch (Twig\Error\RuntimeError $error) {
    if ($error->getRawMessage() !== 'Block "missing" is not defined in trait "Editor\'s blocks".') {
        throw $error;
    }
}

fwrite(STDOUT, "Verified Twig sandboxed trait rendering and error reporting.\n");

$loader->setTemplate('layout', '{% block title %}{% endblock %}');
$loader->setTemplate('escaping', <<<'TWIG'
    {% autoescape "html" -%}
        {% embed "layout" %}{% block title %}{{ text }}{% endblock %}{% endembed -%}
        {% macro label(value) %}{{ value }}{% endmacro -%}
    {% endautoescape %}{{ _self.label(text) }}
    TWIG);
if ('A&amp;BA&amp;B' !== $twig->render('escaping', ['text' => 'A&B'])) {
    throw new RuntimeException('Twig did not preserve autoescaping for embedded blocks and macros.');
}

fwrite(STDOUT, "Verified Twig autoescaping for embedded blocks and macros.\n");
