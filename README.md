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

## License

GPL-2.0-or-later
