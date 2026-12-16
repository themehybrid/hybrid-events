# Change Log

You can see the changes made via the [commit log](https://github.com/themehybrid/hybrid-events/commits/master) for the latest release.

## [2.0.0-alpha.1] - 2026-12-16

### Breaking

- **PHP 8.3 is the minimum version, with Hybrid Core 8.0, Hybrid Contracts 3.0 and Hybrid Tools 3.0.**
  - **You'll notice:** Composer refuses to install on PHP 8.2, or next to Hybrid Core 7.
  - **Fix:** run PHP 8.3 or newer and move to the new majors.
  - **Why:** Laravel 13, which this release tracks, requires PHP 8.3.

  Before (`composer.json` of 1.0.3):

  ```json
  "php": ">=8.2",
  "themehybrid/hybrid-contracts": "^2.0",
  "themehybrid/hybrid-core": "^7.0",
  "themehybrid/hybrid-tools": "^2.0"
  ```

  After:

  ```json
  "php": ">=8.3",
  "themehybrid/hybrid-contracts": "^3.0",
  "themehybrid/hybrid-core": "^8.0",
  "themehybrid/hybrid-tools": "^3.0"
  ```

- A listener that implements `ShouldQueue` is now pushed onto the queue. In 1.0.3 the dispatcher had no queue code, so such a listener ran at once, in the request.
  - **You'll notice:** the listener runs later, or not at all if no queue connection and worker or runner exist.
  - **Fix:** install `themehybrid/hybrid-queue` and set up a connection. To keep the old behavior, remove `ShouldQueue` from the listener.

  Before:

  ```php
  class SendReceipt implements \Hybrid\Queue\Contracts\ShouldQueue {
  ```

  After, to run in the request:

  ```php
  class SendReceipt {
  ```

- **`ShouldDispatchAfterCommit` and `ShouldHandleEventsAfterCommit` move to `Hybrid\Events\Contracts`.**
  - **You'll notice:** `Interface "Hybrid\Contracts\Events\ShouldDispatchAfterCommit" not found` once `hybrid-contracts` 3.0 is installed. The old names were in `hybrid-contracts` 2.x. 3.0 drops them with no alias. `Hybrid\Contracts\Events\Dispatcher` does not move.
  - **Fix:** change the import from `Hybrid\Contracts\Events\{name}` to `Hybrid\Events\Contracts\{name}`. The interface bodies are unchanged.
  - **Why:** `hybrid-contracts` now holds only the contracts Hybrid Core needs to boot. A package's own contracts ship with it.

  Before:

  ```php
  use Hybrid\Contracts\Events\ShouldDispatchAfterCommit;
  ```

  After:

  ```php
  use Hybrid\Events\Contracts\ShouldDispatchAfterCommit;
  ```

### Added

- Queued listeners. A listener that implements `Hybrid\Queue\Contracts\ShouldQueue` is pushed onto the queue (needs themehybrid/hybrid-queue). New classes: `CallQueuedListener`, `QueuedClosure` and `InvokeQueuedClosure`, and the `queueable()` helper.
- Listeners that implement `Hybrid\Events\Contracts\ShouldHandleEventsAfterCommit`, and events that implement `ShouldDispatchAfterCommit`, wait for the open database transaction to commit. `EventServiceProvider` passes the `db.transactions` binding to the dispatcher when the app has one.
- Events that implement `Hybrid\Broadcasting\Contracts\ShouldBroadcast` are passed to the broadcast factory once themehybrid/hybrid-broadcasting is installed.
- `Dispatchable::broadcast( ...$arguments )` creates the event with `new static( ...$arguments )` and passes it to `Hybrid\Broadcasting\broadcast()`. It needs themehybrid/hybrid-broadcasting. Without that package the call fails with an undefined-function error.
- Event listener discovery. `Hybrid\Events\Discovery\DiscoverEvents` and `Hybrid\Events\Discovery\EventServiceProvider` scan folders for listeners and cache the result in the events cache file. A listener opts out by implementing `Hybrid\Events\Contracts\ShouldBeDiscovered` with a static `shouldBeDiscovered(): bool`. Discovery is off until the app calls `withEvents()` on Hybrid Core's `ApplicationBuilder`, and it needs symfony/finder.

### Changed

- Sync with Laravel v13.45.0 (<https://github.com/laravel/framework/releases/tag/v13.45.0>). `Dispatcher::hasWildcardListeners()` uses `array_any()`, which hybrid-tools provides on PHP 8.3 through `symfony/polyfill-php84`.
- `EventServiceProvider` resolves the `queue` binding only when a listener is queued, so hybrid-queue stays optional.

## [1.0.3] - 2026-06-03

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v12.58.0
- sync with https://github.com/illuminate/events/releases/tag/v12.58.0
- lint php files
- Requires PHP 8.2 as minimum version
- Fix README, CONTRIBUTING typos

## [1.0.2] - 2024-08-01

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v11.18.1
- sync with https://github.com/illuminate/events/releases/tag/v11.18.1
- lint php files

## [1.0.1] - 2023-11-06

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v10.25.1
- sync with https://github.com/illuminate/events/releases/tag/v10.25.2

## [1.0.0] - 2023-08-23

## [1.0.0-alpha.2] - 2023-08-03

### Changed

- lint php files
- lint composer.json
- replace references to urls from http to https
- downgrade php version req from 8.1 -> 8.0

## [1.0.0-alpha.1] - 2023-02-01

### Added

- Launch.  Everything's new!
