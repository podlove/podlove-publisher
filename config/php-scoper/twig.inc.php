<?php

declare(strict_types=1);

use Isolated\Symfony\Component\Finder\Finder;

return [
    // By default when running php-scoper add-prefix, it will prefix all relevant code found in the current working
    // directory. You can however define which files should be scoped by defining a collection of Finders in the
    // following configuration key.
    //
    // For more see: https://github.com/humbug/php-scoper#finders-and-paths
    'finders' => [
        Finder::create()->files()->in('vendor/twig/*')->name(['*.php', 'LICENSE', 'composer.json']),
    ],

    'patchers' => [
        function (string $filePath, string $prefix, string $content): string {
            // Twig 3.14.2 backports of twigphp/Twig@50a075f4 (CVE-2026-156285) and
            // twigphp/Twig@e257fe2d (CVE-2026-156286). Embedded modules are parsed separately,
            // and macros and blocks are visited outside their original autoescape scope.
            $patch = static function (string $before, string $after) use (&$content, $filePath): void {
                $content = str_replace($before, $after, $content, $count);
                if (1 !== $count) {
                    throw new RuntimeException("Expected one Twig autoescape match in {$filePath}: {$before}");
                }
            };

            if ('Parser.php' === basename($filePath)) {
                // Parser::parse already saves and restores parser properties across nested parses.
                $patch('private $stack = [];', <<<'PHP'
                    private $stack = [];
                        private array $autoescapeStack = [];

                        public function pushAutoescapeStrategy($strategy): void
                        {
                            $this->autoescapeStack[] = $strategy;
                        }

                        public function popAutoescapeStrategy(): void
                        {
                            array_pop($this->autoescapeStack);
                        }
                    PHP);
                $patch('$this->stream = $stream;', <<<'PHP'
                    if ($stream !== $this->stream) {
                                $this->autoescapeStack = [];
                            }
                            $this->stream = $stream;
                    PHP);
                foreach ([
                    '$traverser = new NodeTraverser(' => '$node',
                    '$this->blocks[$name] = new BodyNode(' => '$value',
                    '$this->macros[$name] = $node;' => '$node',
                ] as $anchor => $variable) {
                    $patch($anchor, sprintf(<<<'PHP'
                        if ($this->autoescapeStack) {
                                    %s->setAttribute('autoescape', end($this->autoescapeStack));
                                }
                                %s
                        PHP, $variable, $anchor));
                }
            }

            if ('AutoEscapeTokenParser.php' === basename($filePath)) {
                $patch('$body = $this->parser->subparse([$this, \'decideBlockEnd\'], \true);', <<<'PHP'
                    $this->parser->pushAutoescapeStrategy($value);
                            try {
                                $body = $this->parser->subparse([$this, 'decideBlockEnd'], \true);
                            } finally {
                                $this->parser->popAutoescapeStrategy();
                            }
                    PHP);
            }

            if ('EscaperNodeVisitor.php' === basename($filePath)) {
                $moduleImport = 'use '.$prefix.'\Twig\Node\ModuleNode;';
                $patch($moduleImport, 'use '.$prefix.'\Twig\Node\MacroNode;'."\n".$moduleImport);
                $patch('if ($env->hasExtension(EscaperExtension::class)', <<<'PHP'
                    $this->statusStack = $node->hasAttribute('autoescape') ? [$node->getAttribute('autoescape')] : [];
                                if ($env->hasExtension(EscaperExtension::class)
                    PHP);
                $patch('$this->statusStack[] = $this->blocks[$node->getAttribute(\'name\')] ?? $this->needEscaping();', <<<'PHP'
                    $this->statusStack[] = $this->blocks[$node->getAttribute('name')]
                                    ?? ($node->hasAttribute('autoescape') ? $node->getAttribute('autoescape') : $this->needEscaping());
                            } elseif ($node instanceof MacroNode) {
                                $this->statusStack[] = $node->hasAttribute('autoescape') ? $node->getAttribute('autoescape') : $this->needEscaping();
                    PHP);
                $patch(
                    '$node instanceof AutoEscapeNode || $node instanceof BlockNode',
                    '$node instanceof AutoEscapeNode || $node instanceof BlockNode || $node instanceof MacroNode'
                );
            }

            // suppress warnings for class_alias
            $content = preg_replace('/(\\\class_alias)/', '@${1}', $content);

            if (stristr($filePath, 'CoreExtension.php') || stristr($filePath, 'EscaperExtension.php') || stristr($filePath, 'DebugExtension.php')) {
                $pattern = '/TwigFilter\((\'[^\']+\'),\s+\'(_?twig[^\']+)\'/';
                $content = preg_replace_callback(
                    $pattern,
                    function ($matches) use ($prefix) {
                        return 'TwigFilter('.$matches[1].', \''.$prefix.'\\'.$matches[2].'\'';
                    },
                    $content
                );

                $pattern = '/TwigFunction\((\'[^\']+\'),\s+\'(twig[^\']+)\'/';
                $content = preg_replace_callback(
                    $pattern,
                    function ($matches) use ($prefix) {
                        return 'TwigFunction('.$matches[1].', \''.$prefix.'\\'.$matches[2].'\'';
                    },
                    $content
                );

                $pattern = '/TwigTest\((\'[^\']+\'),\s+\'(twig[^\']+)\'/';
                $content = preg_replace_callback(
                    $pattern,
                    function ($matches) use ($prefix) {
                        return 'TwigTest('.$matches[1].', \''.$prefix.'\\'.$matches[2].'\'';
                    },
                    $content
                );
            }

            if (stristr($filePath, 'ForNode.php')) {
                $content = str_replace(
                    ' = twig_ensure_traversable',
                    ' = '.$prefix.'\\\twig_ensure_traversable',
                    $content
                );
            }

            if (stristr($filePath, 'CaptureNode.php')) {
                $content = str_replace(
                    "'\\Twig",
                    "'".$prefix.'\\\Twig',
                    $content
                );
            }

            if (stristr($filePath, 'IncludeNode.php') || stristr($filePath, 'WithNode.php')) {
                $content = str_replace(
                    'twig_array_merge(',
                    $prefix.'\\\twig_array_merge(',
                    $content
                );
                $content = str_replace(
                    'twig_to_array(',
                    $prefix.'\\\twig_to_array(',
                    $content
                );
                $content = str_replace(
                    'twig_test_iterable(',
                    $prefix.'\\\twig_test_iterable(',
                    $content
                );
            }

            if (stristr($filePath, 'InBinary.php')) {
                $content = str_replace(
                    'twig_in_filter(',
                    $prefix.'\\\twig_in_filter(',
                    $content
                );
            }

            if (stristr($filePath, 'MethodCallExpression.php')) {
                $content = str_replace(
                    'twig_call_macro(',
                    $prefix.'\\\twig_call_macro(',
                    $content
                );
            }

            if (stristr($filePath, 'ModuleNode.php')) {
                $content = str_replace(
                    'use Twig\\',
                    'use '.$prefix.'\\\Twig\\',
                    $content
                );

                // CVE-2026-46633. Backport twigphp/Twig@e9ff55f6910832428e48a35b2e0748189ad49ae3.
                // PHP-Scoper prints the compiler call chain on a single line before invoking this patcher.
                $original = <<<'PHP'
                    ->write("throw new RuntimeError('Block ")
                    ->string($key)
                    ->raw(' is not defined in trait ')
                    ->subcompile($trait->getNode('template'))
                    ->raw(".', ")
                    PHP;
                $replacement = <<<'PHP'
                    ->write("throw new RuntimeError(sprintf('Block \"%s\" is not defined in trait \"%s\".', ")
                    ->string($key)
                    ->raw(', ')
                    ->subcompile($trait->getNode('template'))
                    ->raw('), ')
                    PHP;

                $content = str_replace(str_replace("\n", '', $original), $replacement, $content, $replacements);
                if (1 !== $replacements) {
                    throw new RuntimeException('Expected exactly one match for the Twig CVE-2026-46633 backport.');
                }
            }

            if (stristr($filePath, 'GetAttrExpression.php')) {
                $content = str_replace(
                    'twig_get_attribute',
                    $prefix.'\\\twig_get_attribute',
                    $content
                );
            }

            return $content;
        },
    ],
];
