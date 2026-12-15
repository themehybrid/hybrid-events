<?php

use Hybrid\Core\Application;
use Hybrid\Events\Discovery\EventServiceProvider;

/**
 * A theme-like folder: composer.json mapping QaPaths\ to inc/, an event and a listener for it.
 */
function qa_paths_theme(): string {
    $dir = str_replace( '\\', '/', hybrid_events_temp_dir( 'paths-theme' ) );

    mkdir( $dir . '/inc/Events', 0777, true );
    mkdir( $dir . '/inc/Listeners', 0777, true );

    file_put_contents( $dir . '/composer.json', json_encode( [ 'autoload' => [ 'psr-4' => [ 'QaPaths\\' => 'inc/' ] ] ] ) );
    file_put_contents( $dir . '/inc/Events/PathsOrderPaid.php', "<?php\nnamespace QaPaths\\Events;\nclass PathsOrderPaid {}\n" );
    file_put_contents( $dir . '/inc/Listeners/PathsSendInvoice.php', <<<'PHP'
<?php
namespace QaPaths\Listeners;
class PathsSendInvoice {
    public static int $handled = 0;
    public function handle( \QaPaths\Events\PathsOrderPaid $event ): void { ++static::$handled; }
}
PHP );

    return $dir;
}

beforeAll( function () {
    $GLOBALS['qa_paths_theme'] = qa_paths_theme();

    spl_autoload_register( static function ( string $class ) {
        if ( str_starts_with( $class, 'QaPaths\\' ) ) {
            require $GLOBALS['qa_paths_theme'] . '/inc/' . str_replace( '\\', '/', substr( $class, 8 ) ) . '.php';
        }
    } );
} );

afterEach( function () {
    ( fn() => [ static::$eventDiscoveryPaths = null, static::$shouldDiscoverEvents = true ] )
        ->bindTo( null, EventServiceProvider::class )();
} );

// WordPress hands a theme a path such as C:\www/.../themes/my-theme: not the file system's own spelling of it.
it( 'discovers listeners when the base path is not spelled like the real path', function ( Closure $spell ) {
    $theme = $GLOBALS['qa_paths_theme'];
    $base  = $spell( $theme );

    QaPaths\Listeners\PathsSendInvoice::$handled = 0;

    $app = new Application( $base );
    $app->useStoragePath( hybrid_events_temp_dir( 'paths-storage' ) );
    $app->useAppPath( $base . '/inc' );

    EventServiceProvider::setEventDiscoveryPaths( [ $base . '/inc/Listeners' ] );
    $app->register( EventServiceProvider::class );

    ob_start();
    $app->bootstrap();
    ob_end_clean();

    $app['events']->dispatch( new QaPaths\Events\PathsOrderPaid() );

    expect( QaPaths\Listeners\PathsSendInvoice::$handled )->toBe( 1 );
} )->with( [
    'with a dot segment'    => [ static fn( string $dir ) => $dir . '/inc/..' ],
    'with mixed separators' => [ static fn( string $dir ) => preg_replace( '#/#', '\\', $dir, 1 ) ],
] );
