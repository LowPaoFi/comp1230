<?php
declare(strict_types=1);

/**
 * Match a route pattern such as '/groups/{id}/edit' against a path.
 * {id} must be digits only (ctype_digit) before it is turned into an int.
 *
 * @return array<int,int>|null  the ids found, or null when the path does not match
 */
function matchRoute(string $pattern, string $path): ?array
{
    $patternParts = explode('/', trim($pattern, '/'));
    $pathParts = explode('/', trim($path, '/'));
    if (count($patternParts) !== count($pathParts)) {
        return null;
    }

    $ids = [];
    foreach ($patternParts as $i => $part) {
        if ($part === '{id}') {
            if (!ctype_digit($pathParts[$i])) {
                return null;
            }
            $ids[] = (int) $pathParts[$i];
        } elseif ($part !== $pathParts[$i]) {
            return null;
        }
    }
    return $ids;
}
