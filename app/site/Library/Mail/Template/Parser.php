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
 * Reads a mail template into a tree the engine walks.
 *
 * The language is the part of Smarty's the mails of Event Gallery ever used, so a template
 * written for Smarty stays a template: text with tags in curly braces.
 *
 *   {* a comment *}                     {literal} braces as they are {/literal}
 *   {$data->order->total|escape}        a value, through modifiers
 *   {$labels = ['a' => 'b']}  {$rows[] = $row}
 *   {if $a == 1 && !empty($b)} {elseif isset($c)} {else} {/if}
 *   {foreach $list as $item} {foreachelse} {/foreach}     also "as $key => $item"
 *   {include file='_button.tpl' url=$link label='Go'}
 *   {extends file='_layout.tpl'}  {block name=content} {/block}
 *
 * A brace followed by white space is text, which lets a style sheet stand in a template.
 * The tree is plain arrays: a node is [kind, ...], an expression is [kind, ...]; Engine knows
 * what they mean. The first entry after the kind of a node is the line it stands in.
 */
final class Parser
{
    /** What a tag may start with besides a variable, a text or a number. */
    private const WORDS_OF_EXPRESSIONS = ['true', 'false', 'null', 'not', 'isset', 'empty', 'count', 'in_array', 'is_array', 'strlen'];

    private const FUNCTIONS = ['isset', 'empty', 'count', 'in_array', 'is_array', 'strlen'];

    /** How the word operators of Smarty are spelled in symbols. */
    private const WORD_OPERATORS = [
        'eq' => '==', 'ne' => '!=', 'neq' => '!=', 'gt' => '>', 'lt' => '<', 'gte' => '>=', 'ge' => '>=',
        'lte' => '<=', 'le' => '<=', 'and' => '&&', 'or' => '||', 'mod' => '%', 'not' => '!',
    ];

    /** Binary operators, the weakest first; each line binds tighter than the one above. */
    private const PRECEDENCE = [
        ['||'],
        ['&&'],
        ['==', '!=', '===', '!=='],
        ['<', '>', '<=', '>='],
        ['+', '-'],
        ['*', '/', '%'],
    ];

    private string $template;

    /** The tags and the text between them, in the order of the source. */
    private array $items = [];
    private int $item = 0;

    /** The tokens of the tag which is read, and where the reading stands. */
    private array $tokens = [];
    private int $token = 0;
    private int $line = 1;

    private function __construct(string $template)
    {
        $this->template = $template;
    }

    /**
     * @param string $source   the template
     * @param string $template its name, for the messages
     * @return array the nodes
     * @throws TemplateException for a template which is not well-formed
     */
    public static function parse(string $source, string $template = ''): array
    {
        $parser = new self($template);
        $parser->split(str_replace(["\r\n", "\r"], "\n", $source));
        $nodes = $parser->nodes([]);

        if ($parser->item < \count($parser->items)) {
            [, $word, , $line] = $parser->items[$parser->item];
            $parser->line = $line;
            throw $parser->problem(json_encode('{' . $word . '}', Quoted::FLAGS) . ' closes or continues a tag which is not open here.');
        }

        return $nodes;
    }

    // ---- the text and its tags -------------------------------------------------------------

