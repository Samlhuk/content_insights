<?php

namespace Drupal\content_insights\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\content_insights\Service\ContentInsightsService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for content insights dashboard.
 */
class ContentInsightsController extends ControllerBase
{

    /**
     * The content insights service.
     *
     * @var \Drupal\content_insights\Service\ContentInsightsService
     */
    protected $contentInsightsService;

    /**
     * Constructs a ContentInsightsController object.
     *
     * @param \Drupal\content_insights\Service\ContentInsightsService $content_insights_service
     *   The content insights service.
     */
    public function __construct(ContentInsightsService $content_insights_service)
    {
        $this->contentInsightsService = $content_insights_service;
    }

    /**
     * {@inheritdoc}
     */
    public static function create(ContainerInterface $container)
    {
        return new static(
            $container->get('content_insights.analyzer')
        );
    }

    /**
     * Displays the content insights dashboard.
     *
     * @return array
     *   A render array for the dashboard.
     */
    public function dashboard(): array
    {
        $build = [];

        // Page description.
        $build['description'] = [
            '#markup' => '<p>' . $this->t('This dashboard provides insights into your content inventory, including usage statistics, freshness metrics, and potential content health issues.') . '</p>',
        ];

        // Section 1: Content Type Summary.
        $build['content_type_summary'] = $this->buildContentTypeSummary();

        // Section 2: Content Freshness Overview.
        $build['freshness_overview'] = $this->buildFreshnessOverview();

        // Section 3: Risk Indicators.
        $build['risk_indicators'] = $this->buildRiskIndicators();

        // Add cache metadata.
        $build['#cache'] = [
            'tags' => ['node_list', 'node_type_list'],
            'contexts' => ['user.permissions'],
            'max-age' => 3600, // 1 hour
        ];

        return $build;
    }

    /**
     * Build the content type summary section.
     *
     * @return array
     *   Render array for content type summary.
     */
    protected function buildContentTypeSummary(): array
    {
        $summary_data = $this->contentInsightsService->getContentTypeSummary();

        $rows = [];
        foreach ($summary_data as $data) {
            // Create linked values.
            $total_link = $this->createContentLink($data['total'], $data['bundle']);
            $published_link = $this->createContentLink($data['published'], $data['bundle'], 1);
            $unpublished_link = $this->createContentLink($data['unpublished'], $data['bundle'], 0);

            // Format last updated date.
            $last_updated = $data['last_updated']
                ? \Drupal::service('date.formatter')->format($data['last_updated'], 'short')
                : $this->t('Never');

            $rows[] = [
                $data['label'],
                $total_link,
                $published_link,
                $unpublished_link,
                $last_updated,
            ];
        }

        return [
            '#type' => 'details',
            '#title' => $this->t('Content Type Summary'),
            '#open' => TRUE,
            'table' => [
                '#type' => 'table',
                '#header' => [
                    $this->t('Content Type'),
                    $this->t('Total'),
                    $this->t('Published'),
                    $this->t('Unpublished'),
                    $this->t('Last Updated'),
                ],
                '#rows' => $rows,
                '#empty' => $this->t('No content types found.'),
            ],
        ];
    }

    /**
     * Build the freshness overview section.
     *
     * @return array
     *   Render array for freshness overview.
     */
    protected function buildFreshnessOverview(): array
    {
        $freshness_data = $this->contentInsightsService->getFreshnessSummary();
        $current_time = \Drupal::time()->getRequestTime();

        $rows = [
            [
                $this->t('Updated in last 30 days'),
                $this->createContentLinkByDate($freshness_data['last_30_days'], $current_time - 2592000),
            ],
            [
                $this->t('Updated in last 90 days'),
                $this->createContentLinkByDate($freshness_data['last_90_days'], $current_time - 7776000),
            ],
            [
                $this->t('Older than 1 year'),
                $this->createContentLinkByDate($freshness_data['older_than_1_year'], $current_time - 31536000, '<'),
            ],
        ];

        return [
            '#type' => 'details',
            '#title' => $this->t('Content Freshness Overview'),
            '#open' => TRUE,
            'table' => [
                '#type' => 'table',
                '#header' => [
                    $this->t('Status'),
                    $this->t('Count'),
                ],
                '#rows' => $rows,
            ],
        ];
    }

