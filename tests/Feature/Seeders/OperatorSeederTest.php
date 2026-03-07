<?php

use App\Models\Operator;
use Database\Seeders\OperatorSeeder;

test('seeder creates 14 operators', function () {
    $this->seed(OperatorSeeder::class);

    expect(Operator::count())->toBe(14);
});

test('operators are distributed across 4 teams', function () {
    $this->seed(OperatorSeeder::class);

    expect(Operator::distinct()->count('team'))->toBe(4);
});

test('operators have unique badge numbers', function () {
    $this->seed(OperatorSeeder::class);

    expect(Operator::distinct()->count('badge_number'))->toBe(Operator::count());
});

test('operators have valid shift values', function () {
    $this->seed(OperatorSeeder::class);

    $validShifts = ['morning', 'afternoon', 'night'];

    Operator::all()->each(function (Operator $operator) use ($validShifts) {
        expect($operator->shift->value)->toBeIn($validShifts);
    });
});

test('seeder is idempotent', function () {
    $this->seed(OperatorSeeder::class);
    $this->seed(OperatorSeeder::class);

    expect(Operator::count())->toBe(14);
});
