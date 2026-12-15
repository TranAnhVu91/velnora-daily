<?php

namespace App\Exceptions;

use DomainException;

/** Cùng idempotency key/reference nhưng payload khác bản ghi gốc (HTTP 409 ở tầng API). */
class IdempotencyConflictException extends DomainException {}
