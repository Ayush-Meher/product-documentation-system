<?php
/**
 * Sample Data Installer
 * Run this once to populate your site with sample products and documentation
 */

if (!defined('ABSPATH')) {
    exit;
}

class PDS_Sample_Data {
    
    public static function install() {
        // Create 3 products
        $products_data = array(
            array(
                'title' => 'Analytics Platform',
                'content' => 'Our comprehensive analytics platform helps you track, analyze, and visualize your data in real-time. Perfect for businesses of all sizes.',
                'versions' => array('1.0', '1.1', '2.0', '2.1'),
                'docs' => array(
                    array('version' => '1.0', 'title' => 'Getting Started', 'content' => "# Welcome to Analytics Platform v1.0\n\nThis guide will help you get started with the basics.\n\n## Installation\n\n1. Download the package\n2. Extract to your server\n3. Run the installer\n\n## First Steps\n\n- Create your first dashboard\n- Connect your data sources\n- Set up user permissions"),
                    array('version' => '1.0', 'title' => 'API Reference', 'content' => "# API Reference - v1.0\n\n## Authentication\n\nAll API requests require authentication using API keys.\n\n## Endpoints\n\n### GET /api/v1/analytics\nRetrieve analytics data\n\n### POST /api/v1/events\nTrack custom events"),
                    array('version' => '2.0', 'title' => 'Getting Started', 'content' => "# Welcome to Analytics Platform v2.0\n\n## What's New\n\n- Real-time streaming\n- Advanced visualizations\n- Machine learning insights\n\n## Installation\n\nUpgrade from v1.x or fresh install."),
                    array('version' => '2.0', 'title' => 'Advanced Features', 'content' => "# Advanced Features in v2.0\n\n## Machine Learning\n\nAutomatic anomaly detection and predictive analytics.\n\n## Custom Dashboards\n\nBuild complex dashboards with drag-and-drop."),
                ),
            ),
            array(
                'title' => 'Email Marketing Suite',
                'content' => 'Send beautiful emails, automate campaigns, and grow your subscriber list with our powerful email marketing tools.',
                'versions' => array('1.0', '1.5', '2.0'),
                'docs' => array(
                    array('version' => '1.0', 'title' => 'Email Setup Guide', 'content' => "# Email Setup Guide\n\n## Quick Start\n\n1. Connect your SMTP server\n2. Import your contacts\n3. Create your first campaign\n\n## Best Practices\n\n- Segment your audience\n- A/B test subject lines\n- Monitor engagement metrics"),
                    array('version' => '1.0', 'title' => 'Template Builder', 'content' => "# Template Builder\n\n## Creating Templates\n\nUse our drag-and-drop builder to create beautiful email templates.\n\n## Pre-built Templates\n\nChoose from 50+ professional templates."),
                    array('version' => '2.0', 'title' => 'Automation Workflows', 'content' => "# Automation Workflows v2.0\n\n## What's New\n\n- Visual workflow builder\n- Advanced triggers\n- Split testing\n\n## Creating Your First Workflow\n\nStep-by-step guide to automation."),
                ),
            ),
            array(
                'title' => 'Cloud Storage Pro',
                'content' => 'Secure cloud storage with unlimited space, file sharing, and team collaboration features.',
                'versions' => array('1.0', '2.0', '3.0'),
                'docs' => array(
                    array('version' => '1.0', 'title' => 'Quick Start', 'content' => "# Cloud Storage Pro - Quick Start\n\n## Setup\n\n1. Create your account\n2. Install desktop app\n3. Start syncing files\n\n## Sharing Files\n\nCreate shareable links with custom permissions."),
                    array('version' => '2.0', 'title' => 'Team Collaboration', 'content' => "# Team Collaboration v2.0\n\n## New Features\n\n- Real-time editing\n- Comments and mentions\n- Version history\n\n## Managing Teams\n\nOrganize users into teams and projects."),
                    array('version' => '3.0', 'title' => 'Enterprise Features', 'content' => "# Enterprise Features v3.0\n\n## Advanced Security\n\n- Two-factor authentication\n- Encryption at rest\n- Compliance certifications\n\n## Admin Controls\n\nCentralized management console."),
                ),
            ),
        );
        
        foreach ($products_data as $product_data) {
            // Create product
            $product_id = wp_insert_post(array(
                'post_title' => $product_data['title'],
                'post_content' => $product_data['content'],
                'post_type' => 'product',
                'post_status' => 'publish',
            ));
            
            if (!$product_id) continue;
            
            // Add versions
            update_post_meta($product_id, '_pds_versions', $product_data['versions']);
            
            // Create documentation
            foreach ($product_data['docs'] as $doc_data) {
                $doc_id = wp_insert_post(array(
                    'post_title' => $doc_data['title'],
                    'post_content' => $doc_data['content'],
                    'post_type' => 'documentation',
                    'post_status' => 'publish',
                ));
                
                if ($doc_id) {
                    update_post_meta($doc_id, '_pds_product_id', $product_id);
                    update_post_meta($doc_id, '_pds_product_version', $doc_data['version']);
                }
            }
        }
        
        return true;
    }
}
