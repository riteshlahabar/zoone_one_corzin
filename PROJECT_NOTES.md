# Zoone One — Project Notes

Approved development rules and open decisions for this repository. Follow them for every change and keep this file updated.

## 1. Project overview

- Existing Laravel multivendor e-commerce project with separate Admin, Seller and Customer panels (`modules/Admin`, `modules/Seller`, `modules/Customer`), built with Livewire.
- Inspect the relevant existing code before making changes.
- Goal: a complete, practical, scalable and maintainable platform without unnecessary fields, tables, packages or complicated architecture.

## 2. General development rules

- Follow approved business requirements only. Do not assume extra requirements or build for hypothetical future needs.
- Keep the implementation simple, clean and maintainable.
- Follow the existing architecture (modules + Livewire components). Reuse existing controllers, models, routes, middleware, layouts and components.
- No duplicate modules or alternative implementations.
- No unnecessary services, repositories, interfaces, traits or helper classes.
- No new Composer or NPM packages without approval.
- Stay compatible with the existing Laravel/PHP versions and hosting environment.
- If a requirement is unclear, ask before implementing.
- Do not redesign unrelated modules.

## 3. Database rules

- Create only necessary tables and columns. Numeric IDs for primary keys and relationships.
- No slug columns unless explicitly requested.
- No automatic UUIDs, metadata, soft deletes, unnecessary JSON columns or extra configuration fields.
- No unnecessary relationships, no duplicated data, no unnecessarily stored calculated values.
- Reuse existing tables wherever possible.
- Show the proposed structure, explain each new table/column, and get approval before any schema change.
- Never edit already-run migrations; add new migrations instead.
- Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, `db:seed`, destructive SQL or table truncation without explicit confirmation.

## 4. Modifying and removing existing code

- Modify the existing implementation directly. No second implementation, no duplicate controllers, models, methods, routes or views.
- Identify all dependencies before removing anything.
- After approval, remove obsolete fields, tables, relationships, validation rules, routes, views and code completely within the approved scope.
- Do not just hide fields on the frontend while keeping the backend. Do not comment out obsolete code. Do not keep code "for later".
- Preserve valid existing functionality and customer data. Verify no broken references remain.
- If unnecessary slug columns or media-library code exist, audit dependencies and propose complete removal.

## 5. File and image uploading

- Direct uploading everywhere: standard file input (single or multiple as needed), Laravel `Storage`.
- Store the file path on the module's own record; use a simple module-specific related table when multiple files need separate records.
- Preview before upload, show existing images when editing, allow individual replacement and removal, keep existing images when editing unrelated fields.
- Validate file type, MIME type and size.
- Delete obsolete files after successful replacement/deletion, but never while another record still references them.
- Do not create a media library, media manager, generic gallery, media selection popup, generic media table, media ID relationships or separate media module.
- No Spatie Media Library or similar packages without approval.
- Ask before adding text, captions or overlays on images.

## 6. Admin Panel — banner management

- Keep it simple: direct image upload inside the banner create/edit forms; complete banner CRUD in the Admin Panel.
- Single or multiple images according to the approved banner sections.
- Do not add slug, title, subtitle, description, button text/URL, colours, alignment, overlay, animation, device type, start/end dates, scheduling or SEO fields unless explicitly approved.
- Redirection, display order, active status and separate mobile/desktop images need confirmation (see pending decisions).
- No connection to a media library.

## 7. Admin Panel — homepage content

- Only the sections required by the approved design and business requirements; keep each simple.
- Direct image uploading per section; multiple images where required.
- Reuse existing product, seller, category and subcategory data. No duplicate master data.
- Ask before adding text over images, buttons, links, descriptions or configuration options.
- No page builder, drag-and-drop CMS, widget system, media library, dynamic layout configuration or complex homepage architecture.
- Show proposed sections, form fields and database structure before implementation.

## 8. Admin and Seller panel separation

- Keep the existing separation. Use the existing authentication, guards, middleware and authorization. Do not merge panels or duplicate auth.

**Admin Panel:** marketplace categories and subcategories, seller management, seller marketplace-category assignment, banners, homepage content, brands (if required), standard product attributes (subject to confirmation), viewing products from all sellers, marketplace-level configuration.

**Seller Panel:** product create/edit/delete, product images, specifications, variations, pricing, stock, managing own product status.

- Products are created through the Seller Panel only. No product creation form in the Admin Panel.
- Admin product editing, approval, rejection and suspension must be discussed before implementation.

## 9. Marketplace categories — Admin Panel

