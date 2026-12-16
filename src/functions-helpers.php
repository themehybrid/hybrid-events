<?php

namespace Hybrid\Events;

use function Hybrid\app;

if ( ! function_exists( __NAMESPACE__ . '\\event' ) ) {
    /**
     * Dispatch an event and call the listeners.
     *
     * @param string|object $event
     * @param mixed         $payload
     * @param bool          $halt
     *
     * @return array|null
     */
    function event( ...$args ) {
        return app( 'events' )->dispatch( ...$args );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\queueable' ) ) {
    /**
     * Create a new queued Closure event listener.
     *
     * @param \Closure $closure
     */
    function queueable( \Closure $closure ): QueuedClosure {
        return new QueuedClosure( $closure );
    }
}
