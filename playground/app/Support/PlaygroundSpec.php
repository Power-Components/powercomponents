<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The Table Builder's table description, sent by the docs as base64url JSON.
 * It is data only: it never becomes PHP code. Every value is validated here.
 */
final class PlaygroundSpec
{
    public const MAX_ENCODED_LENGTH = 4096;

    public const TYPES = ['string', 'number', 'boolean', 'date'];

    /**
     * @return array{columns: list<array<string, mixed>>, opts: array<string, mixed>}
     *
     * @throws ValidationException
     */
    public static function decode(?string $encoded): array
    {
        if (! is_string($encoded) || $encoded === '' || strlen($encoded) > self::MAX_ENCODED_LENGTH) {
            throw ValidationException::withMessages(['spec' => 'The table description is missing or too large.']);
        }

        $json = base64_decode(strtr($encoded, '-_', '+/'), true);
        $data = $json === false ? null : json_decode($json, true, 5);

        if (! is_array($data)) {
            throw ValidationException::withMessages(['spec' => 'The table description is not valid JSON.']);
        }

        $valid = Validator::make($data, [
            'columns' => ['required', 'array', 'min:1', 'max:12'],
            'columns.*.title' => ['required', 'string', 'max:40'],
            'columns.*.field' => ['required', 'string', 'regex:/^[a-z_][a-z0-9_]{0,39}$/', 'distinct', 'not_regex:/_formatted$/'],
            'columns.*.type' => ['required', 'in:'.implode(',', self::TYPES)],
            'columns.*.sortable' => ['boolean'],
            'columns.*.searchable' => ['boolean'],
            'columns.*.filter' => ['boolean'],
            'columns.*.editable' => ['boolean'],
            'opts' => ['required', 'array'],
            'opts.search' => ['boolean'],
            'opts.toggleColumns' => ['boolean'],
            'opts.recordCount' => ['boolean'],
            'opts.checkbox' => ['boolean'],
            'opts.export' => ['boolean'],
            'opts.edit' => ['boolean'],
            'opts.delete' => ['boolean'],
            'opts.perPage' => ['required', 'integer', 'in:10,25,50'],
        ])->validate();

        // Keep only known keys, with explicit types.
        $columns = array_map(fn (array $c) => [
            'title' => $c['title'],
            'field' => $c['field'],
            'type' => $c['type'],
            'sortable' => (bool) ($c['sortable'] ?? false),
            'searchable' => (bool) ($c['searchable'] ?? false) && $c['type'] !== 'boolean',
            'filter' => (bool) ($c['filter'] ?? false),
            'editable' => (bool) ($c['editable'] ?? false) && $c['type'] !== 'date',
        ], array_values($valid['columns']));

        $opts = [];
        foreach (['search', 'toggleColumns', 'recordCount', 'checkbox', 'export', 'edit', 'delete'] as $key) {
            $opts[$key] = (bool) ($valid['opts'][$key] ?? false);
        }
        $opts['perPage'] = (int) $valid['opts']['perPage'];

        return ['columns' => $columns, 'opts' => $opts];
    }
}