- Admin manages marketplace categories (e.g. Electronics, Clothing, Grocery, Footwear, Furniture, Cosmetics, Home Appliances, Jewellery — examples only, never hardcoded).
- Complete, simple category CRUD in the Admin Panel.
- No automatic slug, SEO fields, metadata, icons, descriptions or other unnecessary fields.
- Category image, if required, by direct upload.
- Check dependencies before deleting a category linked to sellers or products.

## 10. Marketplace category at seller registration

- The seller selects a marketplace category during registration; it is stored on the seller's account.
- Current design: one marketplace category per seller.
- When adding a product: take the category from the authenticated seller's account. No category dropdown, no re-selection, no products under unrelated categories, never trust a category ID from the frontend.
- Don't store the marketplace category on product records if it can be derived from existing relationships; explain first if direct storage is needed.
- How category changes for existing sellers are handled: to be decided (see pending decisions).

## 11. Marketplace subcategories — Admin Panel

- Admin manages subcategories; each belongs to one marketplace category (e.g. Electronics → Mobile Phones, Laptops, Chargers; examples only).
- Admin can add, view, edit and delete subcategories.
- No duplicate subcategory names within the same marketplace category.
- Protect existing product relationships when editing or deleting subcategories.
- No unlimited nesting; ask before adding more hierarchy levels.
- Sellers must not create or modify marketplace subcategories. Sellers who need one contact the admin — no formal request module unless requested.

## 12. Seller Panel — subcategory selection

- Add/Edit Product form: identify the seller's registered category automatically and show a dropdown of only that category's subcategories.
- No marketplace-category dropdown and no seller dropdown.
- Validate the seller ↔ category ↔ subcategory relationship on the backend on create and edit; never rely on frontend restrictions only.

## Testing rules

### What counts as verified

Syntax checks, successful migrations, successful seeders, existing records, registered routes or the app starting do **not** prove that business functionality works. Do not report untested functionality as passed.

### Seeders, test files and data

- No new seeders, factories or test files without approval. Do not modify existing seeders unnecessarily.
- Reuse existing tests (`tests/Smoke`, `modules/*/Tests`). If a permanent new test is needed, explain why and get approval. Recommend focused regression tests for critical financial, security or authorization logic.
- Create test data through the actual application forms or HTTP endpoints, never by inserting rows directly. No unnecessary dummy vendors, customers, products, orders or subscriptions. No debug files, temporary scripts, test routes or mock services.
- Never touch production data.

### Testing order

1. Inspect modified files
2. PHP syntax (`php -l`)
3. Relevant routes (`php artisan route:list --path=...`, filtered)
4. Database structure and relationships
5. Relevant existing automated tests (`php artisan test --filter=...`)
6. Actual HTTP requests: auth, authorization, create/edit/delete, validation errors, uploads, response codes, redirects, business rules — successful and invalid requests. Never bypass auth, CSRF, validation or middleware. Confirm a vendor cannot access another vendor's records.
7. Targeted browser testing where UI matters (forms, dynamic fields, dropdown dependencies, image previews, JS, modals, menus, responsive layouts). Prefer DOM, console and network inspection over screenshots. Reuse the logged-in session.
8. Verify the database changes produced by those requests (read-only queries)
9. Check relevant recent log entries only
10. Final verification report

### Financial and business logic

For subscriptions, commissions, payments, orders, bookings and settlements, verify real calculations and state transitions, including: subscription-only, commission-only and subscription+commission vendors; expiry and renewal; commission priority; zero-percent commission; vendor suspension; store deactivation; invalid payment; duplicate payment and duplicate commission prevention; unauthorized access; historical financial data preservation. Sandbox/offline payments only — never real payments or settlements without approval.

### Regression

Verify directly affected modules and shared dependencies after each change. Run the broader existing suite after major changes to auth, authorization, database architecture, shared components, payments, subscriptions, commissions, orders or bookings.

### Token economy

Don't re-read unchanged files, scan the whole project for a local change, print whole files, dump databases or full logs, or repeat successful checks. Filter command output. Keep summaries concise — but never skip necessary verification.

### Final verification report (after each module)

Module, files modified, testing methods, actual results, passed, failed, issues fixed, not tested, remaining issues. Label each item as: syntax verified / backend verified / database verified / browser verified / business logic verified / not tested. Report any missing access or environment limitation instead of claiming success.

## Testing environment (local only, never committed)

- Isolated MariaDB test database `zooneone_test`; production database is never used.
- `.env`, `vendor/` and test databases are gitignored and must never be committed.
- `MAIL_MAILER=log`, `PAYMENT_DRIVER=offline` — no real emails or payments.
- Existing regression harness: `php artisan test --testsuite=Smoke` (in-memory SQLite, isolated).

---

