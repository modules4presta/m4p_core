# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the module uses
[semantic versioning](https://semver.org/).

## [1.35.0] - 2026-12-12

### Added

- **Shared settings › Screen widths**: the screen widths the M4P modules lay out by, e.g. the position of a floating
  button – a name and a starting width each, from 2 to 6, one list for every shop (`M4P_CORE_BREAKPOINTS`). Defaults:
  Phone from 0, Tablet from 720 px, Computer from 1200 px. Modules read it with `M4pCoreBreakpoints::all()`.

## [1.34.0] - 2026-12-12

### Added

- **M4P › Updates**: the installed and the latest version of the M4P theme and of each module bundled with it, with
  links to the changes and the zip of each update. The list comes once a day from the latest theme release on GitHub
  and is used only with a valid signature; the request sends nothing about the shop. The check can be switched off.
- A notice about new versions on the dashboard, the module list and the M4P pages.

## [1.33.0] - 2026-12-11

### Added

- **Sales model › Country from the browser language**: switches PrestaShop's detection of the visitor's country from
  the browser language (the same setting as International › Localization). Off, a visitor sees the prices and taxes
  of the shop country until they give an address.

## [1.32.0] - 2026-12-10

### Added

- A fresh install adds the newsletter photo, the hours of the sales desk (Monday to Friday, 8:00–16:00) and Polish
  names of the footer link blocks and the CMS pages that PrestaShop installs in English; nothing set before is
  changed.
- A fresh install adds the search results page to the filter template of ps_facetedsearch while it still has the
  pages PrestaShop installs, so the search results show the filters in the left column.

### Changed

- Installing m4p_core gives the rest of the request up to 300 seconds, so **Use this theme** installs all theme
  modules on a server with a 30-second PHP time limit.

## [1.31.1] - 2026-12-09

### Changed

- The labels m4p_core adds to e-mails (tax row, pickup point, parcel tracking link, order, attached file, customer,
  message) come with the module's own Polish and English translations, so a shop without them in its database shows
  them in the language of the e-mail.

## [1.31.0] - 2026-12-09

### Added

- E-mails of the M4P theme: the mail themes the shop theme carries in `mails/_theme/` are listed in Design > E-mail
  theme and by `prestashop:mail:generate`.
- Mail variables for every e-mail: `{shop_email}`, `{shop_phone}`, `{shop_contact_url}`, `{shop_address_line}`
  and `{shop_logo_light}` (the light logo of the recipient's language), and the footer contact block and the light
  logo as slots the theme renders from its partials; the status icons of the theme as slots.
- Shipping mails (`shipped`, `in_transit`): the carrier, the tracking number with the tracking link when the carrier
  has one, and where the order goes – the delivery address without phone, or for a carrier with the warehouse icon the
  pickup point. When the pickup point is the company address, the footer of that mail leaves the address out.
- Footer sentence with the recipient address: `{recipient_email}` (first recipient, escaped) and the slots that show it, set on `actionEmailSendBefore`.
- Company data: "Pickup point address" for the shipping mails; empty, the company address is used.
- Order confirmation: the image of each order line (`image_url` of the product list partial) and the tax row – added
  to the subtotal for prices without tax, "incl. VAT" under the total for prices with tax.

## [1.30.0] - 2026-12-07

### Added

- "Header": the screen width from which the header shows the full logo instead of the logo sign. Narrower screens
  show the sign; the low header after scrolling shows it at every width. Default 992 px (Bootstrap `lg`): phones
  and tablets show the sign.
- "Header": switch for the search field folding in the low header. On phones the field hides after scrolling and
  a magnifier in the header opens it. On by default.

## [1.29.1] - 2026-12-04

### Fixed

- A short date without the year drops the year together with its separator in every language date format, also
  with the year first (`Y-m-d` gives `12-07`).
- The theme sections of the settings page have Polish titles.

## [1.29.0] - 2026-12-04

### Added

- The texts the storefront shows (header strip, footer delivery, pickup and payment lines, newsletter, featured tile,
  title of an inactive tab, opening hours, payment names and notes in the checkout, the text for visitors instead of
  the price, the share capital and the legal name of the company) have a value per language; the settings page shows
  one field per language.
- Section "Names in other languages": the shop name, the logo, the light logo and the logo of e-mails, the account
  owner and the bank of the bank transfer module, carrier names and the unit of the unit price have a value per
  language. The storefront, its e-mails, the checkout and the order history show the value of their language; an empty
  field keeps the PrestaShop value, and PrestaShop itself is not changed. An e-mail takes the values of its recipient's
  language. Carrier names come through an override of `Carrier` that acts on the storefront only.
- `M4pCoreDates` and the Smarty modifier `m4p_date`: dates in the account, orders, discounts, wish lists and the
  delivery day follow the date format of the language (12.11.2026 in Polish, 12 Nov 2026 in English).
- `m4p_units` gives English sale units and counted words their plural (1 case, 3 cases; 5 items).
- Hooks `actionFrontControllerInitAfter`, `actionEmailSendBefore`, `actionPresentProduct` and
  `actionPresentProductListing`.

### Upgrade

- The upgrade gives every language the value stored so far for the texts above, registers the hooks and the
  `Carrier` override, and gives the default language the current PrestaShop values of the names. Stored values are kept.

## [1.26.2] - 2026-11-30

### Added

- The category header photo comes as `hero_image` in `$m4p_category` too: WebP copies 800, 1200 and 1600 px wide
  (none wider than the cover) as `srcset`, with the width and height of the largest one.

## [1.26.1] - 2026-11-27

### Added

- The storefront gets the width and height of the logo mark as `$m4p_logo_mark_size`, so a theme can give the image
  its real proportions.

## [1.26.0] - 2026-11-27

### Changed

- Product images: the size limit is off on a new install (largest file 0 KB) and is switched on by entering a size,
  for example 200 KB. A shop that already applies the limit keeps it after the upgrade.

## [1.25.0] - 2026-11-27

### Added

- Section "Sales model": the shop sells to companies (B2B), consumers (B2C, default on a new install) or
  both (`SHOP_MODE`), and the customer groups that get the company view when it sells to both
  (`B2B_GROUPS`). `M4pCoreShopMode::current()` gives the view of the current visitor; a module can replace
  the model for one visitor on the `actionM4pCoreShopMode` hook.
- `Group::getPriceDisplayMethod()` override: in the consumer view the storefront shows gross prices to every
  customer group; the back office keeps the group setting.
- Company data: court register number, registry court, share capital, veterinary approval number and the
  privacy policy page linked in the checkout.
- Section "Sales department": phone, hours per weekday and e-mail (`SALES_PHONE`, `SALES_HOURS`,
  `SALES_EMAIL`), read by the header strip, the footer and m4p_contactwidget; empty fields fall back to
  m4p_contactwidget and the shop contact details.
- Section "Footer": light logo for dark backgrounds, payment methods, delivery and pickup.
- Section "Newsletter": the CMS page with the sending and unsubscribing rules, the title, the text and the
  photo next to the sign-up form (`$m4p_newsletter`).
- Section "Delivery": order cut-off (default 14:00) and delivery days (default Monday to Friday), one value for
  the header strip, the mini cart and m4p_homeintro.
- Section "Header": strip above the header with its texts for visitors and for the consumer view (`{cutoff}`
  placeholder), low header after scrolling on phones, dimmed page and recommended product in the category
  panel, subcategory tiles on the category page (0–8, default 4), the product feature with the pack size and
  the logo sign for phones (`$m4p_logo_mark`, stored under `img/m4p_logo/`).
- Section "Home page: Featured": label, title, description and link of the text tile that opens the Featured
  row (`$m4p_featured_tile`).
- Section "Cart": after adding a product the mini cart opens (default) or a window with a summary.
- Section "Windows": animation of the theme's windows (on or off, fade, grow or slide, opening time), printed as
  the `--modal-*` custom properties.
- Section "Product page": the features with the origin and the sale unit, up to three facts with an icon and
  the text visitors see instead of the price.
- Section "Product page: content cards": the features with the ingredients, the allergens, "Free from" and the
  nutrition basis, the rows of the nutrition table and its indented "of which" rows. The upgrade picks the
  features by their usual names.
- Section "Payment and delivery methods": an icon for every carrier and payment module (automatic from the
  carrier name or the module when not chosen), and the name and the line under it of every payment method in
  the checkout.
- Section "Customer account: orders": the statuses of the "To pay" and "In progress" filters (automatic from
  the status settings when not chosen) and the orders per page (default 20).
- Section "Product images": the largest file (default 200 KB, 0 turns it off) and the longest side of the
  original (default 1440 px). After an upload, an import or a thumbnail regeneration (`actionWatermark`) the
  original becomes a JPEG within the longest side and every file above the limit is compressed again until it
  fits; files still above it are written to the log.
- Section "Browser tab": the title shown while the customer is on another tab (`window.m4pTabBlurTitle`).
- Field types `time`, `days` and `week` for sections; a `days` field marked `optional` may stay empty.
- Template variables for the M4P theme on `actionFrontControllerSetVariables`, also for the AJAX refresh of the
  mini cart: `$m4p_shop`, `$m4p_header`, `$m4p_footer`, `$priceDisplay`, `$m4p_product`, `$m4p_category`,
  `$m4p_listing`, `$m4p_bestsellers` (search and 404 pages), `$m4p_cart` (cart and checkout), `$m4p_methods`,
  `$m4p_order` and `$m4p_order_transfer` (order confirmation, order page, guest tracking), `$m4p_account`,
  `$m4p_history`, `$m4p_order_tones`, `$m4p_wishlists`, `$m4p_discounts` and `$m4p_slips` (customer account).
- `displayM4pPrice` hook: the second price line of a product or cart line,
  `{hook h='displayM4pPrice' product=$product tax=true}`.
- Template modifiers `{$quantity|m4p_units:$unit}` (Polish plural forms of sale units, with `:'from'` for the
  genitive), `{$name|m4p_nbsp}` (no-break space between a number and its unit) and `{$amount|m4p_price}`.
- Front controllers `checkoutaddress` (moves the cart onto a saved address picked in the one-page checkout) and
  `wishlistquantity` (sets the quantity of a product on a shopping list of blockwishlist); both need the
  front-office token and a signed-in customer.
- One-page checkout: the delivery country chosen in the address form sets the context country until the cart
  has an address, so carriers, shipping costs and payment methods follow it.
- Table of contents of a CMS page (`$cms_toc`) from its H2 headings, each heading given an id; the layout
  "document" shows it, "page" never, "auto" from two headings. The number that opens a heading sits in
  `<span class="m4p-cms-number">`, and every body cell of a table with `<thead>` gets the label of its column
  in `data-label`.
- `M4pCoreCategoryImage::ensure()`: makes a missing size of a category image or thumbnail on its first view, so
  a theme enabled after the upload needs no thumbnail regeneration for categories.

### Changed

- The upgrade stores "Companies (B2B)" as the sales model of a shop that has no value yet, so an existing shop
  keeps the view it shows, and fills the new sections from m4p_homeintro, m4p_themesettings and
  m4p_contactwidget where those hold a value.
- The theme sections leave out the tokens owned by the "Windows" section.

## [1.4.0] - 2026-10-28

### Changed

- The theme sections hold every custom property of the theme's tokens file except the `--font-*`
  ones, which are left to the theme.
- The compiled theme CSS is one `:root` rule, kept in a single stored value and printed in the page
  head.

### Removed

- Typeface handling: the "Theme: fonts" section, the download from Google Fonts and the font files
  served from `img/m4p_core/fonts/`. The `M4P_CORE_FONT_*` values stay in the database, so a module
  that takes the typefaces over finds them where they were.

## [1.3.0] - 2026-10-27

### Changed

- The layout of a CMS page is stored per shop, like the date of its last change, so a page shared
  by several shops can be laid out differently in each.
- The date of the last change of a CMS page is written by the database clock.
- `M4pCoreSettings::set()` takes the shop to write to, and falls back to the shop of the current
  context.
- Both back-office pages name the shop the way the multistore selector does, and the shop name from
  the front office when the installation has one shop.

## [1.2.0] - 2026-10-21

### Added

- Layout choice in the CMS page form: automatic, document with a table of contents, or a regular
  page; available to the theme as `layout`.

## [1.1.0] - 2026-10-16

### Added

- Theme sections built from the active theme's tokens file: every CSS custom property becomes a
  field, printed in the page head when filled.
- Heading and body fonts from Google Fonts or an uploaded file, both served from the shop.
- Date of the last content change of each CMS page, available to the theme as `date_upd`.
- Field types `color`, `css` and `file` for sections added by other modules.

## [1.0.0] - 2026-10-16

### Added

- Shared settings for the Modules4Presta modules, stored per shop as `M4P_CORE_*` rows in
  `configuration`.
- Two back-office pages under one menu entry: an overview and the settings themselves, one section
  at a time.
- Built-in sections: company data, measurement, addresses.
- `actionM4pCoreSections`, the hook another module uses to add its own section; sections and fields
  are validated before they are rendered.
- `M4P_CORE_SCHEMA`, the version of the settings a reading module can compare against.
- Validation per field type for e-mail, address, phone, number, choice and text.
- An action that adds the pages back on a shop whose database predates the module.
- English and Polish catalogues.
