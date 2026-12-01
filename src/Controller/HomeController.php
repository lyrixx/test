<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class HomeController
{
    #[Route('/')]
    public function __invoke(HttpClientInterface $httpClient): Response
    {
        return new Response($httpClient->request('GET', 'https://example.com/')->getContent());
    }
}
