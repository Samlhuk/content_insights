# Content Insights Dashboard

A Drupal 10/11 module that provides a comprehensive, code-driven dashboard for content analysis and health monitoring.

## Purpose

This module answers critical questions for administrators and site builders:

- **How much content do we have?**
- **What's published vs unpublished?**
- **What's stale or neglected?**
- **What content types are growing or declining?**

## Features

### 1. Content Type Summary

Provides a detailed table showing all content types with:

- **Total** - Total number of nodes of each type (linked to filtered view)
- **Published** - Number of published nodes (linked to filtered view)
- **Unpublished** - Number of unpublished nodes (linked to filtered view)
- **Last Updated** - Date of the most recently modified content

All numbers are clickable links that take you to filtered content listings.

### 2. Content Freshness Overview

Shows content age metrics:

- **Updated in last 30 days** - Recently active content
- **Updated in last 90 days** - Moderately fresh content
- **Older than 1 year** - Potentially stale content

Helps identify content that may need refreshing or archiving.

### 3. Content Health Indicators

Highlights potential issues requiring attention:

- **Content without paragraphs** - Nodes missing paragraph content
- **Content without images** - Nodes lacking visual content
- **Unpublished content older than 6 months** - Draft content that may be abandoned

Each indicator includes recommendations for action.

## Installation

1. Place this module in your Drupal site's `modules/custom` directory
2. Enable the module:
   ```bash
   drush en content_insights -y
   ```
3. Clear cache:
   ```bash
   drush cr
   ```
4. Grant the "View content insights dashboard" permission to appropriate roles at `/admin/people/permissions`

## Requirements

- Drupal 10 or 11

## Usage

1. Navigate to **Reports → Content Insights** (`/admin/reports/content-insights`)
2. Review the three main sections:
   - Content Type Summary
   - Content Freshness Overview
   - Content Health Indicators
3. Click on any count to view filtered content listings
4. Use insights to make informed decisions about content strategy

## Permissions

### View content insights dashboard

Allows users to access the content insights dashboard. This is a restricted permission suitable for site administrators, content managers, and editors who need visibility into content health.

## Technical Details

### Architecture

Clean separation of concerns following Drupal best practices:

- **Service Layer** (`ContentInsightsService`) - All data queries and aggregations
- **Controller Layer** (`ContentInsightsController`) - Routing, rendering, and presentation
- **Dependency Injection** - Proper service injection
- **Entity Query API** - Efficient database queries

### Performance Optimizations

- **No full entity loads** - Uses entity queries exclusively
- **Query scoping** - All queries scoped per bundle where applicable
- **Smart aggregation** - PHP aggregation only when necessary
- **Proper caching** - 1-hour cache with appropriate tags:
  - `node_list`
  - `node_type_list`
  - User permissions context

### Data Freshness Thresholds

Hard-coded thresholds (easily configurable if needed):

- **30 days** - 2,592,000 seconds
- **90 days** - 7,776,000 seconds
- **1 year** - 31,536,000 seconds

### Linking Strategy

All metrics link to Drupal's standard content administration page (`/admin/content`) with appropriate filters:

- Content type filters: `?type=article`
- Status filters: `?status=1` (published) or `?status=0` (unpublished)
- Combined filters when applicable

Links respect access permissions and only appear if users can access the content administration page.

## Scope (Intentionally Focused)

This module is **read-only and reporting only**. It does NOT:

- Modify content
- Replace Views
- Provide UI configuration
- Include cleanup actions
- Alter forms or workflows

This narrow focus keeps the module safe, fast, and maintainable.

## Service Methods

### ContentInsightsService API

```php
// Get summary of all content types
getContentTypeSummary(): array

// Get freshness metrics
getFreshnessSummary(): array

// Get nodes without paragraphs
getNodesWithoutParagraphs(): int

// Get nodes without a specific field type
getNodesWithoutFieldType(string $field_type): int

// Get old unpublished content
getOldUnpublishedContent(int $days = 180): int

// Get total node count
getTotalNodeCount(): int
```

All methods return structured data, not renderable output, making them reusable.

## Possible Future Enhancements

While not included in the current version, potential additions could include:

- **CSV export** - Download metrics for external analysis
- **Trend tracking** - Historical data to show growth/decline over time
- **Custom thresholds** - Configurable freshness and age thresholds
- **Views integration** - Custom Views handlers for advanced filtering
- **Content type comparison** - Side-by-side comparisons
- **User activity metrics** - Author-based insights
- **Scheduled reports** - Email digests of key metrics
- **Custom filters** - Filter by taxonomy, date ranges, etc.

## Support

This module is provided as-is. For issues or feature requests, please contact the module maintainer.

## License

GPL-2.0-or-later

## Author

Created as a focused, maintainable solution for content insights and health monitoring in Drupal sites.
Please report any issues to https://github.com/Samlhuk/content_insights/issues
