# Routine Finder for WooCommerce

A small, free WordPress plugin that adds a "find your routine" quiz to a WooCommerce store. Customers answer a few questions, see a matching set of products, and add the whole set to the cart with one click and a bundle discount.

The default content is an oral-care example (toothbrush, toothpaste, mouthwash). Every question, answer, routine, color and customer-facing setting can be changed, so it works just as well for skincare, coffee, supplements or anything else sold in sets.

![The quiz on the left and the recommended routine on the right, with a bundle price and one add-to-cart button](docs/images/finder.png)

## Features

- **Any number of questions and answers**, with an optional default answer for each question
- **Routines with conditions**: choose which answers lead to which set of 1 to 6 products
- **Bundle discount** handled by the plugin itself, with one global percentage and an optional override per routine
- **One-click add to cart** for the whole routine
- **Live prices and stock** read from WooCommerce
- **Combination checker** that shows which routine customers get for every possible set of answers
- **Editable texts, 12 colors and layout options**; fonts come from your theme
- **Import, export and reset** of all settings as JSON
- **Shortcode**, plus an element for the Flatsome UX Builder
- **Left-to-right and right-to-left** layouts, following the language of your site
- **Lightweight front end**: no jQuery dependency

## Settings

Everything is managed in the WordPress dashboard, with no code:

![Settings page with the conditions and products of one routine](docs/images/settings.png)

*Screenshots use sample products and prices.*

## Requirements

| | Minimum |
|---|---|
| WordPress | 6.0 |
| WooCommerce | 7.0 |
| PHP | 7.4 |

The Flatsome theme is optional.

## Installation

1. On this page, choose **Code > Download ZIP**.
2. In WordPress, go to **Plugins > Add New Plugin > Upload Plugin**, choose the zip file and click **Install Now**.
3. Click **Activate**.
4. Go to **WooCommerce > Routine Finder** and open the **Routines & products** tab. Choose products for each routine and save.
5. Add the shortcode to any page:

```
[routine_finder]
```

You can override the title and description for a single page:

```
[routine_finder title="Find your set" description="Two quick questions."]
```

## Documentation

- [User guide](docs/user-guide.md): settings, routines, discounts, backups and troubleshooting
- [Changelog](CHANGELOG.md)

## For developers

| File | Purpose |
|---|---|
| `routine-finder.php` | Plugin bootstrap and WooCommerce compatibility declarations |
| `includes/class-rtf-settings.php` | Default content, reading and sanitizing settings |
| `includes/class-rtf-frontend.php` | Shortcode and HTML output |
| `includes/class-rtf-cart.php` | Add to cart, discount and order item meta |
| `includes/class-rtf-admin.php` | Settings page and product search |
| `includes/class-rtf-flatsome.php` | Flatsome UX Builder element |
| `assets/` | CSS and JavaScript, with no build step |

- Settings are stored in a single option, `rtf_settings`, which is removed when the plugin is deleted.
- After a routine is added to the cart, a `rtf:added` event fires on `document.body` with the routine ID in `event.detail.routine`.
- If you insert the finder into a page dynamically, dispatch a `rtf:init` event on `document` to initialize it.

## Contributing

Bug reports and pull requests are welcome.

## License

Free to use, change and share under the [GNU General Public License v2.0](LICENSE) or later.