    /**
     * Cuts the source into text and tags. A line break right after a tag which prints nothing
     * is no part of the output, so a tag may stand on a line of its own - as with Smarty, where
     * it was PHP's doing.
     */
    private function split(string $source): void
    {
        $length = \strlen($source);
        $position = 0;
        $text = '';

        while ($position < $length) {
            $open = strpos($source, '{', $position);
            if ($open === false) {
                $text .= substr($source, $position);
                break;
            }
            $text .= substr($source, $position, $open - $position);
            $next = $source[$open + 1] ?? '';
            $line = 1 + substr_count($source, "\n", 0, $open);

            if ($next === '' || $next === '}' || ctype_space($next)) {
                $text .= '{';
                $position = $open + 1;
                continue;
            }

            if ($next === '*') {
                $end = strpos($source, '*}', $open + 2);
                if ($end === false) {
                    $this->line = $line;
                    throw $this->problem('The comment which starts with {* has no end *}.');
                }
                $position = $this->afterLineBreak($source, $end + 2);
                continue;
            }

            $close = $this->endOfTag($source, $open + 1);
            if ($close === null) {
                $this->line = $line;
                throw $this->problem('The tag which starts with ' . json_encode(substr($source, $open, 24), Quoted::FLAGS) . ' has no closing brace.');
            }
            $content = trim(substr($source, $open + 1, $close - $open - 1));
            $position = $close + 1;

            if ($content === 'literal') {
                $end = strpos($source, '{/literal}', $position);
                if ($end === false) {
                    $this->line = $line;
                    throw $this->problem('{literal} has no {/literal}.');
                }
                $text .= substr($source, $position, $end - $position);
                $position = $end + \strlen('{/literal}');
                continue;
            }

            if ($text !== '') {
                $this->items[] = ['text', $text];
                $text = '';
            }

            $word = preg_match('~^(/?[A-Za-z_]\w*)~', $content, $match) && !\in_array($match[1], self::WORDS_OF_EXPRESSIONS, true) ? $match[1] : '';
            $this->items[] = ['tag', $word, $word === '' ? $content : ltrim(substr($content, \strlen($word))), $line];

            if (!\in_array($word, ['', 'ldelim', 'rdelim', 'block', '/block'], true) || $this->isAssignment($content)) {
                $position = $this->afterLineBreak($source, $position);
            }
        }

        if ($text !== '') {
            $this->items[] = ['text', $text];
        }
    }

    private function afterLineBreak(string $source, int $position): int
    {
        return ($source[$position] ?? '') === "\n" ? $position + 1 : $position;
    }

    /** @return int|null where the brace stands which closes a tag; braces inside quotes do not count */
    private function endOfTag(string $source, int $position): ?int
    {
        $length = \strlen($source);
        $quote = null;
        for (; $position < $length; $position++) {
            $char = $source[$position];
            if ($quote !== null) {
                if ($char === '\\') {
                    $position++;
                } elseif ($char === $quote) {
                    $quote = null;
                }
            } elseif ($char === "'" || $char === '"') {
                $quote = $char;
            } elseif ($char === '}') {
                return $position;
            } elseif ($char === '{') {
                return null;
            }
        }

        return null;
    }

    private function isAssignment(string $content): bool
    {
        return preg_match('~^\$[A-Za-z_]\w*\s*(\[\s*\]\s*)?=(?!=)~', $content) === 1;
    }

    // ---- the tree ---------------------------------------------------------------------------

    /**
     * The nodes up to one of the tags which end this stretch; that tag is left for the caller.
     *
     * @param string[] $until
     */
    private function nodes(array $until): array
    {
        $nodes = [];
        while ($this->item < \count($this->items)) {
            $item = $this->items[$this->item];
            if ($item[0] === 'text') {
                $nodes[] = $item;
                $this->item++;
                continue;
            }

            [, $word, $rest, $line] = $item;
            if (\in_array($word, $until, true) || ($word !== '' && $word[0] === '/') || \in_array($word, ['else', 'elseif', 'foreachelse'], true)) {
                break;
            }
            $this->item++;
            $this->line = $line;
            $nodes[] = $this->node($word, $rest, $line);
        }

        return $nodes;
    }

    private function node(string $word, string $rest, int $line): array
    {
        switch ($word) {
            case '':
                $this->tokenize($rest);
                if ($this->isAssignment($rest)) {
                    $name = substr($this->next()[1], 1);
                    $append = $this->accept('[') && $this->expect(']');
                    $this->expect('=');

                    return ['set', $line, $name, $append, $this->whole()];
                }

                return ['print', $line, $this->whole()];

            case 'ldelim':
            case 'rdelim':
                return ['text', $word === 'ldelim' ? '{' : '}'];

            case 'if':
                return $this->conditional($rest, $line);

            case 'foreach':
                return $this->loop($rest, $line);

            case 'include':
            case 'extends':
                $attributes = $this->attributes($rest, 'file');
                if (!isset($attributes['file'])) {
                    throw $this->problem($word === 'include' ? "{include} needs the file: {include file='_layout.tpl'}." : "{extends} needs the file: {extends file='_layout.tpl'}.");
                }
                $file = $attributes['file'];
                unset($attributes['file']);
                if ($word === 'extends' && $attributes !== []) {
                    throw $this->problem('{extends} takes the file and nothing else.');
                }
                if (isset($attributes['assign'])) {
                    throw $this->problem('{include} cannot keep what it renders in a variable (assign).');
                }

                return [$word, $line, $file, $attributes];

            case 'assign':
                $attributes = $this->attributes($rest, 'var');
                if (!isset($attributes['var'], $attributes['value']) || $attributes['var'][0] !== 'value' || !preg_match('~^[A-Za-z_]\w*$~', (string) $attributes['var'][1])) {
                    throw $this->problem("{assign} needs a name and a value: {assign var='name' value=\$data->order->total}.");
                }

                return ['set', $line, $attributes['var'][1], false, $attributes['value']];

            case 'block':
                $attributes = $this->attributes($rest, 'name');
                if (!isset($attributes['name']) || $attributes['name'][0] !== 'value' || \count($attributes) > 1) {
                    throw $this->problem('{block} needs a name and takes nothing else: {block name=content}.');
                }
                $body = $this->nodes(['/block']);
                $this->close('/block', '{block}', $line);

                return ['block', $line, (string) $attributes['name'][1], $body];
        }

        throw $this->problem(json_encode('{' . $word . '}', Quoted::FLAGS) . ' is no tag of the mail templates. They know: if, elseif, else, foreach, foreachelse, include, extends, block, assign, literal, ldelim, rdelim.');
    }

