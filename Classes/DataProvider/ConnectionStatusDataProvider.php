<?php

declare(strict_types=1);

/*
 * This file is part of the "typo3_solr_dashboard_widgets" TYPO3 CMS extension.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\SolrDashboardWidgets\DataProvider;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use ApacheSolrForTypo3\Solr\System\Solr\SolrConnection;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * ConnectionStatusDataProvider.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class ConnectionStatusDataProvider
{
    public function __construct(
        private SiteRepository $siteRepository,
        private ConnectionManager $connectionManager,
        private LoggerInterface $logger,
    ) {}

    /**
     * Returns one entry per site, each listing the site's configured Solr cores.
     *
     * @return list<array{
     *     siteLabel: string,
     *     reachable: bool,
     *     cores: list<array{host: string, port: int, core: string, reachable: bool}>
     * }>
     */
    public function getConnections(): array
    {
        $sites = [];

        foreach ($this->siteRepository->getAvailableSites() as $site) {
            try {
                $siteConnections = $this->connectionManager->getConnectionsBySite($site);
            } catch (Throwable $exception) {
                $this->logger->warning('Could not load Solr connections for site', [
                    'site' => $site->getLabel(),
                    'exception' => $exception,
                ]);

                continue;
            }

            $cores = [];
            $siteReachable = false;

            foreach ($siteConnections as $connection) {
                $core = $this->describeConnection($connection);
                $siteReachable = $siteReachable || $core['reachable'];
                $cores[] = $core;
            }

            $sites[] = [
                'siteLabel' => $site->getLabel(),
                'reachable' => $siteReachable,
                'cores' => $cores,
            ];
        }

        return $sites;
    }

    /**
     * @return array{host: string, port: int, core: string, reachable: bool}
     */
    private function describeConnection(SolrConnection $connection): array
    {
        $endpoint = $connection->getEndpoint('read');
        $reachable = false;

        try {
            $reachable = $connection->getReadService()->ping();
        } catch (Throwable $exception) {
            $this->logger->warning('Solr ping failed', [
                'host' => $endpoint->getHost(),
                'port' => $endpoint->getPort(),
                'core' => $endpoint->getCore(),
                'exception' => $exception,
            ]);
        }

        return [
            'host' => $endpoint->getHost() ?? '',
            'port' => $endpoint->getPort() ?? 0,
            'core' => $endpoint->getCore() ?? '',
            'reachable' => $reachable,
        ];
    }
}
