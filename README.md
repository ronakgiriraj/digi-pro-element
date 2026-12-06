# Digi Pro Element

A lightweight, modular, open-source Elementor toolkit. It provides a theme builder, Secure Custom Fields dynamic tags, and four essential post widgets without loading frontend assets unless they are actually used.

- **Requires:** WordPress 6.2+, PHP 7.4+, Elementor
- **License:** GPLv2 or later
- **Text domain:** `digi-pro-element`

## What Is Included

### Theme Builder

A private `digi_templates` post type under the **Digi Pro** admin menu. Every template has:

| Condition | Values |
| --- | --- |
| Template Type | `header`, `footer`, `single`, `archive`, `404` |
| Display Location | `entire_site`, `all_singular`, `post_type`, `all_archives`, `page_404`, `disabled` |
| Priority | Numeric, default `10` |

When several templates match, the **highest priority wins**. If priorities are equal, the most recently created template wins.

Set the conditions in the WordPress editor's **Template Conditions** box and save the template before opening it in Elementor. Elementor's editor does not submit classic meta-box fields; conditions already saved are preserved when Elementor saves the template.

Headers and footers replace the active theme templates while preserving `wp_head()`, `wp_body_open()`, and `wp_footer()`:

- **Classic themes:** `get_header` / `get_footer` replacement.
- **Block themes (FSE):** `render_block` replacement for `core/template-part` blocks whose `area` or `slug` is a header/footer area.

Single, archive, and 404 templates are rendered through `templates/canvas.php`. The canvas switches between classic theme template functions and a full block-theme document (`wp_head()`, `wp_body_open()`, block template parts, `wp_footer()`).

### Widgets

- **Post Title** — dynamic H1–H6/div/span title, optional post link, typography and color.
- **Post Content** — full content or excerpt.
- **Featured Image** — image size, aspect ratio, border radius, optional post link.
- **Post Grid** — any public post type, taxonomy filtering, responsive columns, image/title/excerpt/meta, pagination. Its CSS is loaded only when the widget is rendered.

### SCF Dynamic Tags

Available when Secure Custom Fields (or ACF) exposes the `acf_get_field_groups()` API:

- **SCF Text** — text, textarea, wysiwyg, number, email, select, radio, date picker. Includes before/after/fallback controls.
- **SCF Image** — array, ID, and URL image formats. Includes a fallback image.
- **SCF URL** — url, link, file, and page link fields.
- **SCF Gallery** — gallery fields returned as `[ ['id' => 123], ... ]`.

### Digi Custom CSS

A **Digi Custom CSS** control is added to the Advanced tab of widgets, sections, and containers. Use the `selector` keyword:

```css
selector {
	color: red;
}

selector .child {
	padding: 1rem;
}
```

The CSS is compiled into Elementor's generated stylesheet — no additional inline `<style>` blocks.

## Developer Hooks

### Register Widgets

Fires after Digi Pro registers its core widgets. Use it from a client addon:

```php
add_action(
	'digi_pro/widgets/register',
	function ( $widgets_manager, $digi_pro ) {
		$widgets_manager->register( new My_Client_Widget() );
	},
	10,
	2
);
```

### Base Widget Class

Extend `\DigiPro\Base\Widget_Base` to inherit the `digi-pro-widgets` category and safe helpers:

```php
namespace My_Addon\Widgets;

use DigiPro\Base\Widget_Base;
use Elementor\Controls_Manager;

class My_Client_Widget extends Widget_Base {

	public function get_name() {
		return 'my-client-widget';
	}

	public function get_title() {
		return __( 'My Client Widget', 'my-addon' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', [ 'label' => __( 'Content', 'my-addon' ) ] );
		$this->add_control( 'heading', [
			'label'   => __( 'Heading', 'my-addon' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Hello', 'my-addon' ),
		] );
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		echo '<h2>' . esc_html( $settings['heading'] ) . '</h2>';
	}
}
```

Helpers available on the base class:

| Method | Purpose |
| --- | --- |
| `get_current_post_id()` | Safely resolve the current post ID. |
| `get_query_args( array $args )` | Sanitized `WP_Query` arguments (post type, paging, order, tax query). |
| `get_post_type_options()` | Public post type options for controls. |
| `get_image_size_options()` | Registered image sizes for controls. |
| `get_safe_tag( $tag, $allowed, $fallback )` | Whitelist an HTML tag. |
| `render_empty_notice( $message )` | Editor-only empty-data notice. |
| `is_edit_mode()` | Whether Elementor edit mode is active. |

### Theme Builder Filters

```php
// Override the winning template ID for a type.
add_filter( 'digi_pro/theme_builder/template_id', function ( $id, $type, $matches ) {
	return $id;
}, 10, 3 );

// Override the entire active map.
add_filter( 'digi_pro/theme_builder/active_templates', function ( array $active ) {
	return $active;
} );

// Replace the single/archive/404 canvas wrapper.
add_filter( 'digi_pro/theme_builder/template_path', function ( $path, $type, $template_id ) {
	return $path;
}, 10, 3 );

// Replace the header or footer wrapper entirely.
add_filter( 'digi_pro/theme_builder/header_path', function ( $path, $template_id ) {
	return $path;
}, 10, 2 );

add_filter( 'digi_pro/theme_builder/footer_path', function ( $path, $template_id ) {
	return $path;
}, 10, 2 );

// Change the accessibility skip link.
add_filter( 'digi_pro/theme_builder/skip_link_target', function () {
	return '#main';
} );

add_filter( 'digi_pro/theme_builder/skip_link_text', function () {
	return __( 'Skip to main content', 'my-addon' );
} );
```

### Theme Builder Actions

```php
do_action( 'digi_pro/theme_builder/before_header', $template_id );
do_action( 'digi_pro/theme_builder/after_header', $template_id );
do_action( 'digi_pro/theme_builder/before_footer', $template_id );
do_action( 'digi_pro/theme_builder/after_footer', $template_id );
```

### Programmatic Template Conditions

Template conditions are stored as post meta on `digi_templates`:

| Meta key | Value |
| --- | --- |
| `_digi_template_type` | `header`, `footer`, `single`, `archive`, `404` |
| `_digi_display_location` | `entire_site`, `all_singular`, `post_type`, `all_archives`, `page_404`, `disabled` |
| `_digi_post_type` | Public post type slug when location is `post_type` |
| `_digi_priority` | Integer |

## Asset Loading

Widget styles are registered and declared through `get_style_depends()`, so Elementor loads them only when the widget is present. Theme builder styles are loaded only when a header or footer override is active. There are no global frontend scripts.

## File Structure

```
digi-pro-element/
├── digi-pro-element.php
├── includes/
│   ├── Plugin.php
│   ├── Base/Widget_Base.php
│   ├── ThemeBuilder/{CPT,Conditions,Renderer}.php
│   ├── DynamicTags/{Module,Field_Helper}.php
│   ├── DynamicTags/Tags/{SCF_Text,SCF_Image,SCF_URL,SCF_Gallery}.php
│   ├── Extensions/Custom_CSS.php
│   └── Widgets/{Post_Title,Post_Content,Featured_Image,Post_Grid}.php
├── templates/{canvas,header,footer}.php
└── assets/css/{widgets,post-grid,frontend}.css
```

## Client Addon Starter

The companion plugin `digi-client-addon-starter` is a boilerplate that verifies `\DigiPro\Plugin`, hooks into `digi_pro/widgets/register`, and includes a sample `Client_Hero_Section` widget with isolated CSS.
