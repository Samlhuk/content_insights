<?php

namespace Drupal\content_insights\Controller;

use Drupal\Core\Controller\ControllerBase;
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

        return $build;
    }
}
