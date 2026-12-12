<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Mail\Template;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * Renders a mail template: the text of a subject or a body with the data of a mail.
 *
 * The template engine of the mails since 7.0.0, in place of Smarty. It knows the part of
 * Smarty's language the mails of Event Gallery ever used (Parser says which) and nothing
 * else, and that is the point: a template is edited in the back end by whoever may edit
 * templates, so what a template can do is what this class does. It reads values out of the
 * data it is given - properties of plain objects, entries of arrays - and prints them. It
 * calls no method and no function of PHP, reads no file but the templates its loader hands
 * out, and writes nothing: there is no compiled template and no cache folder.
 *
 * See source/documentation_internal/decisions/mails.md.
 */
final class Engine
{
    /** How deep templates may include and extend each other; a template which includes itself ends here. */
    private const MAX_DEPTH = 20;

    /** @var callable(string): ?string */
    private $loader;

    /** The parsed templates of the loader, by name. */
    private array $parsed = [];

    /** What the loops which run know about their entry, by the name of the entry. */
    private array $loops = [];

    /** The blocks of the templates which extend the one which is rendered, the outermost first. */
    private array $blocks = [];

    /** The template and the line which are rendered, for the message when something is wrong. */
    private string $template = '';
    private int $line = 0;

    private int $depth = 0;

    /**
     * @param callable(string): ?string $loader gives the source of a template file - the frame, a
     *        building block - by the name a template uses ('_layout.tpl'), or null when there is
     *        none. The loader decides which files a template may read.
     */
    public function __construct(callable $loader)
    {
        $this->loader = $loader;
    }

    /**
     * @param string               $source    the template
     * @param array<string, mixed> $variables what the template sees, by name ('data')
     * @throws TemplateException for a template which is not well-formed or asks for what there is not
     */
    public function render(string $source, array $variables): string
    {
        [$this->loops, $this->blocks, $this->template, $this->depth] = [[], [], '', 0];

        return $this->renderTemplate(Parser::parse($source), $variables);
    }

    /**
     * Is a template well-formed, with the templates it extends and includes? Renders nothing.
     *
     * @return string|null what is wrong, or null
     */
    public function check(string $source): ?string
    {
        try {
            $this->checkNodes(Parser::parse($source), 0);
        } catch (TemplateException $problem) {
            return $problem->getMessage();
        }

        return null;
    }

    // ---- templates --------------------------------------------------------------------------

    /**
     * A template which extends another renders that one, with its own blocks in place of the
     * blocks of the same name. What it holds outside of its blocks is run - a variable set
     * there is set for the frame - and prints nothing.
     */
    private function renderTemplate(array $nodes, array &$scope): string
    {
        $extends = null;
        foreach ($nodes as $node) {
            if ($node[0] === 'extends') {
                $extends = $node;
                break;
            }
        }
        if ($extends === null) {
            return $this->renderNodes($nodes, $scope);
        }

        $blocks = [];
        foreach ($nodes as $node) {
            if ($node[0] === 'block') {
                $blocks[$node[2]] = [$node[3], $this->template];
            } elseif ($node[0] !== 'text' && $node[0] !== 'extends') {
                $this->renderNodes([$node], $scope);
            }
        }

        $name = $this->fileName($extends[2], $scope, $extends[1]);
        [$outer, $template] = [$this->blocks, $this->template];
        // a block of a template further out wins over the block of one further in
        $this->blocks = $this->blocks + $blocks;
        try {
            return $this->renderFile($name, $scope, $extends[1]);
        } finally {
            [$this->blocks, $this->template] = [$outer, $template];
        }
    }

    private function renderFile(string $name, array &$scope, int $line): string
    {
        if ($this->depth >= self::MAX_DEPTH) {
            $this->line = $line;
            throw $this->problem('The templates include or extend each other without end (' . json_encode($name, Quoted::FLAGS) . ').');
        }
        $nodes = $this->load($name, $line);

        [$template, $this->template] = [$this->template, $name];
        $this->depth++;
        try {
            return $this->renderTemplate($nodes, $scope);
        } finally {
            $this->depth--;
            $this->template = $template;
        }
    }

    private function load(string $name, int $line): array
    {
        if (!isset($this->parsed[$name])) {
            $source = ($this->loader)($name);
            if ($source === null) {
                $this->line = $line;
                throw $this->problem('There is no template ' . json_encode($name, Quoted::FLAGS) . '.');
            }
            $this->parsed[$name] = Parser::parse($source, $name);
        }

        return $this->parsed[$name];
    }

    private function fileName(array $expression, array $scope, int $line): string
    {
        $name = Modifiers::text($this->value($expression, $scope));
        if ($name === '') {
            $this->line = $line;
            throw $this->problem('The name of the template to read is empty.');
        }

        return $name;
    }

