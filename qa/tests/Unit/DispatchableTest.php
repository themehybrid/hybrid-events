<?php

namespace Hybrid\Broadcasting;

// Stand-in for hybrid-broadcasting's helper: hand back what it was given.
if ( ! function_exists( __NAMESPACE__ . '\\broadcast' ) ) {
    function broadcast( $event ) {
        return $event;
    }
}

namespace Hybrid\Events\Tests\Unit;

    use Hybrid\Events\Core\Dispatchable;

class DemoBroadcastEvent {

    use Dispatchable;

    public function __construct( public int $id ) {}
}

    it( 'broadcasts a new instance', function () {
        $event = DemoBroadcastEvent::broadcast( 7 );

        expect( $event )->toBeInstanceOf( DemoBroadcastEvent::class )
            ->and( $event->id )->toBe( 7 );
    } );
