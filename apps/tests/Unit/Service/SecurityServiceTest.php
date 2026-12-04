<?php

declare(strict_types=1);

namespace Labstag\Tests\Unit\Service;

use Labstag\Entity\BanIp;
use Labstag\Repository\BanIpRepository;
use Labstag\Repository\HttpErrorLogsRepository;
use Labstag\Repository\RedirectionRepository;
use Labstag\Service\FileService;
use Labstag\Service\NotificationService;
use Labstag\Service\SecurityService;
use Labstag\Service\SiteService;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

final class SecurityServiceTest extends TestCase
{
    #[Test]
    #[Group('unit')]
    public function addBanIgnoresWhitelistedIp(): void
    {
        $whitelist = tempnam(sys_get_temp_dir(), 'wl');
        file_put_contents((string) $whitelist, "1.2.3.4\n");

        $fileService = $this->createStub(FileService::class);
        $fileService->method('getFileInAdapter')->willReturn($whitelist);

        $banIpRepository = $this->createMock(BanIpRepository::class);
        $banIpRepository->expects($this->never())->method('save');
        $banIpRepository->method('findOneBy')->willReturn(null);

        $service = new SecurityService(
            $this->createStub(Security::class),
            $this->createStub(SiteService::class),
            new RequestStack(),
            $fileService,
            $banIpRepository,
            $this->createStub(RedirectionRepository::class),
            $this->createStub(HttpErrorLogsRepository::class),
            $this->createStub(NotificationService::class),
        );

        $service->addBan('1.2.3.4');

        unlink((string) $whitelist);
    }

    #[Test]
    #[Group('unit')]
    public function addBanIgnoresZeroIp(): void
    {
        $banIpRepository = $this->createMock(BanIpRepository::class);
        $banIpRepository->expects($this->never())->method('save');
        $banIpRepository->method('findOneBy')->willReturn(null);

        $service = new SecurityService(
            $this->createStub(Security::class),
            $this->createStub(SiteService::class),
            new RequestStack(),
            $this->createStub(FileService::class),
            $banIpRepository,
            $this->createStub(RedirectionRepository::class),
            $this->createStub(HttpErrorLogsRepository::class),
            $this->createStub(NotificationService::class),
        );

        $service->addBan('0.0.0.0');
    }

    #[Test]
    #[Group('unit')]
    public function addBanSetsReasonAndAutomatic(): void
    {
        $emptyWhitelist = tempnam(sys_get_temp_dir(), 'wl');
        file_put_contents((string) $emptyWhitelist, '');

        $fileService = $this->createStub(FileService::class);
        $fileService->method('getFileInAdapter')->willReturn($emptyWhitelist);

        $banIpRepository = $this->createMock(BanIpRepository::class);
        $banIpRepository->method('findOneBy')->willReturn(null);
        $banIpRepository->expects($this->once())->method('save')->willReturnCallback(
            static function (BanIp $banIp): void {
                TestCase::assertSame('5.6.7.8', $banIp->getInternetProtocol());
                TestCase::assertSame('auto: 404-threshold', $banIp->getReason());
                TestCase::assertTrue($banIp->isAutomatic());
                TestCase::assertTrue($banIp->isEnable());
            }
        );

        $service = new SecurityService(
            $this->createStub(Security::class),
            $this->createStub(SiteService::class),
            new RequestStack(),
            $fileService,
            $banIpRepository,
            $this->createStub(RedirectionRepository::class),
            $this->createStub(HttpErrorLogsRepository::class),
            $this->createStub(NotificationService::class),
        );

        $service->addBan('5.6.7.8', 'auto: 404-threshold', true);

        unlink((string) $emptyWhitelist);
    }

    #[Test]
    #[Group('unit')]
    public function getCurrentClientIpNoRequest(): void
    {
        $service = new SecurityService(
            $this->createStub(Security::class),
            $this->createStub(SiteService::class),
            new RequestStack(),
            $this->createStub(FileService::class),
            $this->createStub(BanIpRepository::class),
            $this->createStub(RedirectionRepository::class),
            $this->createStub(HttpErrorLogsRepository::class),
            $this->createStub(NotificationService::class),
        );
        $this->assertSame('0.0.0.0', $service->getCurrentClientIp());
    }
}
