<?php

namespace Hybrid\Events\Discovery;

use Hybrid\Core\ServiceProvider;
use Hybrid\Tools\LazyCollection;
use function Hybrid\base_path;

class EventServiceProvider extends ServiceProvider {

    /**
     * The event handler mappings for the application.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [];

    /**
     * The subscribers to register.
     *
     * @var array
     */
    protected $subscribe = [];

    /**
     * The model observers to register.
     *
     * @var array<string, string|object|array<int, string|object>>
     */
    protected $observers = [];

    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = true;

    /**
     * The configured event discovery paths.
     *
     * @var iterable<int, string>|null
     */
    protected static $eventDiscoveryPaths;

    /**
     * Register the application's event listeners.
     *
     * @return void
     */
    public function register() {
        $this->booting( function () {
            $events = $this->getEvents();

            // The app's own dispatcher, not the Event facade: the facade keeps one
            // dispatcher for every app, so a second app would get the wrong one.
            $dispatcher = $this->app['events'];

            foreach ( $events as $event => $listeners ) {
                foreach ( array_unique( $listeners, SORT_REGULAR ) as $listener ) {
                    $dispatcher->listen( $event, $listener );
                }
            }

            foreach ( $this->subscribe as $subscriber ) {
                $dispatcher->subscribe( $subscriber );
            }

            foreach ( $this->observers as $model => $observers ) {
                $model::observe( $observers );
            }
        } );
    }

    /**
     * Boot any application services.
     *
     * @return void
     */
    public function boot() {
    }

    /**
     * Get the events and handlers.
     *
     * @return array<string, array<int, string>>
     */
    public function listens() {
        return $this->listen;
    }

    /**
     * Get the discovered events and listeners for the application.
     *
     * Discovered events are cached per provider class in the events cache file,
     * which is written whenever a writable storage folder exists. The $listen
     * property is always read live.
     *
     * @return array
     */
    public function getEvents() {
        return array_merge_recursive(
            $this->cachedOrDiscoveredEvents(),
            $this->listens()
        );
    }

    /**
     * Get the discovered events from the cache, discovering and caching them when missing.
     *
     * @return array
     */
    protected function cachedOrDiscoveredEvents() {
        // Debug mode (themes often tie app.debug to WP_DEBUG): scan every request so new listeners show up.
        if ( $this->app->hasDebugModeEnabled() ) {
            return $this->discoveredEvents();
        }

        $path = $this->app->getCachedEventsPath();

        if ( $this->app->eventsAreCached() ) {
            $cache = require $path;

            if ( is_array( $cache ) && isset( $cache[ static::class ] ) ) {
                return $cache[ static::class ];
            }
        }

        $events = $this->discoveredEvents();

        // Folder not writable (storage or a HYBRID_CORE_EVENTS_CACHE override): keep the map in memory for this request only.
        if ( is_dir( dirname( $path ) ) && is_writable( dirname( $path ) ) ) {
            $cache                  = is_file( $path ) ? (array) require $path : [];
            $cache[ static::class ] = $events;

            $this->app['files']->replace( $path, '<?php return ' . var_export( $cache, true ) . ';' . PHP_EOL );
        }

        return $events;
    }

    /**
     * Get the discovered events for the application.
     *
     * @return array
     */
    protected function discoveredEvents() {
        return $this->shouldDiscoverEvents()
            ? $this->discoverEvents()
            : [];
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents() {
        return get_class( $this ) === __CLASS__ && static::$shouldDiscoverEvents === true;
    }

    /**
     * Discover the events and listeners for the application.
     *
     * @return array
     */
    public function discoverEvents() {
        return ( new LazyCollection( $this->discoverEventsWithin() ) )
            ->flatMap( static fn( $directory ) => glob( $directory, GLOB_ONLYDIR ) )
            ->reject( static fn( $directory ) => ! is_dir( $directory ) )
            ->pipe( fn( $directories ) => DiscoverEvents::within(
                $directories->all(),
                $this->eventDiscoveryBasePath()
            ) );
    }

    /**
     * Get the listener directories that should be used to discover events.
     *
     * @return iterable<int, string>
     */
    protected function discoverEventsWithin() {
        return static::$eventDiscoveryPaths ?: [
            $this->app->path( 'Listeners' ),
        ];
    }

    /**
     * Add the given event discovery paths to the application's event discovery paths.
     *
     * @param string|iterable<int, string> $paths
     *
     * @return void
     */
    public static function addEventDiscoveryPaths( iterable|string $paths ) {
        static::$eventDiscoveryPaths = ( new LazyCollection( static::$eventDiscoveryPaths ) )
            ->merge( is_string( $paths ) ? [ $paths ] : $paths )
            ->unique()
            ->values();
    }

    /**
     * Set the globally configured event discovery paths.
     *
     * @param iterable<int, string> $paths
     *
     * @return void
     */
    public static function setEventDiscoveryPaths( iterable $paths ) {
        static::$eventDiscoveryPaths = $paths;
    }

    /**
     * Get the base path to be used during event discovery.
     *
     * @return string
     */
    protected function eventDiscoveryBasePath() {
        return base_path();
    }

    /**
     * Disable event discovery for the application.
     *
     * @return void
     */
    public static function disableEventDiscovery() {
        static::$shouldDiscoverEvents = false;
    }

}
