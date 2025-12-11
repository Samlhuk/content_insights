<?php

namespace Drupal\content_insights\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;

/**
 * Service for analyzing content metrics and insights.
 */
class ContentInsightsService
{

    /**
     * The entity type manager.
     *
     * @var \Drupal\Core\Entity\EntityTypeManagerInterface
     */
    protected $entityTypeManager;

    /**
     * The entity type bundle info service.
     *
     * @var \Drupal\Core\Entity\EntityTypeBundleInfoInterface
     */
    protected $bundleInfo;

    /**
     * Constructs a ContentInsightsService object.
     *
     * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
     *   The entity type manager.
     * @param \Drupal\Core\Entity\EntityTypeBundleInfoInterface $bundle_info
     *   The entity type bundle info service.
     */
    public function __construct(EntityTypeManagerInterface $entity_type_manager, EntityTypeBundleInfoInterface $bundle_info)
    {
        $this->entityTypeManager = $entity_type_manager;
        $this->bundleInfo = $bundle_info;
    }

    /**
     * Get summary metrics for all content types.
     *
     * @return array
     *   Array of content type metrics, keyed by bundle.
     */
    public function getContentTypeSummary(): array
    {
        $summary = [];
        $node_storage = $this->entityTypeManager->getStorage('node');
        $bundles = $this->bundleInfo->getBundleInfo('node');

        foreach ($bundles as $bundle_id => $bundle_info) {
            // Get total count.
            $total = $node_storage->getQuery()
                ->accessCheck(FALSE)
                ->condition('type', $bundle_id)
                ->count()
                ->execute();

            // Get published count.
            $published = $node_storage->getQuery()
                ->accessCheck(FALSE)
                ->condition('type', $bundle_id)
                ->condition('status', 1)
                ->count()
                ->execute();

            // Get unpublished count.
            $unpublished = $total - $published;

            $summary[$bundle_id] = [
                'label' => $bundle_info['label'],
                'bundle' => $bundle_id,
                'total' => (int) $total,
                'published' => (int) $published,
                'unpublished' => (int) $unpublished,
            ];
        }

        return $summary;
    }

    /**
     * Get total node count.
     *
     * @return int
     *   Total number of nodes.
     */
    public function getTotalNodeCount(): int
    {
        $node_storage = $this->entityTypeManager->getStorage('node');

        return (int) $node_storage->getQuery()
            ->accessCheck(FALSE)
            ->count()
            ->execute();
    }
}
