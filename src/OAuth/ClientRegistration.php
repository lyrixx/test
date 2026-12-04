<?php

namespace App\OAuth;

use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields of an RFC 7591 client registration request that the app reads. It ignores the others.
 */
final readonly class ClientRegistration
{
    /**
     * @param list<string> $redirectUris
     */
    public function __construct(
        #[SerializedName('redirect_uris')]
        #[Assert\Count(min: 1)]
        #[Assert\All([new Assert\Url(requireTld: false)])]
        public array $redirectUris,
        // The League bundle stores the client name in a 128 characters column.
        #[SerializedName('client_name')]
        #[Assert\Length(max: 128)]
        public string $clientName = 'MCP client',
    ) {
    }
}
