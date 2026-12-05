<?php

namespace App\Bas;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\NotFoundException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Throwable;

/**
 * Checks an API key before it is saved, by looking up the model Ibid uses.
 * That call is free and proves the key works and can reach the model.
 */
class KeyChecker
{
    /** @return string|null an error message, or null if the key works */
    public function problem(string $key): ?string
    {
        try {
            (new Client(apiKey: $key))->models->retrieve(config('bas.anthropic.model'));

            return null;
        } catch (AuthenticationException) {
            return 'Anthropic did not recognise this key.';
        } catch (PermissionDeniedException|NotFoundException) {
            return 'This key works, but cannot use '.config('bas.anthropic.model').'.';
        } catch (APIConnectionException) {
            return 'Could not reach Anthropic to check the key. Please try again.';
        } catch (Throwable $e) {
            report($e);

            return 'Could not check the key just now. Please try again.';
        }
    }
}
