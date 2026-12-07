<?php

declare(strict_types=1);

use Maarheeze\Compass\Collector\ServerMonitors\ServerMonitorOperator;

test('symbol is the comparison sign of the operator', function (ServerMonitorOperator $serverMonitorOperator, string $symbol): void {
    $operatorSymbol = $serverMonitorOperator->symbol();

    expect($operatorSymbol)
        ->toBe($symbol);
})->with([
    'greater than or equal' => [ServerMonitorOperator::GTE, '≥'],
    'less than or equal' => [ServerMonitorOperator::LTE, '≤'],
]);