    private function conditional(string $rest, int $line): array
    {
        $this->tokenize($rest);
        $branches = [[$this->whole(), $this->nodes(['/if'])]];
        $otherwise = null;

        while (true) {
            [$kind, $word, $rest, $at] = $this->items[$this->item] ?? ['end', '', '', $line];
            if ($kind === 'tag' && $word === 'elseif' && $otherwise === null) {
                $this->item++;
                $this->line = $at;
                $this->tokenize($rest);
                $branches[] = [$this->whole(), $this->nodes(['/if'])];
            } elseif ($kind === 'tag' && $word === 'else' && $otherwise === null) {
                $this->item++;
                $this->line = $at;
                // Smarty reads "{else if ...}" as {elseif}
                if (preg_match('~^if\b(.*)$~s', $rest, $match)) {
                    $this->tokenize($match[1]);
                    $branches[] = [$this->whole(), $this->nodes(['/if'])];
                } else {
                    $otherwise = $this->nodes(['/if']);
                }
            } else {
                break;
            }
        }
        $this->close('/if', '{if}', $line);

        return ['if', $line, $branches, $otherwise];
    }

    private function loop(string $rest, int $line): array
    {
        $this->tokenize($rest);
        $key = null;

        if (($this->peek()[0] ?? '') === 'word' && ($this->peek(1)[1] ?? '') === '=') {
            // the form of Smarty 2: {foreach from=$list item=row key=name}
            $attributes = $this->attributes($rest, 'from');
            $names = [];
            foreach (['item', 'key'] as $attribute) {
                $value = $attributes[$attribute] ?? null;
                $names[$attribute] = $value !== null && $value[0] === 'value' ? ltrim((string) $value[1], '$') : null;
            }
            if (!isset($attributes['from']) || $names['item'] === null) {
                throw $this->problem('{foreach} needs a list and a name for its entries: {foreach $list as $entry}.');
            }
            [$list, $item, $key] = [$attributes['from'], $names['item'], $names['key']];
        } else {
            $list = $this->expression();
            if (($this->next()[1] ?? '') !== 'as') {
                throw $this->problem('{foreach} needs a list and a name for its entries: {foreach $list as $entry}.');
            }
            $item = $this->variableName();
            if ($this->accept('=>')) {
                $key = $item;
                $item = $this->variableName();
            }
            $this->end();
        }

        $body = $this->nodes(['/foreach']);
        $otherwise = null;
        if (($this->items[$this->item][1] ?? '') === 'foreachelse') {
            $this->item++;
            $otherwise = $this->nodes(['/foreach']);
        }
        $this->close('/foreach', '{foreach}', $line);

        return ['foreach', $line, $list, $key, $item, $body, $otherwise];
    }

