<?php

/**
 * Each test gets its own base path and storage path under the system temp
 * folder, so no test sees another's config, cache or manifest files.
 */
if ( ! function_exists( 'hybrid_events_temp_dir' ) ) {
    function hybrid_events_temp_dir( string $name ): string {
        $dir = sys_get_temp_dir() . '/hybrid-events-qa/' . $name . '-' . bin2hex( random_bytes( 4 ) );

        mkdir( $dir, 0777, true );

        return $dir;
    }
}

/**
 * A storage path that can never be created: its parent is a file. The folder
 * name is unique, so tests never share it.
 */
function unwritable_storage_path(): string {
    $file = hybrid_events_temp_dir( 'blocker' ) . '/not-a-folder';
    file_put_contents( $file, 'x' );

    return $file . '/storage-' . bin2hex( random_bytes( 4 ) );
}

// NOT a static closure: Pest binds these closures to the TestCase instance.
uses()->beforeEach( function () {
    $this->basePath    = hybrid_events_temp_dir( 'base' );
    $this->storagePath = hybrid_events_temp_dir( 'storage' );

    $this->exceptionHandler = set_exception_handler( null );
    restore_exception_handler();
} )->afterEach( function () {
    // A booted app may register an exception handler; unwind to the one the
    // test started with so PHPUnit does not flag the test as risky.
    for ( $i = 0; $i < 10; $i++ ) {
        $current = set_exception_handler( null );
        restore_exception_handler();

        if ( $current === $this->exceptionHandler ) {
            break;
        }

        restore_exception_handler();
    }
} )->in( 'Unit' );