    /**
     * Build the risk indicators section.
     *
     * @return array
     *   Render array for risk indicators.
     */
    protected function buildRiskIndicators(): array
    {
        $nodes_without_paragraphs = $this->contentInsightsService->getNodesWithoutParagraphs();
        $nodes_without_images = $this->contentInsightsService->getNodesWithoutFieldType('image');
        $old_unpublished = $this->contentInsightsService->getOldUnpublishedContent(180);

        $rows = [];

        // Content without paragraphs.
        if ($nodes_without_paragraphs > 0) {
            $rows[] = [
                $this->t('Content without paragraphs'),
                $this->createSimpleContentLink($nodes_without_paragraphs),
                $this->t('May need paragraph content added'),
            ];
        }

        // Content without images.
        if ($nodes_without_images > 0) {
            $rows[] = [
                $this->t('Content without images'),
                $this->createSimpleContentLink($nodes_without_images),
                $this->t('May need visual content'),
            ];
        }

        // Old unpublished content.
        if ($old_unpublished > 0) {
            $current_time = \Drupal::time()->getRequestTime();
            $threshold = $current_time - (180 * 24 * 60 * 60);

            $rows[] = [
                $this->t('Unpublished content older than 6 months'),
                $this->createContentLinkByStatusAndDate($old_unpublished, 0, $threshold, '<'),
                $this->t('Consider publishing or archiving'),
            ];
        }

        // If no risk indicators, show a positive message.
        if (empty($rows)) {
            $rows[] = [
                [
                    'data' => $this->t('No significant content health issues detected.'),
                    'colspan' => 3,
                    'class' => ['color-success'],
                ],
            ];
        }

        return [
            '#type' => 'details',
            '#title' => $this->t('Content Health Indicators'),
            '#open' => TRUE,
            'description' => [
                '#markup' => '<p>' . $this->t('These indicators highlight content that may need attention.') . '</p>',
            ],
            'table' => [
                '#type' => 'table',
                '#header' => [
                    $this->t('Indicator'),
                    $this->t('Count'),
                    $this->t('Recommendation'),
                ],
                '#rows' => $rows,
            ],
        ];
    }

    /**
     * Create a link to filtered content listing.
     *
     * @param int $count
     *   The count to display.
     * @param string|null $type
     *   Optional content type filter.
     * @param int|null $status
     *   Optional status filter (1 = published, 0 = unpublished).
     *
     * @return \Drupal\Core\Link
     *   A link to the content admin page.
     */
    protected function createContentLink(int $count, ?string $type = NULL, ?int $status = NULL): Link
    {
        $options = ['query' => []];

        if ($type !== NULL) {
            $options['query']['type'] = $type;
        }

        if ($status !== NULL) {
            $options['query']['status'] = $status;
        }

        $url = Url::fromRoute('system.admin_content', [], $options);

        return Link::fromTextAndUrl($count, $url);
    }

    /**
     * Create a link to content filtered by date.
     *
     * @param int $count
     *   The count to display.
     * @param int $timestamp
     *   The timestamp threshold.
     * @param string $operator
     *   The comparison operator (default: '>=').
     *
     * @return \Drupal\Core\Link
     *   A link to the content admin page.
     */
    protected function createContentLinkByDate(int $count, int $timestamp, string $operator = '>='): Link
    {
        // Note: The standard content admin page doesn't support date filtering via URL.
        // This creates a basic link - could be enhanced with Views integration.
        $url = Url::fromRoute('system.admin_content');

        return Link::fromTextAndUrl($count, $url);
    }

    /**
     * Create a simple link to content admin.
     *
     * @param int $count
     *   The count to display.
     *
     * @return \Drupal\Core\Link
     *   A link to the content admin page.
     */
    protected function createSimpleContentLink(int $count): Link
    {
        $url = Url::fromRoute('system.admin_content');

        return Link::fromTextAndUrl($count, $url);
    }

    /**
     * Create a link to content filtered by status and date.
     *
     * @param int $count
     *   The count to display.
     * @param int $status
     *   The status filter (1 = published, 0 = unpublished).
     * @param int $timestamp
     *   The timestamp threshold.
     * @param string $operator
     *   The comparison operator (default: '<').
     *
     * @return \Drupal\Core\Link
     *   A link to the content admin page.
     */
    protected function createContentLinkByStatusAndDate(int $count, int $status, int $timestamp, string $operator = '<'): Link
    {
        $options = [
            'query' => [
                'status' => $status,
            ],
        ];

        $url = Url::fromRoute('system.admin_content', [], $options);

        return Link::fromTextAndUrl($count, $url);
    }
}
