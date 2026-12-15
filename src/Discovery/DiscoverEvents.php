<?php

namespace Hybrid\Events\Discovery;

use Hybrid\Events\Contracts\ShouldBeDiscovered;
use Hybrid\Tools\Arr;
use Hybrid\Tools\Collection;
use Hybrid\Tools\Reflection\Reflector;
use Hybrid\Tools\Str;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use SplFileInfo;
use Symfony\Component\Finder\Finder;
use function Hybrid\app;

class DiscoverEvents {

    /**
     * The callback to be used to guess class names.
     *
     * @var (callable(SplFileInfo, string): class-string)|null
     */
    public static $guessClassNamesUsingCallback;

    /**
     * Get all of the events and listeners by searching the given listener directory.
     *
     * @param array<int, string>|string $listenerPath
     * @param string                    $basePath
     *
     * @return array
     */
    public static function within( $listenerPath, $basePath ) {
        if ( Arr::wrap( $listenerPath ) === [] ) {
            return [];
        }

        $listeners = new Collection( static::getListenerEvents(
            Finder::create()->files()->in( $listenerPath ), $basePath
        ) );

        $discoveredEvents = [];

        foreach ( $listeners as $listener => $events ) {
            foreach ( $events as $event ) {
                if ( ! isset( $discoveredEvents[ $event ] ) ) {
                    $discoveredEvents[ $event ] = [];
                }

                $discoveredEvents[ $event ][] = $listener;
            }
        }

        return $discoveredEvents;
    }

    /**
     * Get all of the listeners and their corresponding events.
     *
     * @param iterable<string, SplFileInfo> $listeners
     * @param string                        $basePath
     *
     * @return array
     */
    protected static function getListenerEvents( $listeners, $basePath ) {
        $listenerEvents = [];

        foreach ( $listeners as $listener ) {
            try {
                $listener = new ReflectionClass(
                    static::classFromFile( $listener, $basePath )
                );
            } catch ( ReflectionException ) {
                continue;
            }

            if ( ! $listener->isInstantiable() ) {
                continue;
            }

            if ( $listener->implementsInterface( ShouldBeDiscovered::class ) &&
                $listener->getName()::shouldBeDiscovered() === false ) {
                continue;
            }

            foreach ( $listener->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
                if ( ( ! Str::is( 'handle*', $method->name ) && ! Str::is( '__invoke', $method->name ) ) ||
                    ! isset( $method->getParameters()[0] ) ) {
                    continue;
                }

                $listenerEvents[ $listener->name . '@' . $method->name ] =
                                Reflector::getParameterClassNames( $method->getParameters()[0] );
            }
        }

        return array_filter( $listenerEvents );
    }

    /**
     * Extract the class name from the given file path.
     *
     * @param \SplFileInfo $file
     * @param string       $basePath
     *
     * @return class-string
     */
    protected static function classFromFile( SplFileInfo $file, $basePath ) {
        if ( static::$guessClassNamesUsingCallback ) {
            return call_user_func( static::$guessClassNamesUsingCallback, $file, $basePath );
        }

        // WordPress passes paths like C:\www/...; compare the real spellings of both.
        $basePath = realpath( $basePath ) ?: $basePath;

        $class = trim( Str::replaceFirst( $basePath, '', $file->getRealPath() ), DIRECTORY_SEPARATOR );

        return ucfirst( Str::camel( str_replace(
            [ DIRECTORY_SEPARATOR, ucfirst( basename( app()->path() ) ) . '\\' ],
            [ '\\', app()->getNamespace() ],
            ucfirst( Str::replaceLast( '.php', '', $class ) )
        ) ) );
    }

    /**
     * Specify a callback to be used to guess class names.
     *
     * @param callable(SplFileInfo, string): class-string $callback
     *
     * @return void
     */
    public static function guessClassNamesUsing( callable $callback ) {
        static::$guessClassNamesUsingCallback = $callback;
    }

}
