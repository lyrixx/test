<?php

namespace App\Controller;

use App\Security\AccessTokenHandler;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Minimal OAuth 2.1 authorization server for MCP clients: dynamic client registration and
 * authorization code with PKCE. Any client is accepted, without consent screen: local demo only.
 */
final class OAuthController extends AbstractController
{
    private const int CODE_TTL_IN_SECONDS = 60;

    public function __construct(
        private readonly AccessTokenHandler $accessTokenHandler,
        private readonly CacheItemPoolInterface $cache,
        #[Autowire(env: 'OAUTH_ISSUER')]
        private readonly string $issuer,
    ) {
    }

    #[Route('/.well-known/oauth-authorization-server', methods: ['GET'])]
    public function metadata(): JsonResponse
    {
        return $this->json([
            'issuer' => $this->issuer,
            'authorization_endpoint' => $this->issuer.'/authorize',
            'token_endpoint' => $this->issuer.'/token',
            'registration_endpoint' => $this->issuer.'/register',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
        ]);
    }

    #[Route('/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        return $this->json(['client_id' => bin2hex(random_bytes(16)), 'token_endpoint_auth_method' => 'none'] + $request->toArray(), 201);
    }

    #[Route('/authorize', methods: ['GET'])]
    public function authorize(
        #[CurrentUser] UserInterface $user,
        #[MapQueryParameter('redirect_uri')] string $redirectUri,
        #[MapQueryParameter('code_challenge')] string $codeChallenge,
        #[MapQueryParameter('code_challenge_method')] string $codeChallengeMethod,
        #[MapQueryParameter] ?string $state = null,
    ): RedirectResponse {
        if ('S256' !== $codeChallengeMethod) {
            throw new BadRequestHttpException('Only the "S256" code challenge method is supported.');
        }

        $code = bin2hex(random_bytes(32));
        $item = $this->cache->getItem(self::codeCacheKey($code))
            ->set(['user' => $user->getUserIdentifier(), 'code_challenge' => $codeChallenge])
            ->expiresAfter(self::CODE_TTL_IN_SECONDS);
        $this->cache->save($item);

        return $this->redirect($redirectUri.(str_contains($redirectUri, '?') ? '&' : '?').http_build_query(['code' => $code, 'state' => $state]));
    }

    #[Route('/token', methods: ['POST'])]
    public function token(Request $request): JsonResponse
    {
        $item = $this->cache->getItem(self::codeCacheKey($request->request->getString('code')));
        $this->cache->deleteItem($item->getKey());
        $codeVerifier = $request->request->getString('code_verifier');

        if ('authorization_code' !== $request->request->getString('grant_type')
            || !$item->isHit()
            || !hash_equals($item->get()['code_challenge'], sodium_bin2base64(hash('sha256', $codeVerifier, true), \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING))
        ) {
            return $this->json(['error' => 'invalid_grant'], 400);
        }

        return $this->json([
            'access_token' => $this->accessTokenHandler->issue($item->get()['user']),
            'token_type' => 'Bearer',
            'expires_in' => AccessTokenHandler::TTL_IN_SECONDS,
        ]);
    }

    // The code comes from the client: hashed, it cannot carry characters PSR-6 reserves.
    private static function codeCacheKey(string $code): string
    {
        return 'oauth_code.'.hash('sha256', $code);
    }
}
