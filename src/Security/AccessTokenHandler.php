<?php

namespace App\Security;

use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\ResourceServer;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Validates the access tokens of the League bundle. The firewall uses it instead of the
 * authenticator of the bundle, which does not send the RFC 9728 challenge MCP clients rely on.
 */
final readonly class AccessTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private ServerRequestFactoryInterface $requestFactory,
        private ResourceServer $resourceServer,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        // League only reads PSR-7 requests.
        $request = $this->requestFactory->createServerRequest('GET', '/')->withHeader('Authorization', 'Bearer '.$accessToken);

        try {
            $request = $this->resourceServer->validateAuthenticatedRequest($request);
        } catch (OAuthServerException $e) {
            throw new BadCredentialsException('Invalid access token.', 0, $e);
        }

        return new UserBadge($request->getAttribute('oauth_user_id'));
    }
}
