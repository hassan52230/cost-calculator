# Formula Toggle Feature

This feature adds the ability to hide formulas in the preview section while keeping the calculation functionality intact. This is useful for intermediate calculations that you don't want to show to the end user.

## Features

- Toggle switch next to the settings button in the formula editor
- Hidden formulas are still calculated but not displayed in the preview
- Hidden formulas are still available for reference in other formulas
- Hidden state is saved when the calculator is saved
- Hidden state is correctly applied when the calculator is loaded in edit mode
- Hidden formulas are excluded from the total calculation in the frontend

## Files Added

1. `admin/css/formula-toggle.css` - Styles for the toggle switch
2. `admin/js/hide-formula-customizations.js` - Main JavaScript for the toggle functionality
3. `admin/js/formula-toggle-patch.js` - Patch for the formula collection code
4. `public/js/calculator-frontend-patch.js` - Patch for the frontend calculator
5. `admin/class-formula-hide-enqueue.php` - PHP class to enqueue the CSS and JS files

## Database Changes

The `rgcc_formulas` table has been updated to include a `hidden` column:

```sql
ALTER TABLE {$wpdb->prefix}rgcc_formulas ADD COLUMN hidden tinyint(1) NOT NULL DEFAULT '0';
```

## Usage

1. Edit a calculator
2. Add or edit a formula
3. Click the eye-slash icon next to the settings button to toggle the formula visibility
4. Save the calculator
5. The formula will be hidden in the preview section but still calculated

## Technical Details

### Admin Side

The toggle switch is added to each formula item in the editor. When the toggle is clicked, a hidden input field is updated with the toggle state. When the calculator is saved, the hidden state is included in the formula data.

### Frontend Side

The frontend calculator is patched to check if a formula is hidden before displaying it. If a formula is hidden, it is still calculated and the result is stored for reference in other formulas, but it is not displayed in the preview section.

### Database

The `hidden` column in the `rgcc_formulas` table stores the hidden state of each formula. The value is either `0` (visible) or `1` (hidden).

## Troubleshooting

If the toggle switch is not appearing, check the browser console for errors. The toggle switch should appear next to the settings button in the formula editor.

If the formula is still appearing in the preview section, check that the toggle switch is properly toggled and that the calculator has been saved.

## Credits

This feature was developed by [Your Name] for the Cost Calculator plugin. 