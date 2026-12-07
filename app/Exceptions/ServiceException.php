<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown by services when an action is not allowed (e.g. deleting a category that has products).
 * Rendered in bootstrap/app.php as: redirect back + error toast with this message.
 */
class ServiceException extends RuntimeException {}
