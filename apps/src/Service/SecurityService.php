<?php

namespace Labstag\Service;

use Labstag\Entity\BanIp;
use Labstag\Entity\HttpErrorLogs;
use Labstag\Entity\Redirection;
use Labstag\Entity\User;
use Labstag\Repository\BanIpRepository;
use Labstag\Repository\HttpErrorLogsRepository;
use Labstag\Repository\RedirectionRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

class SecurityService
{
    public function __construct(
        private Security $security,
        private SiteService $siteService,
        private RequestStack $requestStack,
        private FileService $fileService,
        private BanIpRepository $banIpRepository,
        private RedirectionRepository $redirectionRepository,
        private HttpErrorLogsRepository $httpErrorLogsRepository,
    )
    {
    }

    public function addBan(string $internetProtocol): void
    {
        $banIp = $this->banIpRepository->findOneBy(
            ['internetProtocol' => $internetProtocol]
        );
        if ($banIp instanceof BanIp) {
            return;
        }

        $banIp = new BanIp();
        $banIp->setInternetProtocol($internetProtocol);
        $banIp->setEnable(true);

        $this->banIpRepository->save($banIp);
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

        $server        = $request->server;
        $httpErrorLogs = new HttpErrorLogs();
        $domain        = $server->get('REQUEST_SCHEME') . '://' . $server->get('SERVER_NAME');
        $url           = $server->get('REQUEST_URI');
        if ($this->isDisableUrl($url) || $this->isIgnoredUrl($url)) {
            return;
        }

        $agent = (string) $server->get('HTTP_USER_AGENT');
        if ($this->setBan($agent, $url)) {
            return;
        }

        $referer = $request->headers->get('referer');
        $method  = $server->get('REQUEST_METHOD');
        $data    = $this->httpErrorLogsRepository->findOneBy(
            [
                'domain'        => $domain,
                'url'           => $url,
                'referer'       => $referer,
                'httpCode'      => $httpCode,
                'requestMethod' => $method,
            ]
        );

        if ($data instanceof HttpErrorLogs) {
            return;
        }

        $user = $this->security->getUser();
        $user = ($user instanceof User) ? $user : null;

        $httpErrorLogs->setRefUser($user);
        $httpErrorLogs->setDomain($domain);
        $httpErrorLogs->setUrl($url);
        $httpErrorLogs->setAgent($agent);
        $httpErrorLogs->setHttpCode((string) $httpCode);
        $httpErrorLogs->setInternetProtocol($this->getCurrentClientIp());
        if (!is_null($referer)) {
            $httpErrorLogs->setReferer($referer);
        }

        $httpErrorLogs->setRequestData(
            [
                'get'  => $request->query->all(),
                'post' => $request->request->all(),
            ]
        );
        $httpErrorLogs->setRequestMethod($method);

        $this->httpErrorLogsRepository->save($httpErrorLogs);
    }

    /**
     * @return Redirection[]
     */
    private function getRedirections(bool $regex): array
    {
        return $this->redirectionRepository->findBy(
            [
                'enable' => true,
                'regex'  => $regex,
            ],
            ['position' => 'ASC']
        );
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

        return str_starts_with($name, 'apple-touch-icon');
    }

    private function setBan(string $agent, string $url): ?bool
    {
        if ('' === $agent || '0' === $agent) {
            $this->addBan($this->getCurrentClientIp());

            return true;
        }

        if ($this->isForbiddenUrl($url)) {
            if (!is_null($this->security->getUser())) {
                $this->addBan($this->getCurrentClientIp());
            }

            return true;
        }

        return null;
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
