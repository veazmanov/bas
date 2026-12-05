<?php

namespace App\Bas;

use RuntimeException;

/** The user has no API key, or Anthropic rejected it: send them to Settings. */
class MissingApiKey extends RuntimeException {}
