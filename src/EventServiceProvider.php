<?php

namespace Hybrid\Events;

use Hybrid\Core\ServiceProvider;

class EventServiceProvider extends ServiceProvider {
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register() {
        $this->app->singleton( 'events', static fn( $app ) => ( new Dispatcher( $app ) )
            // Queued listeners need hybrid-queue's manager; it is resolved only when one is queued.
            ->setQueueResolver( static fn() => $app->make( 'queue' ) )
            ->setTransactionManagerResolver( static fn() => $app->bound( 'db.transactions' ) ? $app->make( 'db.transactions' ) : null ) );
    }
}