    private function close(string $word, string $opened, int $line): void
    {
        $item = $this->items[$this->item] ?? null;
        if ($item === null || $item[0] !== 'tag' || $item[1] !== $word) {
            $this->line = $line;
            if ($item === null) {
                throw $this->problem(json_encode($opened, Quoted::FLAGS) . ' is not closed with ' . json_encode('{' . $word . '}', Quoted::FLAGS) . ': the template ends.');
            }
            throw $this->problem(json_encode($opened, Quoted::FLAGS) . ' is not closed with ' . json_encode('{' . $word . '}', Quoted::FLAGS) . ': ' . json_encode('{' . $item[1] . '}', Quoted::FLAGS) . ' stands in line ' . (int) $item[3] . '.');
        }
        if ($item[2] !== '') {
            $this->line = (int) $item[3];
            throw $this->problem(json_encode('{' . $word . '}', Quoted::FLAGS) . ' takes nothing.');
        }
        $this->item++;
    }

    /**
     * The attributes of a tag: name=value pairs. A value is an expression, or a bare word,
     * which is a text ({block name=content}). The first may come without its name, as a text.
     *
     * @return array<string, array> expressions by name
     */
    private function attributes(string $rest, string $first): array
    {
        $this->tokenize($rest);
        $attributes = [];

        if (\in_array($this->peek()[0] ?? '', ['single', 'double'], true)) {
            $attributes[$first] = $this->operand();
        }
        while ($this->peek() !== null) {
            [$kind, $name] = $this->next();
            if ($kind !== 'word' || !$this->accept('=')) {
                throw $this->problem(json_encode($name, Quoted::FLAGS) . ' is no attribute: an attribute is a name, = and a value.');
            }
            $value = $this->peek();
            if ($value !== null && $value[0] === 'word' && ($this->peek(1)[1] ?? '') !== '(' && !\in_array($value[1], ['true', 'false', 'null'], true)) {
                $this->token++;
                $attributes[$name] = ['value', $value[1]];
            } else {
                $attributes[$name] = $this->operand();
            }
        }

        return $attributes;
    }

    // ---- expressions ------------------------------------------------------------------------

    private function tokenize(string $text): void
    {
        $pattern = '~\G\s*(?:(?<variable>\$[A-Za-z_]\w*)|(?<number>\d+(?:\.\d+)?)|(?<single>\'(?:[^\'\\\\]|\\\\.)*\')|(?<double>"(?:[^"\\\\]|\\\\.)*")'
            . '|(?<sign>===|!==|==|!=|<=|>=|&&|\|\||=>|->|[\[\](),.|:?!<>+\-*/%=@])|(?<word>[A-Za-z_]\w*))~As';
        $this->tokens = [];
        $this->token = 0;
        $offset = 0;
        $length = \strlen(rtrim($text));

        while ($offset < $length) {
            if (!preg_match($pattern, $text, $match, 0, $offset)) {
                throw $this->problem(json_encode(substr($text, $offset, 20), Quoted::FLAGS) . ' is not understood.');
            }
            $offset += \strlen($match[0]);
            foreach (['variable', 'number', 'single', 'double', 'sign', 'word'] as $kind) {
                if (($match[$kind] ?? '') !== '') {
                    $value = $match[$kind];
                    if ($kind === 'word' && isset(self::WORD_OPERATORS[strtolower($value)]) && !$this->afterAccessor()) {
                        [$kind, $value] = ['sign', self::WORD_OPERATORS[strtolower($value)]];
                    }
                    $this->tokens[] = [$kind, $value];
                    break;
                }
            }
        }
    }

    /** Is the word which was just read the name of a property or of a key ($a->mod, $a.or)? */
    private function afterAccessor(): bool
    {
        $last = end($this->tokens);

        return $last !== false && $last[0] === 'sign' && \in_array($last[1], ['->', '.', '@'], true);
    }

    private function peek(int $ahead = 0): ?array
    {
        return $this->tokens[$this->token + $ahead] ?? null;
    }

    private function next(): array
    {
        $token = $this->tokens[$this->token] ?? null;
        if ($token === null) {
            throw $this->problem('The tag ends too early.');
        }
        $this->token++;

        return $token;
    }

    private function accept(string $sign): bool
    {
        $token = $this->peek();
        if ($token !== null && $token[0] === 'sign' && $token[1] === $sign) {
            $this->token++;

            return true;
        }

        return false;
    }

    private function expect(string $sign): bool
    {
        if (!$this->accept($sign)) {
            $found = $this->peek();
            throw $this->problem(json_encode($sign, Quoted::FLAGS) . ' is missing' . ($found === null ? ' at the end of the tag.' : ' in front of ' . json_encode($found[1], Quoted::FLAGS) . '.'));
        }

        return true;
    }

