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

namespace KonradMichalik\SolrDashboardWidgets\Tests\Unit\Widgets\Provider;

use KonradMichalik\SolrDashboardWidgets\Widgets\Provider\ModuleButtonProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Http\Uri;

/**
 * ModuleButtonProviderTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class ModuleButtonProviderTest extends TestCase
{
    public function testGetLinkLogsFailedRouteAndFallsBackToNextRoute(): void
    {
        $uriBuilder = $this->createMock(UriBuilder::class);
        $uriBuilder->method('buildUriFromRoute')->willReturnCallback(
            static fn (string $route) => 'scheduler' === $route
                ? throw new RuntimeException('Route not found', 1767225601) : new Uri('/module/'.$route),
        );
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $subject = new ModuleButtonProvider($uriBuilder, ['scheduler', 'scheduler_manage'], 'Title', $logger);

        self::assertSame('/module/scheduler_manage', $subject->getLink());
    }
}
