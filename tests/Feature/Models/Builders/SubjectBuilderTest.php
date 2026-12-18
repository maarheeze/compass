<?php

declare(strict_types=1);

use Maarheeze\Compass\Models\Alert;
use Maarheeze\Compass\Models\AlertCheck;
use Maarheeze\Compass\Models\Repository;

test('of subject keeps a check of the subject', function (): void {
    $alertCheck = AlertCheck::factory()->create();

    $alertChecksOfSubject = AlertCheck::query()
        ->ofSubject($alertCheck->subject)
        ->get();

    expect($alertChecksOfSubject->sole()->is($alertCheck))
        ->toBeTrue();
});

test('of subject leaves out a check of another subject', function (): void {
    AlertCheck::factory()->create();
    $repository = Repository::factory()->create();

    $alertChecksOfSubject = AlertCheck::query()
        ->ofSubject($repository)
        ->get();

    expect($alertChecksOfSubject)
        ->toBeEmpty();
});

test('of subject keeps an alert of the subject', function (): void {
    $repository = Repository::factory()->create();
    $repositoryAlert = Alert::factory()
        ->repositoryMissing()
        ->for($repository, 'subject')
        ->create();

    $alertsOfSubject = Alert::query()
        ->ofSubject($repository)
        ->get();

    expect($alertsOfSubject->sole()->is($repositoryAlert))
        ->toBeTrue();
});

test('of subject leaves out the alerts of another subject', function (): void {
    Alert::factory()
        ->repositoryMissing()
        ->create();

    $alertsOfSubject = Alert::query()
        ->ofSubject(Repository::factory()->create())
        ->get();

    expect($alertsOfSubject)
        ->toBeEmpty();
});
