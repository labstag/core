<?php

namespace Labstag\MessageHandler;

use DateTime;
use Labstag\Message\BanIpMessage;
use Labstag\Repository\BanIpRepository;
use Labstag\Repository\HttpErrorLogsRepository;
use Labstag\Service\NotificationService;
use Labstag\Service\SecurityService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class BanIpMessageHandler
{
    private const LOG_RETENTION_DAYS = 30;

    private const THRESHOLD = 5;

    private const WINDOW_HOURS = 24;

    public function __construct(
        private HttpErrorLogsRepository $httpErrorLogsRepository,
        private NotificationService $notificationService,
        private SecurityService $securityService,
        private BanIpRepository $banIpRepository,
    )
    {
    }

    public function __invoke(BanIpMessage $banIpMessage): void
    {
        unset($banIpMessage);
        $since = new DateTime('-' . self::WINDOW_HOURS . ' hours');
        $data  = $this->httpErrorLogsRepository->getAllinternetProtocolWithNbr(self::THRESHOLD, $since);
        foreach ($data as $httpErroLogs) {
            $internetProtocol = $httpErroLogs['internetProtocol'];
            if ($this->securityService->getCurrentClientIp() === $internetProtocol) {
                continue;
            }

            if ($this->securityService->addBan($internetProtocol, 'auto: 404-threshold', true)) {
                $this->notificationService->setNotification(
                    'Ip banned',
                    sprintf('The ip %s has been banned automatically by system', $internetProtocol)
                );
            }
        }

        $before = new DateTime('-' . self::LOG_RETENTION_DAYS . ' days');
        $this->httpErrorLogsRepository->deleteOlderThan($before);

        $banIps = $this->banIpRepository->findOlderThanOneDayAutomatic();
        foreach ($banIps as $banIp) {
            $this->banIpRepository->delete($banIp);
            $this->notificationService->setNotification(
                'Ip unbanned',
                sprintf(
                    'The ip %s has been unbanned automatically by system (older than 1 day)',
                    $banIp->getInternetProtocol()
                )
            );
        }
    }
}
