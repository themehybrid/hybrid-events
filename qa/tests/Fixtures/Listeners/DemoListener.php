<?php

namespace Hybrid\Events\Tests\Fixtures\Listeners;

use Hybrid\Events\Tests\Fixtures\Events\DemoEvent;

class DemoListener {

    public static array $handled = [];

    public function handle( DemoEvent $event ): void {
        static::$handled[] = $event->name;
    }

}
