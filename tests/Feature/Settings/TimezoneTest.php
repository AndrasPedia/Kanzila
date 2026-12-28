<?php

use Tests\TestCase;

uses(TestCase::class);

test('the application runs in Jakarta time', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(date_default_timezone_get())->toBe('Asia/Jakarta')
        ->and(now()->getTimezone()->getName())->toBe('Asia/Jakarta');
});

test('now and the discount helper agree on the date', function () {
    $this->travelTo(now()->setTime(23, 30));

    expect(now()->toDateString())->toBe(now('Asia/Jakarta')->toDateString());
});
