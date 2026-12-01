<?php

declare(strict_types=1);

namespace Zan\DoctrineRestBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zan\DoctrineRestBundle\Api\Error;
use Zan\DoctrineRestBundle\Tests\Fixtures\DatabaseFixtures;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\Item;
use Zan\DoctrineRestBundle\Tests\Fixtures\Entity\RestrictedItem;

final class EntityControllerTest extends WebTestCase
{
    use DatabaseFixtures;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->resetDatabase(self::getContainer()->get(EntityManagerInterface::class));
    }

    public function testListRespectsPermissionsAndExposesOnlyEnabledFields(): void
    {
        $this->client->request('GET', $this->url(Item::class));
        self::assertResponseIsSuccessful();
        $body = $this->body();
        self::assertTrue($body['success']);
        self::assertSame(3, $body['total']);
        self::assertSame(['Alpha', 'Bravo', 'Charlie'], array_column($body['data'], 'name'));
        foreach ($body['data'] as $row) {
            self::assertArrayNotHasKey('secret', $row);
            self::assertArrayNotHasKey('visible', $row);
        }
    }

    public function testListSupportsFilteringSortingAndPagination(): void
    {
        $this->client->request('GET', $this->url(Item::class), [
            'filter' => json_encode([['property' => 'rank', 'operator' => '>=', 'value' => 20]], JSON_THROW_ON_ERROR),
            'sort' => json_encode([['property' => 'name', 'direction' => 'DESC']], JSON_THROW_ON_ERROR),
            'start' => 1, 'limit' => 1,
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame(2, $this->body()['total']);
        self::assertSame(['Bravo'], array_column($this->body()['data'], 'name'));
    }

    public function testEntityWithoutPermissionsReturnsTheApiErrorContract(): void
    {
        $this->client->request('GET', $this->url(RestrictedItem::class));
        self::assertResponseStatusCodeSame(500);
        self::assertFalse($this->body()['success']);
        self::assertSame(Error::NO_ENTITY_PERMISSIONS, $this->body()['errorCode']);
    }

    public function testAnonymousUserEndpointUsesTheRealSecurityService(): void
    {
        $this->client->request('GET', '/zan/drest/logged-in-user');
        self::assertResponseIsSuccessful();
        self::assertSame('zan.noLoggedInUser', $this->body()['code']);
    }

    public function testPermissionMetadataIsCalculatedForTheReturnedEntities(): void
    {
        $this->client->request('GET', $this->url(Item::class), ['includeMetadata' => 'permissions']);
        self::assertResponseIsSuccessful();
        self::assertSame([
            'editability' => ['default' => true],
            'deletability' => ['default' => true],
            'canCreateEntities' => true,
        ], $this->body()['metadata']);
    }

    private function url(string $entity): string
    {
        return '/zan/drest/entity/' . str_replace('\\', '.', $entity);
    }

    private function body(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