## Pending decisions

Questions waiting for the owner's decision before implementation.
Update the **Decision** column when answered and move the row to *Decided*.

### Open

#### Banners (rule 6) — table `home_banners`, module `modules/Admin/Banner`

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 1 | `title` | Optional, max 80 chars, used only as the image alt text | — |
| 2 | Redirection | `link_type` + `link_target_id` / `link_url`: link to a category, store, product or external URL | — |
| 3 | Display order | `sort_order` | — |
| 4 | Active / inactive | `is_active` | — |
| 5 | Scheduling | `starts_at` / `ends_at` (rule 6 says not to add this unless approved) | — |
| 6 | Admin CSV import of banners | `HomeBannerImportRules`, used by `HomeBannerList` | — |
| 7 | Separate mobile and desktop images | Not implemented — one image per banner | — |

#### Admin product functions (rule 8) — module `modules/Admin/Catalog`

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 8 | Admin CSV product import | `ImportsItems` creates/updates products for any seller, matched by store and category **slug** (since rules 9–12 the slug must be a subcategory of that store's category). Conflicts with "products created through the Seller Panel only" | — |
| 9a | Approve / reject products | `ItemModeration` screen | — |
| 9b | Bulk reprice by percentage | `DecidesItemsInBulk::applyBulkPrice` | — |
| 9c | Bulk withdraw | `DecidesItemsInBulk` | — |

#### Homepage (rule 7) — `modules/Customer/Home`

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 10 | Approved homepage sections | Hero banners, categories, quick links, nearby, products, services, stores, seller banner. All are built from existing data; banners are the only admin-managed content | — |

#### Slug columns (rule 3 / 4)

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 11 | Slug columns | Present on `super_categories`, `categories`, `sellers`, `items`, `cms_pages`. Not to be touched until requested; removal needs a dependency audit and proposal first (admin CSV import in #8 depends on them) | — |

#### Found while implementing (not yet fixed)

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 19 | Messages from table row actions and imports are not shown | A blocked delete (e.g. a category with subcategories) or a failed import is correctly refused, but its error message never appears — it is lost after the Livewire update. Affects every admin/seller list (super categories too), so it is a shared-component issue, not a category one | — |
| 20 | Regression tests for rules 10–12 | The three test files for the removed seller-category features were deleted. Proposed (needs approval): one focused test file for subcategory rules — form shows only the store's subcategories, a foreign/top-level id is refused, admin category change is blocked when the store has products, migrated items stay draft until re-filed | — |

### Decided

| # | Item | Decision (12-12-2026) |
|---|------|-----------------------|
| 12 | Product / Services / Both type step at registration | Keep it |
| 13 | One marketplace category per seller | Approved: `sellers.category_id` replaces the `category_seller` pivot |
| 14 | Subcategories | Approved: two levels in the existing `categories` table, admin subcategory CRUD, names unique per parent |
| 15 | Seller-created categories | Approved: removed completely; products store only their admin subcategory |
| 16 | Existing products on a top-level category | Moved to Draft until the seller picks a subcategory |
| 17 | Category change for an existing seller | Admin only, and only while the store has no products or services |
| 18 | Category fields | Keep image, sort order, active; `icon` column dropped |

## Implemented

### Rules 9–12 — categories and subcategories (12-12-2026)

- **Database** (new migrations, `2026_12_13_1000*`): `sellers.category_id` added and back-filled from the pivot (subcategory links count as their parent; several → the one with most items), pivot dropped; items not under a subcategory of their store's category set to Draft (rejected stay rejected); `items.seller_category_id` and `seller_categories` dropped; `categories.icon` dropped.
- **Admin › Categories**: one form for categories and subcategories (Parent select lists marketplace categories only). Guards: two levels only; unique name per level; a category with subcategories, sellers or products cannot become a subcategory or change super category; a subcategory with products keeps its parent; delete refused while anything uses it. Category image can now be removed (file deleted).
- **Admin › Sellers › Marketplace category**: new screen to change a store's category; refused while the store has products/services; recorded in the account history.
- **Registration**: offers only active marketplace (top-level) categories; stored on `sellers.category_id`.
- **Seller panel**: Product/Service categories screens, routes, menus, imports and the seller's own category form removed. Add/Edit product and service show only the subcategories of the store's category (no category or seller dropdown); the id is re-checked on save and again in `UpsertItemAction`. Imports use a `subcategory` column. Publishing (seller or admin) is refused until the item sits under a subcategory of its store's category.
- **Storefront**: store shelf grouped by subcategory; category pages and the services directory include their subcategories; booking questions set on a category apply to its subcategories; GST default falls back from subcategory to its category.
