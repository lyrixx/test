<?php

namespace App\Controller;

use App\OAuth\ClientRegistration;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\Model\Client;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * What MCP clients need on top of the League bundle, which serves /authorize and /token:
 * the authorization server metadata (RFC 8414) and dynamic client registration (RFC 7591).
 */
final class OAuthController extends AbstractController
{
    public function __construct(
        private readonly ClientManagerInterface $clientManager,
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
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
        ]);
    }

    // Registers a public client: it has no secret and proves itself with PKCE.
    #[Route('/register', methods: ['POST'])]
    public function register(#[MapRequestPayload] ClientRegistration $registration): JsonResponse
    {
        $client = new Client($registration->clientName, bin2hex(random_bytes(16)), null);
        $client->setRedirectUris(...array_map(static fn (string $uri): RedirectUri => new RedirectUri($uri), $registration->redirectUris));
        $this->clientManager->save($client);

        return $this->json([
            'client_id' => $client->getIdentifier(),
            'client_name' => $client->getName(),
            'redirect_uris' => $registration->redirectUris,
            'token_endpoint_auth_method' => 'none',
        ], 201);
    }
}
