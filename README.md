# Hybrid Events

The Events package for Hybrid Core. It lets one part of your code announce that something happened (an event) and other parts react (listeners). It is a port of Laravel's `illuminate/events` v13.45.0.

## Requirements

* PHP 8.3 or newer.
* Hybrid Core 8.0, Hybrid Contracts 3.0 and Hybrid Tools 3.0.
* [Composer](https://getcomposer.org/) for managing PHP dependencies.

Optional packages:

| Package | Needed for |
| --- | --- |
| `themehybrid/hybrid-queue` | Queued listeners (listeners that implement `ShouldQueue`) |
| `themehybrid/hybrid-bus` and `themehybrid/hybrid-cache` | Unique and debounced queued listeners |
| `themehybrid/hybrid-broadcasting` | Events that implement `ShouldBroadcast` |

## Install

```sh
composer require themehybrid/hybrid-events
```

## Service provider

Hybrid Core registers `Hybrid\Events\EventServiceProvider` itself, so you do not register it. The provider binds one shared `Hybrid\Events\Dispatcher` as `events`. Hybrid Core also aliases it to `Hybrid\Events\Dispatcher` and `Hybrid\Contracts\Events\Dispatcher`.

The provider gives the dispatcher two resolvers:

* The queue resolver returns the app's `queue` binding. The dispatcher asks for it only when it queues a listener, so hybrid-queue stays optional.
* The transaction manager resolver returns the `db.transactions` binding if the app has one, and `null` if not.

The package has no config keys.

## Listen for an event

```php
use Hybrid\Events\Facades\Event;

Event::listen( OrderPlaced::class, SendReceipt::class );

Event::listen( function ( OrderPlaced $event ) {
	// ...
} );
```

A listener class has a `handle()` method that receives the event.

## Dispatch an event

Use the `event()` helper or the `Event` facade:

```php
use Hybrid\Events\Facades\Event;
use function Hybrid\Events\event;

event( new OrderPlaced( $order ) );
Event::dispatch( new OrderPlaced( $order ) );
```

Or add the `Hybrid\Events\Core\Dispatchable` trait to the event class:

```php
use Hybrid\Events\Core\Dispatchable;

class OrderPlaced {
	use Dispatchable;

	public function __construct( public $order ) {}
}

OrderPlaced::dispatch( $order );
```

The trait also has `dispatchIf()` and `dispatchUnless()`.

## Discover listeners

Discovery finds listener classes in a folder and registers them for you. It is off by default. Turn it on with `withEvents()` on Hybrid Core's `ApplicationBuilder`. It needs `symfony/finder`.

```php
->withEvents();                  // the app folder's Listeners
->withEvents( [ $folder ] );     // your own folder
->withEvents( false );           // off
```

To change the folders from code, call `EventServiceProvider::setEventDiscoveryPaths()`, `addEventDiscoveryPaths()` or `disableEventDiscovery()`. A subclass can override `shouldDiscoverEvents()` and `discoverEventsWithin()`. The result is cached per provider class in the events cache file.

To keep a listener out, implement `Hybrid\Events\Contracts\ShouldBeDiscovered` and return `false` from the static `shouldBeDiscovered()`.

## Queued listeners

A listener that implements `Hybrid\Queue\Contracts\ShouldQueue` is pushed onto the queue and runs later. Install `themehybrid/hybrid-queue` and set up a queue connection first.

```php
use Hybrid\Queue\Contracts\ShouldQueue;

class SendReceipt implements ShouldQueue {
	public function handle( OrderPlaced $event ) {
		// Runs from the queue.
	}
}
```

The dispatcher wraps the call in `Hybrid\Events\CallQueuedListener`. It reads the listener's queue options: the `backoff`, `tries`, `retryUntil`, `middleware` and `uniqueId` methods, and the attributes from hybrid-queue such as `#[Tries]` and `#[Timeout]`.

To queue a closure, wrap it with `queueable()`:

```php
use Hybrid\Events\Facades\Event;
use function Hybrid\Events\queueable;

Event::listen( queueable( function ( OrderPlaced $event ) {
	// Runs from the queue.
} )->onQueue( 'emails' )->delay( 60 ) );
```

`QueuedClosure` also has `onConnection()`, `onGroup()`, `withDeduplicator()` and `catch()`.

## After a database transaction commits

* A listener that implements `Hybrid\Events\Contracts\ShouldHandleEventsAfterCommit` waits for the open database transaction to commit.
* An event that implements `Hybrid\Events\Contracts\ShouldDispatchAfterCommit` is dispatched after the commit.
* A queued listener that implements `Hybrid\Queue\Contracts\ShouldQueueAfterCommit` is queued after the commit.

This needs a `db.transactions` binding, which hybrid-database provides. Without one, the events dispatch at once.

## Broadcasting

When an event implements `Hybrid\Broadcasting\Contracts\ShouldBroadcast`, the dispatcher passes it to the broadcast factory. This works once `themehybrid/hybrid-broadcasting` is installed.

An event that uses `Dispatchable` can also call `OrderPlaced::broadcast( $order )`, which broadcasts a new instance without dispatching it.

## Testing

This package has no `Event::fake()`. Laravel's `EventFake` is not ported. To test a listener, call it directly or register a closure listener and record the events it receives.

## Copyright and License

This project is licensed under the [GNU GPL](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), version 2 or later.

2008&thinsp;&ndash;&thinsp;2026 &copy; [Theme Hybrid](https://themehybrid.com).

## Third-Party Licenses

Hybrid Events utilizes code from the illuminate/events package.

Repository: https://github.com/illuminate/events

License: MIT License - <https://opensource.org/licenses/MIT>

Copyright (c) Taylor Otwell