    // ---- nodes ------------------------------------------------------------------------------

    private function renderNodes(array $nodes, array &$scope): string
    {
        $output = '';
        foreach ($nodes as $node) {
            if ($node[0] === 'text') {
                $output .= $node[1];
                continue;
            }
            $this->line = $node[1];

            switch ($node[0]) {
                case 'print':
                    $output .= Modifiers::text($this->value($node[2], $scope));
                    break;

                case 'set':
                    [, , $name, $append, $expression] = $node;
                    $value = $this->value($expression, $scope);
                    if ($append) {
                        if (!\is_array($scope[$name] ?? [])) {
                            throw $this->problem(json_encode('$' . $name, Quoted::FLAGS) . ' is no list, so nothing can be added to it.');
                        }
                        $scope[$name][] = $value;
                    } else {
                        $scope[$name] = $value;
                    }
                    break;

                case 'if':
                    [, , $branches, $otherwise] = $node;
                    $taken = $otherwise;
                    foreach ($branches as [$condition, $body]) {
                        if ($this->value($condition, $scope)) {
                            $taken = $body;
                            break;
                        }
                    }
                    if ($taken !== null) {
                        $output .= $this->renderNodes($taken, $scope);
                    }
                    break;

                case 'foreach':
                    $output .= $this->renderLoop($node, $scope);
                    break;

                case 'include':
                    [, $line, $file, $parameters] = $node;
                    // what the included template sets stays with it
                    $inner = $scope;
                    foreach ($parameters as $name => $expression) {
                        $inner[$name] = $this->value($expression, $scope);
                    }
                    [$blocks, $this->blocks] = [$this->blocks, []];
                    try {
                        $output .= $this->renderFile($this->fileName($file, $scope, $line), $inner, $line);
                    } finally {
                        $this->blocks = $blocks;
                    }
                    break;

                case 'block':
                    [, , $name, $body] = $node;
                    if (isset($this->blocks[$name])) {
                        // the block of the template which extends this one; while it is rendered
                        // a block of the same name inside it is its own
                        $block = $this->blocks[$name];
                        unset($this->blocks[$name]);
                        [$template, $this->template] = [$this->template, $block[1]];
                        try {
                            $output .= $this->renderNodes($block[0], $scope);
                        } finally {
                            $this->template = $template;
                            $this->blocks[$name] = $block;
                        }
                    } else {
                        $output .= $this->renderNodes($body, $scope);
                    }
                    break;

                case 'extends':
                    // of a template which is rendered as a frame itself; renderTemplate() took it
                    break;
            }
        }

        return $output;
    }

    private function renderLoop(array $node, array &$scope): string
    {
        [, , $list, $key, $item, $body, $otherwise] = $node;
        $entries = $this->value($list, $scope);
        if ($entries instanceof \stdClass) {
            $entries = get_object_vars($entries);
        }
        if (!\is_array($entries) || $entries === []) {
            return $otherwise !== null ? $this->renderNodes($otherwise, $scope) : '';
        }

        $output = '';
        $outer = $this->loops[$item] ?? null;
        $last = \count($entries) - 1;
        $index = 0;
        foreach ($entries as $name => $entry) {
            $scope[$item] = $entry;
            if ($key !== null) {
                $scope[$key] = $name;
            }
            $this->loops[$item] = ['index' => $index, 'iteration' => $index + 1, 'first' => $index === 0, 'last' => $index === $last];
            $output .= $this->renderNodes($body, $scope);
            $index++;
        }
        if ($outer === null) {
            unset($this->loops[$item]);
        } else {
            $this->loops[$item] = $outer;
        }

        return $output;
    }

    // ---- expressions ------------------------------------------------------------------------

    /** @return mixed */
    private function value(array $expression, array $scope)
    {
        switch ($expression[0]) {
            case 'value':
                return $expression[1];

            case 'variable':
                return $this->variable($expression, $scope);

            case 'now':
                return time();

            case 'join':
                $text = '';
                foreach ($expression[1] as $part) {
                    $text .= Modifiers::text($this->value($part, $scope));
                }

                return $text;

            case 'list':
                $list = [];
                foreach ($expression[1] as [$key, $value]) {
                    if ($key === null) {
                        $list[] = $this->value($value, $scope);
                    } else {
                        $name = $this->value($key, $scope);
                        $list[\is_int($name) ? $name : Modifiers::text($name)] = $this->value($value, $scope);
                    }
                }

                return $list;

            case 'not':
                return !$this->value($expression[1], $scope);

            case 'choice':
                return $this->value($this->value($expression[1], $scope) ? $expression[2] : $expression[3], $scope);

            case 'operation':
                return $this->operation($expression[1], $expression[2], $expression[3], $scope);

            case 'call':
                return $this->call($expression[1], $expression[2], $scope);

            case 'modifier':
                [, $name, $value, $arguments] = $expression;
                return Modifiers::apply(
                    $name,
                    $this->value($value, $scope),
                    array_map(fn (array $argument) => $this->value($argument, $scope), $arguments),
                    fn (string $message): TemplateException => $this->problem($message)
                );
        }

        throw $this->problem('The template holds something the engine does not know (' . json_encode($expression[0], Quoted::FLAGS) . ').');
    }

