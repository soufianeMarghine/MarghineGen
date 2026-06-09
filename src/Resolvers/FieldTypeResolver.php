<?php

namespace MarghineILabs\MarghineGen\Resolvers;

/**
 * Resolves YAML field types to Laravel/PHP equivalents.
 *
 * Handles three dimensions:
 *  1. Migration column type (Blueprint method name)
 *  2. PHP/Eloquent cast type
 *  3. Factory faker method
 */
class FieldTypeResolver
{
    /**
     * Resolve a YAML type to a Laravel migration Blueprint method call.
     * Returns [$method, $args] where $args supplements the Blueprint call.
     *
     * @return array{method: string, args: array}
     */
    public function toMigrationMethod(array $field): array
    {
        $type = strtolower($field['type']);

        return match ($type) {
            'string' => ['method' => 'string', 'args' => $this->withLength($field)],
            'text' => ['method' => 'text', 'args' => []],
            'longtext' => ['method' => 'longText', 'args' => []],
            'integer' => ['method' => 'integer', 'args' => []],
            'biginteger' => ['method' => 'bigInteger', 'args' => []],
            'float' => ['method' => 'float', 'args' => []],
            'double' => ['method' => 'double', 'args' => []],
            'decimal', 'money' => ['method' => 'decimal', 'args' => [$field['precision'] ?? 8, $field['scale'] ?? 2]],
            'boolean' => ['method' => 'boolean', 'args' => []],
            'date' => ['method' => 'date', 'args' => []],
            'datetime' => ['method' => 'dateTime', 'args' => []],
            'timestamp' => ['method' => 'timestamp', 'args' => []],
            'time' => ['method' => 'time', 'args' => []],
            'year' => ['method' => 'year', 'args' => []],
            'json' => ['method' => 'json', 'args' => []],
            'uuid' => ['method' => 'uuid', 'args' => []],
            'ulid' => ['method' => 'ulid', 'args' => []],
            'enum' => ['method' => 'enum', 'args' => [json_encode($field['values'] ?? [])]],
            'email', 'url', 'phone', 'password', 'file', 'image' => ['method' => 'string', 'args' => $this->withLength($field)],
            default => ['method' => 'string', 'args' => []],
        };
    }

    /**
     * Resolve a YAML type to a Laravel Eloquent cast string.
     */
    public function toCast(array $field): ?string
    {
        $type = strtolower($field['type']);

        if ($field['cast'] ?? null) {
            return $field['cast'];
        }

        return match ($type) {
            'integer', 'biginteger' => 'integer',
            'float', 'double' => 'float',
            'decimal', 'money' => "decimal:{$field['scale']}",
            'boolean' => 'boolean',
            'date' => 'date',
            'datetime', 'timestamp' => 'datetime',
            'json' => 'array',
            default => null,
        };
    }

    /**
     * Resolve a YAML type to a Faker call for factory generation.
     */
    public function toFaker(array $field): string
    {
        $name = strtolower($field['name']);
        $type = strtolower($field['type']);

        // Name-based heuristics first
        if (str_contains($name, 'email')) {
            return 'fake()->safeEmail()';
        }
        if (str_contains($name, 'name')) {
            return 'fake()->name()';
        }
        if (str_contains($name, 'first_name')) {
            return 'fake()->firstName()';
        }
        if (str_contains($name, 'last_name')) {
            return 'fake()->lastName()';
        }
        if (str_contains($name, 'phone')) {
            return 'fake()->phoneNumber()';
        }
        if (str_contains($name, 'address')) {
            return 'fake()->address()';
        }
        if (str_contains($name, 'city')) {
            return 'fake()->city()';
        }
        if (str_contains($name, 'country')) {
            return 'fake()->country()';
        }
        if (str_contains($name, 'zip')) {
            return 'fake()->postcode()';
        }
        if (str_contains($name, 'url')) {
            return 'fake()->url()';
        }
        if (str_contains($name, 'image')) {
            return 'fake()->imageUrl()';
        }
        if (str_contains($name, 'password')) {
            return 'bcrypt(fake()->password())';
        }
        if (str_contains($name, 'description')) {
            return 'fake()->paragraph()';
        }
        if (str_contains($name, 'title')) {
            return 'fake()->sentence()';
        }
        if (str_contains($name, 'slug')) {
            return 'fake()->slug()';
        }
        if (str_contains($name, 'token')) {
            return 'fake()->sha256()';
        }
        if (str_contains($name, 'uuid')) {
            return 'fake()->uuid()';
        }
        if (str_contains($name, 'color')) {
            return 'fake()->hexColor()';
        }
        if (str_contains($name, 'price') || str_contains($name, 'amount') || str_contains($name, 'cost')) {
            return 'fake()->randomFloat(2, 1, 1000)';
        }
        if (str_contains($name, 'quantity') || str_contains($name, 'count') || str_contains($name, 'stock')) {
            return 'fake()->numberBetween(0, 500)';
        }
        if (str_contains($name, 'date')) {
            return 'fake()->date()';
        }
        if (str_contains($name, 'content') || str_contains($name, 'body')) {
            return 'fake()->paragraphs(3, true)';
        }
        if (str_contains($name, 'note') || str_contains($name, 'remark')) {
            return 'fake()->sentence()';
        }

        // Type-based fallback
        return match ($type) {
            'string' => 'fake()->word()',
            'text', 'longtext' => 'fake()->paragraph()',
            'integer','biginteger' => 'fake()->numberBetween(1, 1000)',
            'float','double' => 'fake()->randomFloat(2)',
            'decimal','money' => 'fake()->randomFloat(2, 0, 10000)',
            'boolean' => 'fake()->boolean()',
            'date' => 'fake()->date()',
            'datetime','timestamp' => 'fake()->dateTime()',
            'email' => 'fake()->safeEmail()',
            'url' => 'fake()->url()',
            'json' => '[]',
            'uuid' => 'fake()->uuid()',
            'enum' => $this->fakerEnum($field),
            default => 'fake()->word()',
        };
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    protected function withLength(array $field): array
    {
        return isset($field['length']) ? [$field['length']] : [];
    }

    protected function fakerEnum(array $field): string
    {
        $values = $field['values'] ?? [];
        if (empty($values)) {
            return 'fake()->word()';
        }
        $list = implode("', '", $values);

        return "fake()->randomElement(['{$list}'])";
    }
}
