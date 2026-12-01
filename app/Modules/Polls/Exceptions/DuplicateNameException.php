<?php

namespace App\Modules\Polls\Exceptions;

use RuntimeException;

/**
 * A vote without an email address uses a name that already voted in this poll.
 * Without an address there is no other way to spot a second vote by the same person.
 */
final class DuplicateNameException extends RuntimeException {}
