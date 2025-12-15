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
     * Freshness thresholds in seconds.
     */
    const THRESHOLD_30_DAYS = 2592000;  // 30 * 24 * 60 * 60
    const THRESHOLD_90_DAYS = 7776000;  // 90 * 24 * 60 * 60
    const THRESHOLD_1_YEAR = 31536000;  // 365 * 24 * 60 * 60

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
     *   Each item contains:
     *   - label: Content type label
     *   - bundle: Machine name
     *   - total: Total node count
     *   - published: Published node count
     *   - unpublished: Unpublished node count
     *   - last_updated: Most recent changed timestamp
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

            // Get most recent updated date.
            $last_updated = $this->getLastUpdatedTimestamp($bundle_id);

            $summary[$bundle_id] = [
                'label' => $bundle_info['label'],
                'bundle' => $bundle_id,
                'total' => (int) $total,
                'published' => (int) $published,
                'unpublished' => (int) $unpublished,
                'last_updated' => $last_updated,
            ];
        }

        // Sort by total count (descending).
        uasort($summary, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        return $summary;
    }

    /**
     * Get the most recent changed timestamp for a content type.
     *
     * @param string $bundle
     *   The node bundle.
     *
     * @return int|null
     *   The most recent changed timestamp or NULL if no nodes.
     */
    protected function getLastUpdatedTimestamp(string $bundle): ?int
    {
        $node_storage = $this->entityTypeManager->getStorage('node');

        $query = $node_storage->getQuery()
            ->accessCheck(FALSE)
            ->condition('type', $bundle)
            ->sort('changed', 'DESC')
            ->range(0, 1);

        $nids = $query->execute();

        if (empty($nids)) {
            return NULL;
        }

        $nid = reset($nids);
        $node = $node_storage->load($nid);

        return $node ? $node->getChangedTime() : NULL;
    }

    /**
     * Get content freshness summary.
     *
     * @return array
     *   Array with keys:
     *   - last_30_days: Count of nodes updated in last 30 days
     *   - last_90_days: Count of nodes updated in last 90 days
     *   - older_than_1_year: Count of nodes older than 1 year
     */
    public function getFreshnessSummary(): array
    {
        $node_storage = $this->entityTypeManager->getStorage('node');
        $current_time = \Drupal::time()->getRequestTime();

        // Last 30 days.
        $threshold_30 = $current_time - self::THRESHOLD_30_DAYS;
        $last_30_days = $node_storage->getQuery()
            ->accessCheck(FALSE)
            ->condition('changed', $threshold_30, '>=')
            ->count()
            ->execute();

        // Last 90 days.
        $threshold_90 = $current_time - self::THRESHOLD_90_DAYS;
        $last_90_days = $node_storage->getQuery()
            ->accessCheck(FALSE)
            ->condition('changed', $threshold_90, '>=')
            ->count()
            ->execute();

        // Older than 1 year.
        $threshold_1_year = $current_time - self::THRESHOLD_1_YEAR;
        $older_than_1_year = $node_storage->getQuery()
            ->accessCheck(FALSE)
            ->condition('changed', $threshold_1_year, '<')
            ->count()
            ->execute();

        return [
            'last_30_days' => (int) $last_30_days,
            'last_90_days' => (int) $last_90_days,
            'older_than_1_year' => (int) $older_than_1_year,
        ];
    }

    /**
     * Get count of nodes without paragraphs.
     *
     * @return int
     *   Count of nodes that have no paragraph references.
     */
    public function getNodesWithoutParagraphs(): int
    {
        // Get all paragraph reference fields on nodes.
        $paragraph_fields = $this->getParagraphFieldsOnNodes();

        if (empty($paragraph_fields)) {
            // If no paragraph fields exist, return 0 (no nodes can have paragraphs).
            return 0;
        }

        $node_storage = $this->entityTypeManager->getStorage('node');

        // Start with all nodes.
        $query = $node_storage->getQuery()
            ->accessCheck(FALSE);

        // Create an OR group - node must be missing ALL paragraph fields.
        $or_group = $query->orConditionGroup();

        foreach ($paragraph_fields as $field_info) {
            // Check if field doesn't exist or is empty.
            $or_group->notExists($field_info['field_name']);
        }

        $query->condition($or_group);

        return (int) $query->count()->execute();
    }

    /**
     * Get all paragraph reference fields on node entities.
     *
     * @return array
     *   Array of field information.
     */
    protected function getParagraphFieldsOnNodes(): array
    {
        $fields = [];
        $entity_field_manager = \Drupal::service('entity_field.manager');
        $bundles = $this->bundleInfo->getBundleInfo('node');

        foreach (array_keys($bundles) as $bundle) {
            $field_definitions = $entity_field_manager->getFieldDefinitions('node', $bundle);

            foreach ($field_definitions as $field_name => $field_definition) {
                if ($field_definition->getType() === 'entity_reference_revisions') {
                    $settings = $field_definition->getSettings();
                    if (isset($settings['target_type']) && $settings['target_type'] === 'paragraph') {
                        $fields[$field_name] = [
                            'field_name' => $field_name,
                            'bundle' => $bundle,
                        ];
                    }
                }
            }
        }

        return $fields;
    }

    /**
     * Get count of nodes without a specific field type.
     *
     * @param string $field_type
     *   The field type (e.g., 'image').
     *
     * @return int
     *   Count of nodes missing this field type.
     */
    public function getNodesWithoutFieldType(string $field_type): int
    {
        $fields = $this->getFieldsByType($field_type);

        if (empty($fields)) {
            return 0;
        }

        $node_storage = $this->entityTypeManager->getStorage('node');
        $query = $node_storage->getQuery()
            ->accessCheck(FALSE);

        $or_group = $query->orConditionGroup();

        foreach ($fields as $field_info) {
            $or_group->notExists($field_info['field_name']);
        }

        $query->condition($or_group);

        return (int) $query->count()->execute();
    }

    /**
     * Get all fields of a specific type on nodes.
     *
     * @param string $field_type
     *   The field type to search for.
     *
     * @return array
     *   Array of field information.
     */
    protected function getFieldsByType(string $field_type): array
    {
        $fields = [];
        $entity_field_manager = \Drupal::service('entity_field.manager');
        $bundles = $this->bundleInfo->getBundleInfo('node');

        foreach (array_keys($bundles) as $bundle) {
            $field_definitions = $entity_field_manager->getFieldDefinitions('node', $bundle);

            foreach ($field_definitions as $field_name => $field_definition) {
                if ($field_definition->getType() === $field_type) {
                    $fields[$field_name] = [
                        'field_name' => $field_name,
                        'bundle' => $bundle,
                    ];
                }
            }
        }

        return $fields;
    }

    /**
     * Get count of unpublished content older than specified days.
     *
     * @param int $days
     *   Number of days threshold (default: 180).
     *
     * @return int
     *   Count of old unpublished nodes.
     */
    public function getOldUnpublishedContent(int $days = 180): int
    {
        $node_storage = $this->entityTypeManager->getStorage('node');
        $current_time = \Drupal::time()->getRequestTime();
        $threshold = $current_time - ($days * 24 * 60 * 60);

        $count = $node_storage->getQuery()
            ->accessCheck(FALSE)
            ->condition('status', 0)
            ->condition('changed', $threshold, '<')
            ->count()
            ->execute();

        return (int) $count;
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
