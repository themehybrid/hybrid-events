<?php

namespace Hybrid\Events\Tests\Fixtures\Events;

class DemoEvent {

    public function __construct( public string $name = 'demo' ) {}

}
