# Product Documentation System

A professional WordPress plugin for managing versioned product documentation with user access control.

## Features

✅ **Product Management** - Custom post type for products  
✅ **Version Control** - Taxonomy-based versioning system  
✅ **Custom URL Structure** - Clean URLs: `/docs/{product}/{version}/{doc-slug}/`  
✅ **Access Control** - Server-side user permissions per product  
✅ **Professional UI** - Clean, intuitive admin interface  
✅ **No JavaScript Dependencies** - Works without JavaScript for core functionality  

## Installation

### Method 1: WordPress Admin Panel

1. Download the plugin ZIP file
2. Go to WordPress Admin → Plugins → Add New
3. Click "Upload Plugin"
4. Choose the ZIP file and click "Install Now"
5. Click "Activate Plugin"
6. Go to Settings → Permalinks and click "Save Changes"

### Method 2: Manual Upload

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate via WordPress Admin → Plugins
3. Go to Settings → Permalinks and click "Save Changes"

## Quick Start Guide

### 1. Create a Product

1. Go to **Products → Add New**
2. Enter product name (e.g., "Analytics Platform")
3. Add description
4. Publish

### 2. Create Versions

1. Go to **Products → Versions**
2. Add versions: `1.0`, `1.1`, `2.0`
3. Edit your product and assign versions to it

### 3. Create Documentation

1. Go to **Documentation → Add New**
2. Write your documentation
3. In the sidebar, select:
   - **Product**: Choose your product
   - **Version**: Choose the version
4. Publish

**The URL will be:** `/docs/analytics-platform/1-0/your-doc-slug/`

### 4. Assign User Access

1. Go to **Products → Edit** any product
2. Scroll to "User Access Control"
3. Check users who should have access
4. Click "Update"

## Architecture

### Clean, Professional Design Principles

**No AJAX Required** - All core functionality works without JavaScript  
**Simple Meta Boxes** - Straightforward dropdowns, no complex interactions  
**Server-Side Security** - All access checks happen in PHP  
**Standard WordPress APIs** - Uses built-in WordPress functions  

### File Structure

```
product-documentation-system/
├── product-documentation-system.php    # Main plugin file
├── includes/
│   ├── class-post-types.php           # Register Products & Documentation
│   ├── class-taxonomies.php           # Register Version taxonomy
│   ├── class-meta-boxes.php           # Admin UI for assignments
│   ├── class-url-handler.php          # URL rewriting & routing
│   └── class-access-control.php       # Permission checking
└── templates/
    ├── single-documentation.php       # Documentation display
    └── access-denied.php              # Access denied page
```

### Technical Implementation

#### 1. Custom Post Types
- **Product**: Stores product information
- **Documentation**: Stores documentation content

#### 2. Custom Taxonomy
- **product_version**: Manages versions (1.0, 1.1, 2.0, etc.)
- Applied to both Products and Documentation
- Allows flexible version assignment

#### 3. Meta Data Storage
- `_pds_product_id`: Links documentation to product
- `_pds_product_version`: Stores version slug
- `_pds_accessible_products`: User meta with accessible product IDs

#### 4. URL Rewriting
**Pattern:** `^docs/([^/]+)/([^/]+)/([^/]+)/?$`

**Maps to:** `?product_slug=$1&version_slug=$2&doc_slug=$3`

**Example:**
- Input: `/docs/analytics-platform/1-0/getting-started/`
- Resolves to: Product "analytics-platform", Version "1-0", Doc "getting-started"

#### 5. Access Control Flow

```
User visits documentation URL
    ↓
URL Handler identifies product/version/doc
    ↓
Access Control checks permissions
    ↓
Is user admin? → YES → Grant access
    ↓ NO
Is user logged in? → NO → Redirect to login
    ↓ YES
Check user meta for product access
    ↓
Has access? → YES → Show documentation
    ↓ NO
Show access denied page (403)
```

## Usage Examples

### Example 1: Create Product Documentation

```
Product: "Email Marketing Suite"
Version: 1.0
Documentation: "Getting Started Guide"

Result URL: /docs/email-marketing-suite/1-0/getting-started-guide/
```

### Example 2: Multiple Versions

```
Product: "Analytics Platform"
Version 1.0: Basic features documentation
Version 2.0: Advanced features documentation

URLs:
- /docs/analytics-platform/1-0/installation/
- /docs/analytics-platform/2-0/installation/
```

## Testing Checklist

- [ ] Create 2+ products
- [ ] Add 3+ versions
- [ ] Create documentation for each product/version
- [ ] Verify URL structure works
- [ ] Create test user (non-admin)
- [ ] Assign access to one product only
- [ ] Test as admin - should see all
- [ ] Test as assigned user - should see only assigned product
- [ ] Test as non-assigned user - should see access denied
- [ ] Test non-logged-in user - should redirect to login

## Requirements Met

| Requirement | Implementation |
|------------|----------------|
| Products | Custom Post Type |
| Versions | Custom Taxonomy |
| Multiple Versions | Taxonomy allows unlimited versions |
| Documentation CPT | Custom Post Type |
| Product/Version Assignment | Meta boxes with dropdowns |
| URL Structure `/docs/{product}/{version}/{doc}/` | Custom rewrite rules |
| Dynamic URL Changes | Meta-based routing |
| Content Resolution | WP_Query with meta_query |
| 404 Handling | Proper status headers |
| User Access Assignment | Meta box with user list |
| Access Control | Server-side via template_redirect |
| Admin Override | capability check: manage_options |

## Key Differences from Previous Version

### What Changed

**Removed:**
- ❌ AJAX for version loading
- ❌ External JavaScript dependencies
- ❌ Complex admin scripts
- ❌ Over-engineered class structure

**Improved:**
- ✅ Simple HTML select dropdowns
- ✅ All versions shown in dropdown
- ✅ Pure PHP - no JavaScript required
- ✅ Cleaner, more maintainable code
- ✅ Professional, minimalist design
- ✅ Better performance

### Why This is Better

1. **Reliability** - No JavaScript means no browser compatibility issues
2. **Simplicity** - Easier to understand and maintain
3. **Performance** - No AJAX calls, faster page loads
4. **Accessibility** - Works with screen readers and keyboard navigation
5. **Professional** - Clean code following WordPress best practices

## Troubleshooting

### URLs showing 404

**Solution:**
1. Go to Settings → Permalinks
2. Click "Save Changes"
3. Clear browser cache

### Product/Version not saving

**Solution:**
1. Check that you selected both product AND version
2. Verify the documentation is published (not draft)
3. Check that the version is assigned to the product in Products → Edit Product

### Access control not working

**Solution:**
1. Verify user is not an administrator
2. Check that access was granted in Product → Edit → User Access Control
3. Test in incognito/private browsing mode

## Developer Notes

### Extending the Plugin

**Add custom fields to documentation:**
```php
add_action('add_meta_boxes', 'my_custom_meta_box');
```

**Customize templates:**
Copy templates to your theme:
- `single-documentation.php`
- `access-denied.php`

**Filter documentation queries:**
```php
add_filter('pds_documentation_query_args', 'my_custom_query');
```

## Security

- ✅ Nonce verification on all forms
- ✅ Capability checks before saving
- ✅ Data sanitization and escaping
- ✅ Server-side access control
- ✅ SQL injection prevention (prepared statements)

## Support

For issues or questions:
- GitHub Issues: [Your Repo URL]
- Email: your@email.com

## License

GPL v2 or later

---

**Version:** 2.0.0  
**Author:** Your Name  
**Tested up to:** WordPress 6.4  
