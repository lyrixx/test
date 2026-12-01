<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HomeControllerTest extends WebTestCase
{
    public function testTheTransportCanBeMocked(): void
    {
        $client = self::createClient();

        /** @var MockHttpClient $transport */
        $transport = self::getContainer()->get('http_client.transport');
        $transport->setResponseFactory(new MockResponse('mocked'));

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSame('mocked', $client->getResponse()->getContent());
    }
}
