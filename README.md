# Cost Calculator (WordPress plugin)

A drag-and-drop calculator builder for WordPress. Build payroll, hiring-cost, tax or service-quote calculators in the admin panel and embed them on any page with a shortcode.

## Features

- **Visual builder:** add fields (number, dropdown, slider, options) and arrange them in the editor
- **Formulas:** reference other fields, use `if / else` conditions, and chain intermediate results
- **Hidden formulas:** calculate a value without showing it to visitors (see [README-formula-toggle.md](README-formula-toggle.md))
- **Templates:** default, minimal, modern, service quote and tax calculator layouts
- **Leads:** collect visitor details from a calculator and view them in the admin, with SMTP email settings
- **AJAX saving** of calculators and settings

## Install

1. Copy this folder into `wp-content/plugins/cost-calculator`.
2. Activate **Cost Calculator** under *Plugins* in WordPress.
3. Open the **Cost Calculator** menu in the admin and create a calculator.

## Usage

Put the shortcode on any page or post, using the ID shown in the calculator list:

```
[cost_calculator id="1"]
```

See `shortcode-example.html` for more examples.

## Structure

| Folder | Contents |
|---|---|
| `cost-calculator.php` | Plugin entry point |
| `includes/` | Core classes: calculator, fields, shortcode, AJAX, templates |
| `admin/` | Admin pages, editor scripts and styles, SQL migrations |
| `public/` | Front-end calculator script and styles |
| `templates/` | Calculator layouts |
| `assets/` | Shared CSS and JS |

## Tech

PHP, WordPress plugin API, MySQL (`$wpdb`), jQuery and jQuery UI.
