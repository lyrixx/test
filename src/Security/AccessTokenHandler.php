<?php

namespace App\Security;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Opaque access tokens, kept in the cache until they expire.
 */
final readonly class AccessTokenHandler implements AccessTokenHandlerInterface
{
    public const int TTL_IN_SECONDS = 86400;

    public function __construct(
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function issue(string $userIdentifier): string
    {
        $accessToken = bin2hex(random_bytes(32));
        $this->cache->save($this->cache->getItem(self::cacheKey($accessToken))->set($userIdentifier)->expiresAfter(self::TTL_IN_SECONDS));

        return $accessToken;
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $item = $this->cache->getItem(self::cacheKey($accessToken));
        if (!$item->isHit()) {
            throw new BadCredentialsException('Invalid access token.');
        }

        return new UserBadge($item->get());
    }

    // The token comes from the client: hashed, it cannot carry characters PSR-6 reserves.
    private static function cacheKey(string $accessToken): string
    {
        return 'oauth_access_token.'.hash('sha256', $accessToken);
    }
}
