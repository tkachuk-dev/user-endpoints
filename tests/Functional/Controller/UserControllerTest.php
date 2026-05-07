<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UserControllerTest extends WebTestCase
{
    public function testCreateUserReturnsAccepted(): void
    {
        $client = self::createClient();
        $client->request(
            'POST',
            '/user',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'firstName' => 'John',
                'lastName' => 'Doe',
                'phoneNumbers' => ['+380971234567'],
            ], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(Response::HTTP_ACCEPTED);
        $this->assertJson($client->getResponse()->getContent());

        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Accepted', $body['message']);
    }

    public function testCreateUserReturnsUnprocessableOnInvalidPayload(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/user',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['firstName' => '', 'lastName' => 'Doe', 'phoneNumbers' => []], \JSON_THROW_ON_ERROR),
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testCreateUserRejectsInvalidPhoneFormat(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/user',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'firstName' => 'John',
                'lastName' => 'Doe',
                'phoneNumbers' => ['not-a-phone'],
            ], \JSON_THROW_ON_ERROR),
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListReturnsPaginatedResponse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user');

        $this->assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertIsArray($body['data']);
        $this->assertArrayHasKey('meta', $body);
        $this->assertArrayHasKey('total', $body['meta']);
        $this->assertArrayHasKey('page', $body['meta']);
        $this->assertArrayHasKey('limit', $body['meta']);
        $this->assertArrayHasKey('pages', $body['meta']);
    }

    public function testGetUserListAcceptsSortAndPaginationParams(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user?sortBy=firstName&direction=asc&page=1&limit=10');

        $this->assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame(1, $body['meta']['page']);
        $this->assertSame(10, $body['meta']['limit']);
    }

    public function testGetUserListRejectsInvalidSortBy(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user?sortBy=__evil__');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListRejectsInvalidDirection(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user?direction=invalid');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListRejectsPageLessThanOne(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user?page=0');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListRejectsLimitOutOfRange(): void
    {
        $client = static::createClient();
        $client->request('GET', '/user?limit=9999');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