    private function end(): void
    {
        $token = $this->peek();
        if ($token !== null) {
            throw $this->problem(json_encode($token[1], Quoted::FLAGS) . ' is one thing too many in this tag.');
        }
    }

    private function variableName(): string
    {
        $token = $this->next();
        if ($token[0] !== 'variable') {
            throw $this->problem(json_encode($token[1], Quoted::FLAGS) . ' stands where the name of a variable has to stand, like $entry.');
        }

        return substr($token[1], 1);
    }

    /** An expression which is all the tag holds. */
    private function whole(): array
    {
        $expression = $this->expression();
        $this->end();

        return $expression;
    }

    private function expression(): array
    {
        $condition = $this->binary(0);
        if ($this->accept('?')) {
            $then = $this->expression();
            $this->expect(':');

            return ['choice', $condition, $then, $this->expression()];
        }

        return $condition;
    }

    private function binary(int $level): array
    {
        if ($level === \count(self::PRECEDENCE)) {
            return $this->unary();
        }

        $left = $this->binary($level + 1);
        while (($token = $this->peek()) !== null && $token[0] === 'sign' && \in_array($token[1], self::PRECEDENCE[$level], true)) {
            $this->token++;
            $left = ['operation', $token[1], $left, $this->binary($level + 1)];
        }

        return $left;
    }

    private function unary(): array
    {
        if ($this->accept('!')) {
            return ['not', $this->unary()];
        }
        if ($this->accept('-')) {
            return ['operation', '-', ['value', 0], $this->unary()];
        }

        return $this->operand();
    }

    /** A value and the modifiers behind it: $value|default:'none'|escape. */
    private function operand(): array
    {
        $value = $this->primary();
        while ($this->accept('|')) {
            $this->accept('@');
            [$kind, $name] = $this->next();
            if ($kind !== 'word') {
                throw $this->problem(json_encode($name, Quoted::FLAGS) . ' stands where the name of a modifier has to stand, like escape.');
            }
            if (!\in_array($name, Modifiers::NAMES, true)) {
                throw $this->problem(json_encode($name, Quoted::FLAGS) . ' is no modifier of the mail templates. They know: escape, default, nl2br, date_format, replace, upper, lower, capitalize, truncate, cat, strip_tags, string_format, number_format, count.');
            }
            $arguments = [];
            while ($this->accept(':')) {
                $arguments[] = $this->primary();
            }
            // said here rather than when a mail is sent: the kind is nearly always written out
            if ($name === 'escape' && ($arguments[0][0] ?? '') === 'value' && !\in_array($arguments[0][1], Modifiers::ESCAPE_TYPES, true)) {
                throw $this->problem('escape does not know the kind ' . json_encode(Modifiers::text($arguments[0][1]), Quoted::FLAGS) . '. It knows: html, htmlall, url, quotes, javascript, mail.');
            }
            $value = ['modifier', $name, $value, $arguments];
        }

        return $value;
    }

    private function primary(): array
    {
        [$kind, $value] = $this->next();

        switch ($kind) {
            case 'variable':
                return $this->path(substr($value, 1));

            case 'number':
                return ['value', str_contains($value, '.') ? (float) $value : (int) $value];

            case 'single':
                return ['value', strtr(substr($value, 1, -1), ['\\\\' => '\\', "\\'" => "'"])];

            case 'double':
                return $this->interpolated(substr($value, 1, -1));

            case 'word':
                $lower = strtolower($value);
                if (\in_array($lower, ['true', 'false', 'null'], true)) {
                    return ['value', ['true' => true, 'false' => false, 'null' => null][$lower]];
                }
                if (!\in_array($value, self::FUNCTIONS, true) || !$this->accept('(')) {
                    throw $this->problem(json_encode($value, Quoted::FLAGS) . ' is not understood. A variable starts with $, a text stands in quotes.');
                }
                $arguments = [];
                if (!$this->accept(')')) {
                    do {
                        $arguments[] = $this->expression();
                    } while ($this->accept(','));
                    $this->expect(')');
                }
                $wanted = $value === 'in_array' ? 2 : 1;
                if (\count($arguments) !== $wanted) {
                    throw $this->problem(json_encode($value . '()', Quoted::FLAGS) . ' takes ' . ($wanted === 1 ? 'one value.' : 'a value and a list.'));
                }

                return ['call', $value, $arguments];
        }

        if ($value === '(') {
            $expression = $this->expression();
            $this->expect(')');

            return $expression;
        }
        if ($value === '[') {
            return $this->list();
        }

        throw $this->problem(json_encode($value, Quoted::FLAGS) . ' stands where a value has to stand.');
    }

