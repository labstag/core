<?php

namespace Labstag\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use ZipArchive;

class GeocodeService
{
    public const HTTP_OK = 200;

    public function __construct(
        private HttpClientInterface $httpClient,
    )
    {
    }

    /**
     * @return list<string>
     */
    public function csv(string $country): array
    {
        $country    = strtoupper($country);
        $file       = 'http://download.geonames.org/export/zip/' . $country . '.zip';
        $response   = $this->httpClient->request('GET', $file);
        $statusCode = $response->getStatusCode();
        if (self::HTTP_OK !== $statusCode) {
            return [];
        }

        $content = $response->getContent();
        /** @var resource $tempFile */
        $tempFile = tmpfile();
        $path     = stream_get_meta_data($tempFile)['uri'];
        file_put_contents($path, $content);
        $zipArchive = new ZipArchive();
        if (!$zipArchive->open($path)) {
            return [];
        }

        $content = (string) $zipArchive->getFromName($country . '.txt');
        $csv     = str_getcsv($content, "\n", escape: '\\');
        $zipArchive->close();

        /** @var list<string> $lines */
        $lines = [];
        foreach ($csv as $line) {
            if (is_string($line) && '' !== $line) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * @param list<string> $csv
     * @return list<list<string>>
     */
    public function tables(array $csv): array
    {
        return array_map(
            static fn (string $line): array => str_getcsv($line, "\t", escape: '\\'),
            $csv
        );
    }
}
