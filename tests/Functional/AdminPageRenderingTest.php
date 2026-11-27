<?php

namespace App\Tests\Functional;

use App\Entity\Letter;
use App\Entity\LetterStatus;
use App\Entity\Location;
use App\Entity\Organization;
use App\Entity\ScanPlan;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class AdminPageRenderingTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private array $metadata;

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

        foreach ([$admin, $status, $scanPlan, $location, $organization, $letter] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();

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
        ];

        foreach ($pages as $page) {
            $this->client->request('GET', $page);

            self::assertResponseIsSuccessful(sprintf('GET %s should render successfully.', $page));
            self::assertSelectorExists('h1', sprintf('GET %s should render a page heading.', $page));
        }
    }
}
