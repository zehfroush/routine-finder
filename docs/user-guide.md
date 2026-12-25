# Routine Finder user guide

Routine Finder adds a "find your routine" section to your store. Customers answer a few questions, see a set of matching products and add them all to the cart with one click and a discount.

- [Install and activate](#install-and-activate)
- [Add it to a page](#add-it-to-a-page)
- [Questions and answers](#questions-and-answers)
- [Routines, conditions and products](#routines-conditions-and-products)
- [Check combinations](#check-combinations)
- [Appearance and texts](#appearance-and-texts)
- [Discount and cart](#discount-and-cart)
- [Backup and transfer](#backup-and-transfer)
- [Troubleshooting](#troubleshooting)

## Install and activate

The plugin installs from a zip file and only needs WooCommerce.

1. In the WordPress dashboard, go to **Plugins > Add New Plugin**.
2. Click **Upload Plugin**, choose the zip file and click **Install Now**.
3. When the installation finishes, click **Activate**.
4. The settings are under **WooCommerce > Routine Finder**.

Two example questions and 8 example routines are already set up. You only need to choose products for each routine (see [Routines, conditions and products](#routines-conditions-and-products)). While a routine has no products, its card shows a reminder that only store managers can see, and customers get no products or buy button.

## Add it to a page

Use the `[routine_finder]` shortcode, or the **Routine Finder** element in the Flatsome UX Builder.

### Any theme

Add a Shortcode block (or any text or HTML element that supports shortcodes) and enter:

```
[routine_finder]
```

The shortcode accepts three optional attributes: `title`, `description` and `class` (an extra CSS class).

### Flatsome UX Builder

1. Open the page in **UX Builder**.
2. Where you want the finder, add a **Section** or a **Row** with one full-width column.
3. Click **+** and add the **Routine Finder** element from the **Content** category.
4. In the element options, you can change the title and description for this page. If you leave them empty, the texts from the plugin settings are used.
5. Save and publish.

### Layout

The finder looks best in a full-width column. When there is enough room, the questions and the result sit side by side. In a narrow column, such as on a tablet or in a half-width column, they stack automatically. On phones, the answers form two columns, the products stack and the buy button takes the full width.

## Questions and answers

In the **Questions & answers** tab, you can create as many questions and answers as you like. Customers see the questions in the same order as here.

| Task | How |
|---|---|
| Change a question | Edit the **Question text** field. |
| Add an answer | Click **+ Add answer** below that question's table. |
| Reorder | Use the ↑ and ↓ buttons next to a question or answer. |
| Delete | Click ✕. Related conditions in your routines are removed too. |
| Set the default answer | Select the circle in the **Default** column. This answer is preselected when the page opens. |
| Add a question | Click **+ Add question** at the bottom of the page. |

Set a default answer for every question, so customers see a complete routine right away. If a question has no default, customers see "Answer the questions to see your routine." until they answer it.

The **ID** is a short name for each question and answer, such as `adult`. Customers never see it and you do not need to change it. New answers get one automatically. If you do change an ID, the conditions in your routines are updated too.

When you are done, click **Save changes** at the bottom of the page. Until you save, you will see "You have unsaved changes."

## Routines, conditions and products

Each routine is one result card, with a title, products, a warning note, a price and a buy button. You will find them in the **Routines & products** tab. Click a routine's name to open it.

### How a routine is chosen

When a customer answers, **the first routine from the top** that matches the answers is shown. So place more specific routines higher. For example, "Braces and gum care" must be above "Braces", otherwise customers will always see "Braces".

### Routine fields

| Field | Description |
|---|---|
| Routine title | For example "Gum health routine". It is also shown in the cart. |
| Subtitle | Leave it empty to use the default text ("Our suggestion based on your answers"). |
| Discount for this routine | The discount percentage for this routine. Empty means the default discount at the top of the page. 0 means no discount. |
| Button text | Empty means the default text ("Add three items to cart"). |
| This routine is enabled | Clear this to hide the routine for a while without deleting it. |
| Note or warning | A yellow box below the products, for example "Use the medicated mouthwash for a short course." Leave it empty to hide the box. |

### When it is shown (conditions)

For each question, tick the answers that lead to this routine.

- Several ticks in one question mean **or**. "Sensitivity" and "Gum care" means the customer chose either one.
- Ticks in two questions mean **and**. "Adult" and "Gum care" means both must be chosen.
- If you tick nothing for a question, any answer to it is accepted. For example, "Kids routine" only has "Child" ticked, so the second answer does not matter.

### Products

1. Click **+ Add product**.
2. Type a few letters of the product name, its SKU or its ID, then choose it from the list.
3. The **Small label** is the colored text above the product name. If you leave it empty, the product's category name is used.
4. Change the order with ↑ and ↓. The background colors of the first four products come from the appearance settings.

A routine can have 1 to 6 products. The layout looks best with 3. For a variable product, such as a toothbrush in several colors, choose one specific variation.

### Other actions

- **+ Add routine** at the bottom of the page creates an empty routine.
- **Copy**, next to each routine, duplicates it. This is the quickest way to create similar routines.
- **✕** deletes the routine. To hide it for a while instead, clear **This routine is enabled**.

## Check combinations

The **Check combinations** tab lists every possible combination of answers and the routine customers see for it. It is a read-only overview and does not change anything.

- A red row marked **No routine** means customers with those answers see "There is no routine for this combination yet." Create a routine with matching conditions.
- An easy way to cover everything is to create one general routine with nothing ticked and put it at the end of the list.
- The **No products** label means a routine was found but has no products yet.

Look at this tab each time you change your questions or routines.

## Appearance and texts

The **Appearance & texts** tab controls the texts, colors and behavior. Fonts always come from your theme.

**Texts:** the section title, description, discount badge, button text, and the messages for success, errors and unavailable products. Three placeholders are filled in automatically:

| Placeholder | Replaced with | Use it in | Example |
|---|---|---|---|
| `{percent}` | The discount percentage | Discount badge | "{percent}% off when bought together" → "10% off when bought together" |
| `{count}` | The number of products, in words | Button text | "Add {count} items to cart" → "Add three items to cart" |
| `{routine}` | The routine name | Discount name in the cart | "{routine} discount" → "Gum health routine discount" |

**Colors:** there are 12 colors. The primary color is used for the button, the selected answer and the price. "Background of product 1" to "4" are the colors behind each product image. Click a color square to pick a color, or type its code, such as `#183282`. **Restore default colors** brings back the original colors.

**Display and behavior:**

- Corner radius in pixels (16 by default).
- After adding to cart: stay on the page, which opens the cart drawer in themes such as Flatsome, or go to the cart page.
- Show or hide the title and description, the progress bar and the crossed-out original price.
- Scroll to the result after the last answer on phones and tablets.
- Show the routine name below its products in the cart.
- Use Persian digits for the numbers this plugin prints.

**Text direction:** the finder follows your site language. It is left-to-right in languages such as English, and right-to-left in languages such as Persian and Arabic.

## Discount and cart

The buy button adds every product of the routine to the cart with one click, and the plugin calculates the discount itself. You do not need a separate bundle plugin.

- The cart and checkout show a separate line with the routine's discount as a negative amount.
- The discount only applies while **all products** of that routine are in the cart. If the customer removes one, the discount disappears.
- If the quantities differ, for example 2 toothbrushes and 1 toothpaste, the discount only covers complete sets.
- The price on the routine card is the price charged in the cart.
- Prices and stock are read live from WooCommerce. If you change a product's price, the routine's price changes too.
- If a product is out of stock, it is marked "Out of stock" and a message replaces the button.
- The routine name is saved with each product in the order as hidden metadata (`_rtf_routine`).

If a product is already on sale, the routine discount is calculated from its current sale price.

## Backup and transfer

In the **Backup** tab, you can save a copy of all settings or move them to another site.

- **Export:** **Download file** gives you a JSON file with your saved settings. Do this before making big changes.
- **Import:** choose a file or paste its contents, then click **Import settings**. This replaces your current settings.
- **Reset to defaults:** returns everything to its original state. This cannot be undone.

When you move settings from a test site to a live site, the product IDs must be the same on both. If they are not, choose the products again after importing.

Deleting the plugin from the dashboard also deletes its settings. Deactivating it does not.

## Troubleshooting

| Problem | Solution |
|---|---|
| The site still shows the old version after a settings change | Clear the page cache in your cache plugin, such as LiteSpeed Cache or WP Rocket. |
| The wrong routine is shown for a combination | Check the order of your routines. More specific ones must be higher. See the **Check combinations** tab. |
| "There is no routine for this combination yet." | Find the red row in the **Check combinations** tab and create a routine for it. |
| The routine card has no products | No products have been chosen for that routine, or they are drafts or were deleted. |
| There is no buy button, only an "unavailable" message | One of the products is out of stock. Update its stock or choose another product. |
| The cart drawer does not open after adding | In your theme's settings (in Flatsome, for example), check the option that opens the cart after adding a product. Or choose **Go to the cart page** in **Appearance & texts**. |
| The discount is missing from the cart | All products of the routine must be in the cart. Products added separately from their own product pages do not count toward the routine discount. |

Updating WordPress, WooCommerce or your theme does not delete the plugin's settings. The plugin does not modify theme or core files.
