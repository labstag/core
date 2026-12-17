<?php

namespace Labstag\Service;

use DateTime;
use Labstag\Entity\BanIp;
use Labstag\Entity\HttpErrorLogs;
use Labstag\Entity\Redirection;
use Labstag\Entity\User;
use Labstag\Repository\BanIpRepository;
use Labstag\Repository\HttpErrorLogsRepository;
use Labstag\Repository\RedirectionRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class SecurityService
{
    private const BAN_THRESHOLD = 5;

    private const BAN_WINDOW_HOURS = 24;

    /**
     * @var array<string, Redirection[]>
     */
    private array $redirectionsCache = [];

    public function __construct(
        private Security $security,
        private SiteService $siteService,
        private RequestStack $requestStack,
        private FileService $fileService,
        private BanIpRepository $banIpRepository,
        private RedirectionRepository $redirectionRepository,
        private HttpErrorLogsRepository $httpErrorLogsRepository,
        private NotificationService $notificationService,
    )
    {
    }

    public function addBan(string $internetProtocol, string $reason = '', bool $automatic = false): bool
    {
        if ('0.0.0.0' === $internetProtocol || $this->isWhitelistedIp($internetProtocol)) {
            return false;
        }

        $banIp = $this->banIpRepository->findOneBy(
            ['internetProtocol' => $internetProtocol]
        );
        if ($banIp instanceof BanIp) {
            return false;
        }

        $banIp = new BanIp();
        $banIp->setInternetProtocol($internetProtocol);
        $banIp->setEnable(true);
        $banIp->setReason($reason);
        $banIp->setAutomatic($automatic);

        $this->banIpRepository->save($banIp);

        return true;
    }

    public function get(): ?RedirectResponse
    {
        $request = $this->requestStack->getCurrentRequest();
        if (is_null($request)) {
            return null;
        }

        $faviconRedirect = $this->getUrlFavicon();
        if ($faviconRedirect instanceof RedirectResponse) {
            return $faviconRedirect;
        }

        $pathinfo = $request->getPathInfo();
        $slug     = '/' . $request->attributes->get('slug');
        if ($slug !== $pathinfo) {
            $pathinfo = $slug;
        }

        $redirections = $this->getRedirections(false);
        $redirect     = $this->testRedirect($pathinfo, $redirections);
        if (is_null($redirect)) {
            $redirections = $this->getRedirections(true);
            $redirect     = $this->testRedirectRegex($pathinfo, $redirections);
        }

        return $redirect;
    }

    public function getBanIp(): ?object
    {
        $user = $this->security->getUser();
        if (!is_null($user)) {
            return null;
        }

        return $this->banIpRepository->findOneBy(
            [
                'internetProtocol' => $this->getCurrentClientIp(),
                'enable'           => true,
            ]
        );
    }

    public function getCurrentClientIp(): string
    {
        $request = $this->requestStack->getCurrentRequest();
        if (is_null($request)) {
            return '0.0.0.0';
        }

        $server = $request->server;

        $headers = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ($headers as $header) {
            if (!empty($server->get($header))) {
                $ipList           = explode(',', (string) $server->get($header));
                $internetProtocol = trim(end($ipList));
                if (filter_var(
                    $internetProtocol,
                    FILTER_VALIDATE_IP,
                    FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
                )
                ) {
                    return $internetProtocol;
                }
            }
        }

        return '0.0.0.0';
    }

    public function set(int $httpCode = 404): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (is_null($request)) {
            return;
        }

        $server = $request->server;
        $domain = $server->get('REQUEST_SCHEME') . '://' . $server->get('SERVER_NAME');
        $url    = (string) $server->get('REQUEST_URI');
        if ($this->isDisableUrl($url) || $this->isIgnoredUrl($url)) {
            return;
        }

        $agent = (string) $server->get('HTTP_USER_AGENT');
        $user  = $this->security->getUser();
        $user  = ($user instanceof User) ? $user : null;

        $ip    = $this->getCurrentClientIp();

        if ('' === $agent || '0' === $agent) {
            if ($this->addBan($ip, 'auto: empty-ua', true)) {
                $this->notificationService->setNotification('Ban IP', $ip . ' - auto: empty-ua');
            }

            return;
        }

        if ($this->isForbiddenUrl($url)) {
            if ($user instanceof User) {
                $this->logHttpError($request, $server, $domain, $url, $agent, $httpCode, $user, $ip);
                $this->notificationService->setNotification(
                    'Forbidden URL hit',
                    sprintf('User %s hit forbidden url %s (%s)', $user->getUserIdentifier(), $url, $ip)
                );
            } elseif ($this->addBan($ip, 'auto: forbidden-url', true)) {
                $this->notificationService->setNotification('Ban IP', $ip . ' - auto: forbidden-url');
            }

            return;
        }

        $this->logHttpError($request, $server, $domain, $url, $agent, $httpCode, $user, $ip);
        if (!$user instanceof User) {
            $this->banIfThresholdReached($ip);
        }
    }

    private function banIfThresholdReached(string $internetProtocol): void
    {
        if ('0.0.0.0' === $internetProtocol || $this->isWhitelistedIp($internetProtocol)) {
            return;
        }

        $since = new DateTime('-' . self::BAN_WINDOW_HOURS . ' hours');
        $count = $this->httpErrorLogsRepository->countRecentByInternetProtocol($internetProtocol, $since);
        if (self::BAN_THRESHOLD <= $count && $this->addBan($internetProtocol, 'auto: 404-threshold', true)) {
            $this->notificationService->setNotification('Ban IP', $internetProtocol . ' - auto: 404-threshold');
        }
    }

    /**
     * @return Redirection[]
     */
    private function getRedirections(bool $regex): array
    {
        $key = $regex ? '1' : '0';

        return $this->redirectionsCache[$key] ??= $this->redirectionRepository->findEnabled($regex);
    }

    private function getUrlFavicon(): ?object
    {
        $request = $this->requestStack->getCurrentRequest();

        if ('/favicon.ico' === $request->getPathInfo()) {
            $favicon = $this->siteService->getFileFavicon();
            $public  = is_array($favicon) ? ($favicon['public'] ?? '') : '';
            if ('' !== $public) {
                return new RedirectResponse($public);
            }
        }

        return null;
    }

    private function isDisableUrl(string $url): bool
    {
        $file    = $this->fileService->getFileInAdapter('private', 'disable.txt');
        $disable = array_filter(array_map(trim(...), explode("\n", (string) file_get_contents($file))));

        return array_any($disable, fn (string $type): bool => str_contains($url, $type));
    }

    private function isForbiddenUrl(string $url): bool
    {
        $file      = $this->fileService->getFileInAdapter('private', 'forbidden.txt');
        $forbidden = array_filter(array_map(trim(...), explode("\n", (string) file_get_contents($file))));

        return array_any(
            $forbidden,
            fn (string $type): bool => str_contains($url, $type) || str_contains(
                strtolower($url),
                strtolower($type)
            )
        );
    }

    private function isIgnoredUrl(string $url): bool
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? $url);
        $name = strtolower(basename($path));

        return str_starts_with($name, 'apple-touch-icon') || 'favicon.ico' === $name;
    }

    private function isWhitelistedIp(string $internetProtocol): bool
    {
        $file = $this->fileService->getFileInAdapter('private', 'whitelist-ip.txt');
        if (!is_file($file)) {
            return false;
        }

        $whitelist = array_filter(array_map(trim(...), explode("\n", (string) file_get_contents($file))));

        return array_any(
            $whitelist,
            static fn (string $line): bool => '' !== $line && !str_starts_with($line, '#') && $line === $internetProtocol
        );
    }

    private function logHttpError(
        Request $request,
        mixed $server,
        string $domain,
        string $url,
        string $agent,
        int $httpCode,
        ?User $user,
        string $internetProtocol
    ): void
    {
        $referer = $request->headers->get('referer');
        $method  = $server->get('REQUEST_METHOD');
        $data    = $this->httpErrorLogsRepository->findOneBy(
            [
                'domain'           => $domain,
                'url'              => $url,
                'referer'          => $referer,
                'httpCode'         => $httpCode,
                'requestMethod'    => $method,
                'internetProtocol' => $internetProtocol,
            ]
        );

        $now = new DateTime();
        if ($data instanceof HttpErrorLogs) {
            $data->incrementHits();
            $data->setLastSeenAt($now);
            $this->httpErrorLogsRepository->save($data);

            return;
        }

        $httpErrorLogs = new HttpErrorLogs();
        $httpErrorLogs->setRefUser($user);
        $httpErrorLogs->setDomain($domain);
        $httpErrorLogs->setUrl($url);
        $httpErrorLogs->setAgent($agent);
        $httpErrorLogs->setHttpCode((string) $httpCode);
        $httpErrorLogs->setInternetProtocol($internetProtocol);
        $httpErrorLogs->setLastSeenAt($now);
        if (!is_null($referer)) {
            $httpErrorLogs->setReferer($referer);
        }

        $httpErrorLogs->setRequestData(
            [
                'get' => $request->query->all(),
            ]
        );
        $httpErrorLogs->setRequestMethod($method);

        $this->httpErrorLogsRepository->save($httpErrorLogs);
    }

    /**
     * @param Redirection[] $redirections
     */
    private function testRedirect(string $pathinfo, array $redirections): ?RedirectResponse
    {
        $redirect = null;
        foreach ($redirections as $redirection) {
            if ($redirection->getSource() == $pathinfo) {
                $redirection->incrementLastCount();
                $this->redirectionRepository->save($redirection);

                return new RedirectResponse($redirection->getDestination(), $redirection->getActionCode());
            }
        }

        return $redirect;
    }

    /**
     * @param Redirection[] $redirections
     */
    private function testRedirectRegex(string $pathinfo, array $redirections): ?RedirectResponse
    {
        $redirect = null;
        foreach ($redirections as $redirection) {
            if (preg_match($redirection->getSource(), $pathinfo, $matches)) {
                $redirection->incrementLastCount();
                $this->redirectionRepository->save($redirection);
                $destination = $redirection->getDestination();
                if ((str_starts_with((string) $destination, 'http://') || str_starts_with(
                    (string) $destination,
                    'https://'
                )) && str_starts_with($pathinfo, '/')
                ) {
                    $pathinfo = substr($pathinfo, 1);
                }

                $newUrl = preg_replace($redirection->getSource(), (string) $destination, $pathinfo);
                if (str_starts_with((string) $newUrl, '/')) {
                    $request = $this->requestStack->getCurrentRequest();
                    if (!is_null($request)) {
                        $newUrl = $request->getSchemeAndHttpHost() . $newUrl;
                    }
                }

                return new RedirectResponse($newUrl, $redirection->getActionCode());
            }
        }

        return $redirect;
    }
}
