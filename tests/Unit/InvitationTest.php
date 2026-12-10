<?php

use App\Models\Invitation;

it('expires after 7 days', function (): void {
    $this->freezeTime();

    $inv = Invitation::factory()->create();
    expect($inv->isExpired())->toBeFalse();

    $this->travel(7)->days();
    $this->travel(-1)->seconds();
    expect($inv->isExpired())->toBeFalse();

    $this->travel(1)->seconds();
    expect($inv->isExpired())->toBeTrue();

    $this->travelBack();
});
