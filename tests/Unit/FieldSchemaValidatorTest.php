<?php

use App\Services\FieldSchemaValidator;

beforeEach(function () {
    $this->validator = new FieldSchemaValidator;
});

test('valid schema with text field passes validation', function () {
    $schema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];

    expect($this->validator->validate($schema))->toBeEmpty();
});

test('valid schema with select field and options passes', function () {
    $schema = [
        ['key' => 'status', 'type' => 'select', 'label' => 'Status', 'required' => true, 'sort_order' => 1, 'options' => ['Open', 'Closed']],
    ];

    expect($this->validator->validate($schema))->toBeEmpty();
});

test('valid schema with combobox field options and allow_custom passes', function () {
    $schema = [
        ['key' => 'officer', 'type' => 'combobox', 'label' => 'Officer', 'required' => false, 'sort_order' => 1, 'options' => [], 'allow_custom' => true],
    ];

    expect($this->validator->validate($schema))->toBeEmpty();
});

test('valid schema with photo field passes', function () {
    $schema = [
        ['key' => 'photo_scene', 'type' => 'photo', 'label' => 'Scene Photo', 'required' => false, 'sort_order' => 1],
    ];

    expect($this->validator->validate($schema))->toBeEmpty();
});

test('schema with missing key fails', function () {
    $schema = [
        ['type' => 'text', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("missing required key 'key'");
});

test('schema with missing type fails', function () {
    $schema = [
        ['key' => 'name', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("missing required key 'type'");
});

test('schema with missing label fails', function () {
    $schema = [
        ['key' => 'name', 'type' => 'text', 'required' => true, 'sort_order' => 1],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("missing required key 'label'");
});

test('schema with missing required fails', function () {
    $schema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'sort_order' => 1],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("missing required key 'required'");
});

test('schema with missing sort_order fails', function () {
    $schema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("missing required key 'sort_order'");
});

test('schema with invalid type value fails', function () {
    $schema = [
        ['key' => 'name', 'type' => 'invalid_type', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain('invalid type');
});

test('schema with duplicate keys fails', function () {
    $schema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
        ['key' => 'name', 'type' => 'text', 'label' => 'Name Again', 'required' => false, 'sort_order' => 2],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain('duplicate key');
});

test('select field without options fails', function () {
    $schema = [
        ['key' => 'status', 'type' => 'select', 'label' => 'Status', 'required' => true, 'sort_order' => 1],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("requires an 'options' array");
});

test('combobox field without allow_custom fails', function () {
    $schema = [
        ['key' => 'officer', 'type' => 'combobox', 'label' => 'Officer', 'required' => false, 'sort_order' => 1, 'options' => []],
    ];

    $errors = $this->validator->validate($schema);

    expect($errors)->not->toBeEmpty()
        ->and($errors[0])->toContain("requires 'allow_custom' boolean");
});

test('isValid returns true for valid schema false for invalid', function () {
    $validSchema = [
        ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];

    $invalidSchema = [
        ['type' => 'text', 'label' => 'Name', 'required' => true, 'sort_order' => 1],
    ];

    expect($this->validator->isValid($validSchema))->toBeTrue()
        ->and($this->validator->isValid($invalidSchema))->toBeFalse();
});

test('empty schema is valid', function () {
    expect($this->validator->validate([]))->toBeEmpty()
        ->and($this->validator->isValid([]))->toBeTrue();
});
