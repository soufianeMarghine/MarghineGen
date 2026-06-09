<?php

use MarghineILabs\MarghineGen\Resolvers\FieldTypeResolver;
use MarghineILabs\MarghineGen\Resolvers\RelationshipResolver;
use MarghineILabs\MarghineGen\Resolvers\ValidationRuleResolver;

// ── FieldTypeResolver ─────────────────────────────────────────────────────────

test('resolves string to migration method', function () {
    $resolver = new FieldTypeResolver;
    $result = $resolver->toMigrationMethod(['type' => 'string', 'name' => 'title']);
    expect($result['method'])->toBe('string');
});

test('resolves decimal with precision and scale', function () {
    $resolver = new FieldTypeResolver;
    $result = $resolver->toMigrationMethod(['type' => 'decimal', 'name' => 'price', 'precision' => 10, 'scale' => 2]);
    expect($result['method'])->toBe('decimal')
        ->and($result['args'])->toBe([10, 2]);
});

test('resolves boolean cast', function () {
    $resolver = new FieldTypeResolver;
    expect($resolver->toCast(['type' => 'boolean', 'name' => 'active', 'cast' => null]))->toBe('boolean');
});

test('returns null cast for string type', function () {
    $resolver = new FieldTypeResolver;
    expect($resolver->toCast(['type' => 'string', 'name' => 'title', 'cast' => null]))->toBeNull();
});

test('uses explicit cast when defined', function () {
    $resolver = new FieldTypeResolver;
    expect($resolver->toCast(['type' => 'string', 'name' => 'data', 'cast' => 'array']))->toBe('array');
});

test('picks email faker for email-named field', function () {
    $resolver = new FieldTypeResolver;
    $faker = $resolver->toFaker(['type' => 'string', 'name' => 'email']);
    expect($faker)->toContain('safeEmail');
});

test('picks enum faker with element list', function () {
    $resolver = new FieldTypeResolver;
    $faker = $resolver->toFaker(['type' => 'enum', 'name' => 'status', 'values' => ['active', 'inactive']]);
    expect($faker)->toContain('randomElement')
        ->and($faker)->toContain('active');
});

// ── ValidationRuleResolver ────────────────────────────────────────────────────

test('returns explicit validation if defined', function () {
    $resolver = new ValidationRuleResolver;
    $field = ['name' => 'title', 'type' => 'string', 'nullable' => false, 'unique' => false, 'validation' => 'required|string|max:50'];
    expect($resolver->resolveFieldRules($field))->toBe('required|string|max:50');
});

test('infers required for non-nullable field', function () {
    $resolver = new ValidationRuleResolver;
    $field = ['name' => 'title', 'type' => 'string', 'nullable' => false, 'unique' => false, 'length' => 100, 'validation' => null];
    $rules = $resolver->resolveFieldRules($field);
    expect($rules)->toContain('required');
});

test('prepends sometimes for update request', function () {
    $resolver = new ValidationRuleResolver;
    $field = ['name' => 'title', 'type' => 'string', 'nullable' => false, 'unique' => false, 'length' => null, 'validation' => 'required|string'];
    $rules = $resolver->resolveFieldRules($field, forUpdate: true);
    expect($rules)->toStartWith('sometimes|');
});

test('infers email type rule', function () {
    $resolver = new ValidationRuleResolver;
    $field = ['name' => 'user_email', 'type' => 'email', 'nullable' => false, 'unique' => false, 'length' => null, 'validation' => null];
    $rules = $resolver->resolveFieldRules($field);
    expect($rules)->toContain('email');
});

// ── RelationshipResolver ──────────────────────────────────────────────────────

test('builds a hasMany method correctly', function () {
    $resolver = new RelationshipResolver;
    $rel = [
        'type' => 'hasMany', 'model' => 'Comment', 'name' => 'comments',
        'foreign_key' => null, 'local_key' => null, 'through' => null,
        'pivot_table' => null, 'pivot_fields' => [], 'morph_name' => null,
    ];
    $method = $resolver->buildMethod($rel, 'Post');
    expect($method)->toContain('public function comments()')
        ->and($method)->toContain('Comment::class');
});

test('builds a belongsToMany with pivot fields', function () {
    $resolver = new RelationshipResolver;
    $rel = [
        'type' => 'belongsToMany', 'model' => 'Tag', 'name' => 'tags',
        'foreign_key' => null, 'local_key' => null, 'through' => null,
        'pivot_table' => 'post_tag', 'pivot_fields' => ['position'], 'morph_name' => null,
    ];
    $method = $resolver->buildMethod($rel, 'Post');
    expect($method)->toContain("withPivot('position')")
        ->and($method)->toContain('withTimestamps');
});
