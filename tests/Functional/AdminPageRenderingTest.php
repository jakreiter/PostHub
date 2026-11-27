<?php

namespace App\Tests\Functional;

use App\Entity\Letter;
use App\Entity\LetterStatus;
use App\Entity\Location;
use App\Entity\Notification;
use App\Entity\Organization;
use App\Entity\ScanPlan;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminPageRenderingTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private array $metadata;
    private int $organizationId;
    private int $notificationId;
    private string $letterId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();

        $databaseName = $this->entityManager->getConnection()->getDatabase();
        if (!str_ends_with((string) $databaseName, '_test')) {
            throw new \RuntimeException(sprintf(
                'Functional tests must use a dedicated database ending in "_test"; got "%s".',
                $databaseName
            ));
        }

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($this->metadata);
        $schemaTool->createSchema($this->metadata);

        $admin = (new User())
            ->setEmail('admin@example.test')
            ->setFirstName('Test')
            ->setLastName('Admin')
            ->setEnabled(true)
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);

        $status = (new LetterStatus())->setName('In the office');
        $scanPlan = (new ScanPlan())->setName('No scan');
        $location = (new Location())->setName('Test location');
        $organization = (new Organization())
            ->setName('Test organization')
            ->setLocation($location)
            ->setScanPlan($scanPlan);
        $letter = (new Letter())
            ->setTitle('Test letter')
            ->setOrganization($organization)
            ->setStatus($status)
            ->setCreated(new \DateTime('2025-01-01 12:00:00'));
        $notification = (new Notification())
            ->setOrganization($organization)
            ->setTitle('Test notification');

        foreach ([$admin, $status, $scanPlan, $location, $organization, $letter, $notification] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

        $this->organizationId = $organization->getId();
        $this->notificationId = $notification->getId();
        $this->letterId = (string) $letter->getId();
        $this->client->loginUser($admin);
    }

    protected function tearDown(): void
    {
        if (isset($this->metadata) && static::$kernel !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            if ($entityManager->isOpen()) {
                (new SchemaTool($entityManager))->dropSchema($this->metadata);
                $entityManager->close();
            }
        }

        parent::tearDown();
    }

    public function testAdministrativeListPagesRenderSuccessfully(): void
    {
        $pages = [
            '/kadmin/letter/?sort=Letter.created&direction=desc',
            '/kadmin/user/?sort=User.created&direction=desc',
            '/kadmin/organization/',
            '/kadmin/location/',
            '/kadmin/scan_plan/',
            '/kadmin/import/letters1',
        ];

        foreach ($pages as $page) {
            $this->client->request('GET', $page);

            self::assertResponseIsSuccessful(sprintf('GET %s should render successfully.', $page));
            self::assertSelectorExists('h1', sprintf('GET %s should render a page heading.', $page));
        }
    }

    public function testNewLetterFormUsesTheRichParameterWithQueryPrecedence(): void
    {
        $path = '/kadmin/letter/new';

        $this->client->request('GET', $path);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form');
        self::assertSelectorNotExists('h1');

        $this->client->request('GET', $path.'?rich=1');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Create new letter');

        $this->client->request('POST', $path, ['rich' => '1']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Create new letter');

        $this->client->request('POST', $path.'?rich=0', ['rich' => '1']);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form');
        self::assertSelectorNotExists('h1');
    }

    public function testOrganizationAuditHistoryLoadsItsStylesheet(): void
    {
        $this->client->request('GET', '/audit/App-Entity-Organization/'.$this->organizationId);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('head link[rel="stylesheet"][href$="/bundles/dhauditor/app.css"]');
        self::assertSelectorExists('nav[aria-label="Breadcrumb"]');
        self::assertSelectorExists('.auditor-audit-history-entry time svg.h-4.w-4');
    }

    public function testLetterPaginationPreservesInvalidPageResponses(): void
    {
        $path = '/kadmin/letter/';

        $this->client->request('GET', $path.'?page=1');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', $path.'?page=invalid');
        self::assertResponseStatusCodeSame(500);

        $this->client->request('GET', $path.'?page[]=1');
        self::assertResponseStatusCodeSame(400);
    }

    public function testEntityRoutesResolveTheirExplicitIdentifiers(): void
    {
        $this->client->request('GET', '/kadmin/letter/show:'.$this->letterId);
        self::assertResponseIsSuccessful();

        $notifications = '/kadmin/organization/'.$this->organizationId.'/notification/';
        $this->client->request('GET', $notifications.$this->notificationId);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Test notification');

        $this->client->request('GET', $notifications.'0');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/org_'.$this->organizationId.'/letter_show:'.$this->letterId.'/');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/download/kadmin/delfile:'.$this->letterId, [
            '_method' => 'DELETE',
            '_token' => 'invalid',
        ]);
        self::assertResponseRedirects('/');

        $this->client->request('GET', '/kadmin/letter/show:'.$this->letterId);
        self::assertResponseIsSuccessful();
    }

    public function testUserCanOpenRoutesWithMappedEntitiesAfterLogin(): void
    {
        $organization = $this->entityManager->find(Organization::class, $this->organizationId);
        $owner = (new User())
            ->setEmail('owner@example.test')
            ->setFirstName('Test')
            ->setLastName('Owner')
            ->setEnabled(true)
            ->setRoles(['ROLE_USER'])
            ->setNewEmail('changed@example.test')
            ->setNewEmailToken('email-change-token')
            ->setPassResetToken('password-reset-token')
            ->setLastPassResetRequest(new \DateTime());
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $owner->setPassword($passwordHasher->hashPassword($owner, 'test-password'));
        $organization->setOwner($owner);
        $moderator = (new User())
            ->setEmail('moderator@example.test')
            ->setFirstName('Test')
            ->setLastName('Moderator')
            ->setEnabled(true)
            ->setRoles(['ROLE_USER', 'ROLE_LOCATION_MODERATOR'])
            ->setLocation($organization->getLocation());
        $this->entityManager->persist($owner);
        $this->entityManager->persist($moderator);
        $this->entityManager->flush();
        $ownerId = $owner->getId();

        $this->client->loginUser($moderator);
        $this->client->request('GET', '/download/letter:'.$this->letterId);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/kadmin/letter/show:'.$this->letterId);
        self::assertResponseStatusCodeSame(403);

        $this->client->restart();
        $this->client->request('POST', '/login', [
            '_username' => 'owner@example.test',
            '_password' => 'test-password',
        ]);
        self::assertResponseRedirects();

        $organizationPath = '/org_'.$this->organizationId;
        $pages = [
            $organizationPath.'/letters',
            $organizationPath.'/letter_show:'.$this->letterId.'/',
            $organizationPath.'/letter_order_scan:'.$this->letterId.'/',
            '/me/user/change_email_confirmation/i'.$ownerId.'/'.md5('email-change-token'),
        ];

        foreach ($pages as $page) {
            $this->client->request('GET', $page);
            self::assertResponseIsSuccessful(sprintf('GET %s should render successfully.', $page));
        }

        $this->client->request('GET', '/me/user/change_pass');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[type="password"]');

        $this->client->request('GET', '/pass_reset/i'.$ownerId.'/'.md5('password-reset-token'));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[type="password"]');

        $this->client->request('GET', '/download/letter:'.$this->letterId);
        self::assertResponseStatusCodeSame(404);
    }
}
