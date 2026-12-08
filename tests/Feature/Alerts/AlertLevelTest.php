<?php

declare(strict_types=1);

use Maarheeze\Compass\Alerts\AlertLevel;

test('and lower is the level itself and the levels below it', function (): void {
    $alertLevels = AlertLevel::WARNING->andLower();

    expect($alertLevels)
        ->toEqualCanonicalizing([AlertLevel::WARNING, AlertLevel::NOTICE]);
});

test('by severity is critical, warning, notice', function (): void {
    $alertLevels = AlertLevel::bySeverity();

    expect($alertLevels)
        ->toBe([AlertLevel::CRITICAL, AlertLevel::WARNING, AlertLevel::NOTICE]);
});

test('order puts critical before warning before notice', function (): void {
    $orders = [AlertLevel::CRITICAL->order(), AlertLevel::WARNING->order(), AlertLevel::NOTICE->order()];

    $sortedOrders = $orders;
    sort($sortedOrders);

    expect($orders)
        ->toBe($sortedOrders);
});
