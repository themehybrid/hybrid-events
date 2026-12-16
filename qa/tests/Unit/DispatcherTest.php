<?php

use Hybrid\Events\Dispatcher;

it( 'dispatches to a listener', function () {
    $seen       = null;
    $dispatcher = new Dispatcher();

    $dispatcher->listen( 'demo', function ( $payload ) use ( &$seen ) {
        $seen = $payload;
    } );

    $dispatcher->dispatch( 'demo', [ 42 ] );

    expect( $seen )->toBe( 42 );
} );
