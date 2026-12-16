<?php

use Hybrid\Events\Contracts\ShouldBeDiscovered;

it( 'has the ShouldBeDiscovered contract', function () {
    expect( interface_exists( ShouldBeDiscovered::class ) )->toBeTrue();
} );