    /** A variable and the way into it: $data->order->lines[0].name, $entry@first. */
    private function path(string $name): array
    {
        $steps = [];
        while (true) {
            if ($this->accept('->')) {
                [$kind, $property] = $this->next();
                if ($kind !== 'word') {
                    throw $this->problem('Behind -> stands the name of a property; ' . json_encode($property, Quoted::FLAGS) . ' is none. A property whose name is in a variable ($a->$b) is not part of the mail templates.');
                }
                if ($this->accept('(')) {
                    throw $this->problem('A template cannot call a method (' . json_encode($property . '()', Quoted::FLAGS) . '). It prints the data it is given.');
                }
                $steps[] = ['property', $property];
            } elseif ($this->accept('.')) {
                [$kind, $key] = $this->next();
                if ($kind === 'variable') {
                    $steps[] = ['key', ['variable', substr($key, 1), []]];
                } elseif ($kind === 'word') {
                    $steps[] = ['key', ['value', $key]];
                } elseif ($kind === 'number') {
                    foreach (explode('.', $key) as $part) {
                        $steps[] = ['key', ['value', (int) $part]];
                    }
                } else {
                    throw $this->problem('Behind the dot stands a key; ' . json_encode($key, Quoted::FLAGS) . ' is none.');
                }
            } elseif ($this->accept('[')) {
                $steps[] = ['key', $this->expression()];
                $this->expect(']');
            } elseif ($this->accept('@')) {
                [, $property] = $this->next();
                if (!\in_array($property, ['index', 'iteration', 'first', 'last'], true)) {
                    throw $this->problem('A loop knows @index, @iteration, @first and @last of its entry, not ' . json_encode('@' . $property, Quoted::FLAGS) . '.');
                }
                $steps[] = ['loop', $property];
            } else {
                break;
            }
        }

        if ($name === 'smarty') {
            if ($steps !== [['key', ['value', 'now']]]) {
                throw $this->problem('Of $smarty only $smarty.now, the time, is part of the mail templates.');
            }

            return ['now'];
        }

        return ['variable', $name, $steps];
    }

    /** A list in square brackets, with or without keys: ['a' => 1, 'b' => 2], [1, 2, 3]. */
    private function list(): array
    {
        $entries = [];
        while (!$this->accept(']')) {
            $value = $this->expression();
            $key = null;
            if ($this->accept('=>')) {
                $key = $value;
                $value = $this->expression();
            }
            $entries[] = [$key, $value];
            if (!$this->accept(',')) {
                $this->expect(']');
                break;
            }
        }

        return ['list', $entries];
    }

    /**
     * A text in double quotes. It may hold variables: "Hello $name", and between backticks
     * anything a tag may print: "Total `$data->order->total`".
     */
    private function interpolated(string $raw): array
    {
        $text = preg_replace_callback('~\\\\(.)~s', static fn (array $match): string => ['n' => "\n", 't' => "\t", 'r' => "\r"][$match[1]] ?? $match[1], $raw);
        if (!str_contains($raw, '$') && !str_contains($raw, '`')) {
            return ['value', $text];
        }

        $parts = [];
        foreach (preg_split('~(`[^`]*`|\$[A-Za-z_]\w*)~', $raw, -1, PREG_SPLIT_DELIM_CAPTURE) as $index => $piece) {
            if ($index % 2 === 0) {
                $parts[] = ['value', preg_replace_callback('~\\\\(.)~s', static fn (array $match): string => ['n' => "\n", 't' => "\t", 'r' => "\r"][$match[1]] ?? $match[1], $piece)];
            } elseif ($piece[0] === '$') {
                $parts[] = ['variable', substr($piece, 1), []];
            } else {
                $inner = new self($this->template);
                $inner->line = $this->line;
                $inner->tokenize(substr($piece, 1, -1));
                $parts[] = $inner->whole();
            }
        }

        return ['join', $parts];
    }

    private function problem(string $message): TemplateException
    {
        return TemplateException::at($this->template, $this->line, $message);
    }
}
