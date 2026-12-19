<?php

namespace App\Media;

use RuntimeException;

/**
 * A file that cannot be used, with a message for the person who uploaded it that says what to do instead.
 */
final class RefusedFile extends RuntimeException {}
