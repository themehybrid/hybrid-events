<?php

use Hybrid\Core\Application;
use Hybrid\Events\Discovery\DiscoverEvents;
use Hybrid\Events\Discovery\EventServiceProvider;
use Hybrid\Events\Tests\Fixtures\Events\DemoEvent;
use Hybrid\Events\Tests\Fixtures\Listeners\DemoListener;

/**
 * Discovers the qa fixture listeners and counts how often it scans for them.
 */
class QaEventServiceProvider extends EventServiceProvider {

    public static int $scans = 0;

    public function shouldDiscoverEvents() {
        return true;
    }

    public function discoverEvents() {
        ++static::$scans;

        return parent::discoverEvents();
    }

    protected function discoverEventsWithin() {
        return [ dirname( __DIR__ ) . '/Fixtures/Listeners' ];
    }

    protected function eventDiscoveryBasePath() {
        return dirname( __DIR__ );
    }

}

/**
 * A second provider, so the cache must hold one entry per provider.
 */
class QaOtherEventServiceProvider extends QaEventServiceProvider {

}

function qa_events_app( string $base, string $storage, array $providers = [ QaEventServiceProvider::class ] ): Application {
    $app = Application::configure( $base )->withStoragePath( $storage )->create();

    foreach ( $providers as $provider ) {
        $app->register( $provider );
    }

    ob_start();
    $app->bootstrap();
    ob_end_clean();

    return $app;
}

beforeEach( function () {
    DemoListener::$handled         = [];
    QaEventServiceProvider::$scans = 0;

    // The fixtures live under qa/tests, mapped to Hybrid\Events\Tests\.
    DiscoverEvents::guessClassNamesUsing( static function ( SplFileInfo $file, string $basePath ) {
        $relative = trim( substr( $file->getRealPath(), strlen( realpath( $basePath ) ) ), DIRECTORY_SEPARATOR );

        return 'Hybrid\\Events\\Tests\\' . str_replace( DIRECTORY_SEPARATOR, '\\', substr( $relative, 0, -4 ) );
    } );
} );

afterEach( function () {
    DiscoverEvents::$guessClassNamesUsingCallback = null;
} );

it( 'finds a listener by the event type of its handle() method', function () {
    $app = qa_events_app( $this->basePath, $this->storagePath );

    $app['events']->dispatch( new DemoEvent( 'found' ) );

    expect( DemoListener::$handled )->toBe( [ 'found' ] );
} );

it( 'writes the discovered events to the events cache', function () {
    $app = qa_events_app( $this->basePath, $this->storagePath );

    $cache = require $app->getCachedEventsPath();

    expect( $cache[ QaEventServiceProvider::class ] )
        ->toBe( [ DemoEvent::class => [ DemoListener::class . '@handle' ] ] );
} );

it( 'neither reads nor writes the events cache in debug mode', function () {
    qa_events_app( $this->basePath, $this->storagePath );
    QaEventServiceProvider::$scans = 0;

    $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $app->register( QaEventServiceProvider::class );
    $app->beforeBootstrapping( \Hybrid\Core\Bootstrap\BootProviders::class, static fn( $app ) => $app['config']->set( 'app.debug', true ) );
    unlink( $app->getCachedEventsPath() );

    ob_start();
    $app->bootstrap();
    ob_end_clean();
    $app['events']->dispatch( new DemoEvent( 'debug' ) );

    expect( QaEventServiceProvider::$scans )->toBe( 1 )
        ->and( is_file( $app->getCachedEventsPath() ) )->toBeFalse()
        ->and( DemoListener::$handled )->toBe( [ 'debug' ] );
} );

it( 'reads the cache on the next request without scanning', function () {
    qa_events_app( $this->basePath, $this->storagePath );
    QaEventServiceProvider::$scans = 0;

    $app = qa_events_app( $this->basePath, $this->storagePath );
    $app['events']->dispatch( new DemoEvent( 'cached' ) );

    expect( QaEventServiceProvider::$scans )->toBe( 0 )
        ->and( DemoListener::$handled )->toBe( [ 'cached' ] );
} );

it( 'keeps one cache entry per provider', function () {
    $app = qa_events_app( $this->basePath, $this->storagePath, [ QaEventServiceProvider::class, QaOtherEventServiceProvider::class ] );

    $cache = require $app->getCachedEventsPath();

    expect( array_keys( $cache ) )->toEqualCanonicalizing( [ QaEventServiceProvider::class, QaOtherEventServiceProvider::class ] );
} );

it( 'still dispatches when no storage folder is writable', function () {
    $storage = unwritable_storage_path();

    $app = qa_events_app( $this->basePath, $storage );
    $app['events']->dispatch( new DemoEvent( 'memory' ) );

    expect( $app->writableStoragePath() )->toBeNull()
        ->and( DemoListener::$handled )->toBe( [ 'memory' ] )
        ->and( file_exists( $app->getCachedEventsPath() ) )->toBeFalse();
} );

it( 'keeps events in memory when HYBRID_CORE_EVENTS_CACHE points at a read-only folder', function () {
    $_ENV['HYBRID_CORE_EVENTS_CACHE'] = unwritable_storage_path() . '/events.php';

    $errors   = [];
    $previous = error_reporting( E_ALL );
    set_error_handler( static function ( $no, $message ) use ( &$errors ) {
        if ( error_reporting() & $no ) {
            $errors[] = $message;
        }

        return true;
    } );

    try {
        $app = qa_events_app( $this->basePath, $this->storagePath );
        $app['events']->dispatch( new DemoEvent( 'override' ) );
    } finally {
        restore_error_handler();
        error_reporting( $previous );
        unset( $_ENV['HYBRID_CORE_EVENTS_CACHE'] );
    }

    expect( $errors )->toBe( [] )
        ->and( DemoListener::$handled )->toBe( [ 'override' ] );
} );
