<?php

declare(strict_types=1);

use Maarheeze\Compass\Collections\PullRequestCollection;
use Maarheeze\Compass\Models\PullRequest;
use Maarheeze\Compass\Models\PullRequestAssignee;

test('of pull requests keeps an assignee of one of the pull requests', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);

    $pullRequestAssigneesOfPullRequests = PullRequestAssignee::query()
        ->ofPullRequests(new PullRequestCollection([$pullRequest]))
        ->get();

    expect($pullRequestAssigneesOfPullRequests->sole()->is($pullRequestAssignee))
        ->toBeTrue();
});

test('of pull requests leaves out an assignee of another pull request', function (): void {
    PullRequestAssignee::factory()->create();

    $pullRequestAssigneesOfPullRequests = PullRequestAssignee::query()
        ->ofPullRequests(new PullRequestCollection([PullRequest::factory()->create()]))
        ->get();

    expect($pullRequestAssigneesOfPullRequests)
        ->toBeEmpty();
});

test('of pull requests matching keeps an assignee of a matching pull request', function (): void {
    $pullRequest = PullRequest::factory()->create();
    $pullRequestAssignee = PullRequestAssignee::factory()->create(['pull_request_id' => $pullRequest->id]);

    $pullRequestAssigneesOfMatchingPullRequests = PullRequestAssignee::query()
        ->ofPullRequestsMatching(PullRequest::query()->ofSource($pullRequest->source))
        ->get();

    expect($pullRequestAssigneesOfMatchingPullRequests->sole()->is($pullRequestAssignee))
        ->toBeTrue();
});

test('of pull requests matching leaves out an assignee of a pull request that does not match', function (): void {
    PullRequestAssignee::factory()->create();

    $pullRequestAssigneesOfMatchingPullRequests = PullRequestAssignee::query()
        ->ofPullRequestsMatching(PullRequest::query()->ofSource(fake()->unique()->slug()))
        ->get();

    expect($pullRequestAssigneesOfMatchingPullRequests)
        ->toBeEmpty();
});
