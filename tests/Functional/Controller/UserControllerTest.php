<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use JsonException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\TransportException;
use Symfony\Component\Messenger\MessageBusInterface;

final class UserControllerTest extends WebTestCase
{
    private function validPayload(array $overrides = []): string
    {
        return json_encode(array_merge([
            'firstName' => 'John',
            'lastName' => 'Doe',
            'phoneNumbers' => ['+380971234567'],
        ], $overrides), \JSON_THROW_ON_ERROR);
    }

    private function postUser(string $payload): KernelBrowser
    {
        $client = self::createClient();
        $client->request('POST', '/user', [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        return $client;
    }

    // POST /user

    public function testCreateUserReturnsAccepted(): void
    {
        $client = $this->postUser($this->validPayload());

        self::assertResponseStatusCodeSame(Response::HTTP_ACCEPTED);
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Accepted', $body['message']);
    }

    public function testCreateUserReturnsUnprocessableOnInvalidPayload(): void
    {
        $this->postUser(json_encode(['firstName' => '', 'lastName' => 'Doe', 'phoneNumbers' => []], \JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testCreateUserRejectsInvalidPhoneFormat(): void
    {
        $this->postUser($this->validPayload(['phoneNumbers' => ['not-a-phone']]));

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testCreateUserRejectsDuplicatePhoneNumbers(): void
    {
        $this->postUser($this->validPayload(['phoneNumbers' => ['+380971234567', '+380971234567']]));

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testCreateUserReturnsServiceUnavailableWhenBusFails(): void
    {
        $client = self::createClient();

        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willThrowException(new TransportException('Redis down'));
        self::getContainer()->set('messenger.bus.default', $bus);

        $client->request('POST', '/user', [], [], ['CONTENT_TYPE' => 'application/json'], $this->validPayload());

        self::assertResponseStatusCodeSame(Response::HTTP_SERVICE_UNAVAILABLE);
    }

    // GET /user

    public function testGetUserListReturnsPaginatedResponse(): void
    {
        $client = self::createClient();
        $client->request('GET', '/user');

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('data', $body);
        self::assertIsArray($body['data']);
        self::assertArrayHasKey('meta', $body);
        self::assertArrayHasKey('total', $body['meta']);
        self::assertArrayHasKey('page', $body['meta']);
        self::assertArrayHasKey('limit', $body['meta']);
        self::assertArrayHasKey('pages', $body['meta']);
    }

    public function testGetUserListAcceptsSortAndPaginationParams(): void
    {
        $client = self::createClient();
        $client->request('GET', '/user?sortBy=firstName&direction=asc&page=1&limit=10');

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(1, $body['meta']['page']);
        self::assertSame(10, $body['meta']['limit']);
    }

    public function testGetUserListRejectsInvalidSortBy(): void
    {
        $client = self::createClient();
        $client->request('GET', '/user?sortBy=__evil__');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListRejectsInvalidDirection(): void
    {
        $client = self::createClient();
        $client->request('GET', '/user?direction=invalid');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListRejectsPageLessThanOne(): void
    {
        $client = self::createClient();
        $client->request('GET', '/user?page=0');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testGetUserListRejectsLimitOutOfRange(): void
    {
        $client = self::createClient();
        $client->request('GET', '/user?limit=9999');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