    /**
     * A variable and the way into it. What is not there is null: a template asks with isset()
     * and !empty() and fills in with |default. Only plain data is read - the properties of a
     * stdClass, the entries of an array.
     *
     * @return mixed
     */
    private function variable(array $expression, array $scope)
    {
        [, $name, $steps] = $expression;
        $value = $scope[$name] ?? null;

        foreach ($steps as [$kind, $step]) {
            if ($kind === 'loop') {
                return $this->loops[$name][$step] ?? null;
            }
            if ($kind === 'key') {
                $step = $this->value($step, $scope);
                if (!\is_int($step) && !\is_string($step)) {
                    return null;
                }
            }

            if (\is_array($value)) {
                $value = $kind === 'key' ? ($value[$step] ?? null) : null;
            } elseif ($value instanceof \stdClass) {
                $value = $value->{$step} ?? null;
            } else {
                return null;
            }
        }

        return $value;
    }

    /** @return mixed */
    private function operation(string $operator, array $left, array $right, array $scope)
    {
        // the two which need not look at their right side
        if ($operator === '&&') {
            return $this->value($left, $scope) && $this->value($right, $scope);
        }
        if ($operator === '||') {
            return $this->value($left, $scope) || $this->value($right, $scope);
        }

        $a = $this->value($left, $scope);
        $b = $this->value($right, $scope);

        switch ($operator) {
            case '==': return $a == $b;
            case '!=': return $a != $b;
            case '===': return $a === $b;
            case '!==': return $a !== $b;
            case '<': return $a < $b;
            case '>': return $a > $b;
            case '<=': return $a <= $b;
            case '>=': return $a >= $b;
        }

        // arithmetic, with numbers only: a text which is no number counts as 0
        $a = is_numeric($a) ? $a + 0 : 0;
        $b = is_numeric($b) ? $b + 0 : 0;
        switch ($operator) {
            case '+': return $a + $b;
            case '-': return $a - $b;
            case '*': return $a * $b;
        }
        if ($operator === '/' ? $b == 0 : (int) $b === 0) {
            throw $this->problem('The template divides by zero.');
        }

        return $operator === '/' ? $a / $b : (int) $a % (int) $b;
    }

    /** @return mixed */
    private function call(string $function, array $arguments, array $scope)
    {
        $value = $this->value($arguments[0], $scope);

        switch ($function) {
            case 'isset':
                return $value !== null;
            case 'empty':
                return empty($value);
            case 'count':
                return \is_array($value) || $value instanceof \Countable ? \count($value) : ($value === null ? 0 : 1);
            case 'is_array':
                return \is_array($value);
            case 'strlen':
                return Modifiers::length(Modifiers::text($value));
        }

        // in_array
        $list = $this->value($arguments[1], $scope);

        return \is_array($list) && \in_array($value, $list);
    }

    // ---- check ------------------------------------------------------------------------------

    /**
     * Walks a parsed template and loads what it extends and includes, as far as a name is
     * written into the template (a name from a variable shows only when the mail is rendered).
     */
    private function checkNodes(array $nodes, int $depth): void
    {
        foreach ($nodes as $node) {
            switch ($node[0]) {
                case 'include':
                case 'extends':
                    if ($node[2][0] === 'value' && $depth < self::MAX_DEPTH) {
                        [$template, $this->template] = [$this->template, ''];
                        try {
                            $inner = $this->load(Modifiers::text($node[2][1]), $node[1]);
                        } finally {
                            $this->template = $template;
                        }
                        $this->checkNodes($inner, $depth + 1);
                    }
                    break;

                case 'block':
                    $this->checkNodes($node[3], $depth);
                    break;

                case 'if':
                    foreach ($node[2] as [, $body]) {
                        $this->checkNodes($body, $depth);
                    }
                    $this->checkNodes($node[3] ?? [], $depth);
                    break;

                case 'foreach':
                    $this->checkNodes($node[5], $depth);
                    $this->checkNodes($node[6] ?? [], $depth);
                    break;
            }
        }
    }

    private function problem(string $message): TemplateException
    {
        return TemplateException::at($this->template, $this->line, $message);
    }
}
