# Zoone One — Project Requirements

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

## 13. Dynamic product architecture

- Support different product types across all marketplace categories with: common product fields, dynamic subcategory-specific attributes, optional variations, direct image uploading.
- No separate product table per category (electronics, clothing, grocery, …). No fixed columns for every possible specification.
- New categories, subcategories and attributes must work without source code changes.

## 14. Admin Panel — standard product attributes

- Recommended approach: admin defines standard attributes per marketplace subcategory. **Confirm with the owner before implementing.**
- Attribute configuration only: name, input type, options (where applicable), required/optional, used for variations (yes/no).
- Input types: text, number, textarea, dropdown, multiple selection, yes/no.
- Examples (examples only, never hardcoded): Mobile Phones — RAM, storage, processor, battery, screen size, colour, OS. Clothing — size, colour, fabric, fit, sleeve, pattern, wash care. Grocery — net weight, pack size, ingredients, shelf life. Footwear — shoe size, colour, upper/sole material. Furniture — material, length, width, height, colour. Cosmetics — skin type, quantity, ingredients, usage.
- Never hardcode attributes in the products table or product form. Admin manages attributes and options without a developer.
- Complete attribute and option CRUD with dependency checks. No extra configuration fields.
- Ask before adding attribute inheritance between categories, measurement units or advanced filtering configuration.

## 15. Seller Panel — add product: basic information

- Fields: product name, subcategory, brand (if applicable), short description, detailed description (rich text editor), product type (Simple / Variable), active/inactive.
- Seller ID assigned on the backend from the signed-in seller. No seller field, no marketplace category field.
- Use the existing rich text editor if there is one; ask before installing a package.
- No slug, SEO title/description, tags or other unnecessary fields.

## 16. Seller Panel — dynamic product specifications

- On choosing a subcategory: load its attributes with the right input type and options, apply required/optional validation, save the values, reload them when editing.
- Validate on the backend against the chosen subcategory. Changing the subcategory must not keep invalid attribute values.
- Never show unrelated specifications.
- Ask whether sellers may add their own custom specification name/value pairs.

## 17. Product types

- Simple and Variable. No variation fields on simple products.
- No conflicting product-level and variation-level price or stock.

## 18. Simple product pricing and inventory

- Fields: SKU, MRP, selling price, stock quantity. Decimal types for prices.
- Prices and stock cannot be negative; selling price cannot exceed MRP.
- Discount % calculated from MRP and selling price, not stored.
- Confirm the SKU uniqueness policy first (preferred: unique within each seller's products and variations).

## 19. Variable products

- Use the subcategory's variation attributes (e.g. clothing: size + colour; phones: RAM + storage + colour; grocery: pack size; footwear: size + colour).
- Sellers pick options and create only the combinations they sell — never force every combination.
- Each variation: attribute combination, SKU, MRP, selling price, stock, optional image (direct upload).
- Add, edit and remove individual variations; prevent duplicate combinations; validate values; per-variation price and stock.
- Price and stock live at variation level only; total stock and displayed price range are calculated from variations.
- Keep descriptive specifications clearly separate from purchasable variations.

## 20. Product images

- Main image: single upload, preview, replace, shown when editing. Path stored on the product record.
- Additional images: multiple upload, previews, individual remove and replace, add more when editing. Simple `product_images` table.
- Variation image: optional single upload per variation, preview, replace, remove. Path stored on the variation record.
- Laravel Storage. No media library or generic media table. No captions, titles, overlays or extra image fields; ask before any text on images.

## 21. Product form layout

Sections in this order: 1. Basic information, 2. Subcategory specifications, 3. Product type, 4. Pricing and inventory, 5. Variations (variable products only), 6. Images, 7. Status. No unrelated fields; user-friendly and responsive; reuse the existing Seller Panel design — no full redesign.

## 22. Seller Panel — product management

- Product list, add, view details, edit, delete, activate/deactivate, search, subcategory filter, status filter, stock filter, pagination. Sellers see and manage only their own products.
- Editing updates the same record, loads all specifications, variations and images, keeps unchanged values, never duplicates the product.
- Deleting: check cart and order dependencies, keep historical order information, remove obsolete data and files safely, never delete what existing orders need. If permanent deletion is unsafe, explain and propose an alternative first.

## 23. Admin Panel — seller product monitoring

- View all sellers' products and details; search; filter by seller, marketplace category, subcategory and status; view prices, stock and variations.
- No admin product creation or editing unless explicitly requested.
- Ask whether admin approval, rejection or suspension is required. Do not add an approval workflow automatically.

## 24. Customer website and mobile app — product details

- Show: name, brand, marketplace category, subcategory, main and additional images, MRP, selling price, calculated discount, short and detailed description, specifications, available variations, stock availability, public store information.
- On choosing a variation: show its price, MRP, discount, image (if any) and stock; prevent choosing unavailable combinations.
- Never expose private seller data or internal fields. Reuse existing customer APIs and frontend.

## 25. Cart and order integration

- Simple products reference the product; variable products reference product + variation.
- Validate current price and available stock on the backend; prevent buying more than stock; safe (atomic) stock updates against overselling.
- Keep historical order prices and chosen variation details; later product edits must not change past orders.
- No cart/checkout/order redesign without approval; inspect and propose only necessary changes.

## 26. Seller authorization and security

- Sellers access, edit and delete only their own products, images and variations, and choose only subcategories of their registered category.
- Sellers cannot change admin-controlled master data.
- Validate ownership and every submitted relationship ID on the backend; never rely on hidden fields or frontend restrictions; block direct URL and API access; use existing Laravel authorization and middleware.

## 27. Optional product fields — discuss first

Do not implement without discussion: GST rate, HSN code, tax calculations, weight and weight unit, package dimensions, shipping charges, min/max order quantity, low-stock alert, warranty, return eligibility and period, expiry and manufacturing dates, product commission overrides, product approval workflow, video, tags, badges, featured status, SEO fields, scheduling, digital products, shared product catalogue.
For each, confirm whether it is managed globally, seller-, category-, subcategory- or product-wise. If one is legally required for a category, explain and ask first.

## 28. Database structure for products

- Inspect existing tables before proposing new ones. Conceptual pieces: sellers, marketplace categories, subcategories, brands (if applicable), subcategory attribute definitions, attribute options, products, product images, product attribute values, product variations, variation attribute values.
- These are concepts, not tables to create from scratch: reuse existing tables and relationships.
- No per-category product tables, no generic media table, no automatic slugs, no duplicate columns or relationships.
- Propose the simplest structure that supports the approved features, filtering, inventory and data integrity.

## 29. Mandatory initial project audit (before any implementation of 13–28)

Audit, without modifying any file or table: admin panel; seller panel; seller registration; marketplace category assignment; category/subcategory management; banners; homepage content; any media library; product management; product attributes and variations; product image uploading; database tables and columns; cart and order dependencies; customer APIs and product details; unnecessary fields, tables, packages and relationships; duplicate or obsolete implementations; security and ownership validation issues.

## 30. Mandatory implementation proposal

After the audit, provide: proposed tables and columns with data types; tables/columns to keep; tables/columns to remove; admin panel, seller panel, banner and homepage changes; product form fields; dynamic attribute management; variation management; image uploading; customer product details changes; cart and order changes; files to create, modify and delete; dependencies and risks; questions needing confirmation. Explain every additional field or table. **Wait for approval before database, architectural or destructive changes.**

## 31. Development execution (after approval)

- Implement real changes in the project files, module by module — not sample code.
- Modify existing implementations; remove approved obsolete code completely; no alternative implementations; no unapproved features.
- Run non-destructive verification: affected routes, controllers, models, views, APIs and relationships; add/edit/view/delete; single and multiple image uploads; dynamic attributes; variations; seller ownership; customer product details; cart and order compatibility.
- Ask for explicit confirmation before destructive database operations.

## 32. Completion report (after each module)

Completed functionality; files created, modified and deleted; database changes; removed fields and functionality; tests performed and results; pending issues; limitations or decisions needing approval. Never claim completion without verification.

**Final instruction:** develop only what is required and approved. No unnecessary features, fields, tables, relationships, packages or complex architecture. Explain and get approval before adding anything extra. Next step for rules 13–32: **audit and proposal only, no file changes until approved.**

## Points 33–57 — stores, business types, dynamic forms, pricing (added 12-12-2026)

These extend points 1–32; earlier rules still apply unless overridden here. **Where earlier rules restrict a seller to one marketplace category, the multiple-store / multiple-category architecture below takes priority — after the migration plan is confirmed.** Extend existing modules; never duplicate them.

## 33. Multiple marketplace categories per vendor

- One seller account and login can run businesses in several marketplace categories (e.g. mobile shop, restaurant, repair centre, clothing, grocery, salon).
- Categories and subcategories stay admin-controlled; vendors never create them.
- Vendors choose applicable categories at registration or when creating a business.
- Ask before adding a category approval or category-change request workflow.

## 34. Multiple stores under one seller account

- Several independent stores under one seller account. Each store: name, address, applicable marketplace categories, contact details, timings (where applicable), active/inactive.
- Reuse existing business information; don't duplicate seller account data. No separate seller accounts or auth per store.
- Each store can have one or more permitted categories. Products, food items, services, orders and bookings belong to the correct store.
- Ask before adding store fields, documents, licences, verification or approval requirements.

## 35. Business types

- Initially three: **Product**, **Food**, **Service**. Admin sets the business type of each marketplace category (examples: Electronics → Product, Restaurant → Food, Salon → Service; never hardcoded).
- Behaviour comes from the configured business type, never from category names.
- A store may have several business types through its categories (e.g. a mobile shop that also repairs phones).
- No per-category tables or apps. Ask before adding business types.

## 36. Seller Panel — store selection

- One Seller Panel. Store switcher only when the seller has more than one store; a single store is selected automatically.
- Menus follow the selected store's business types — Product: dashboard, products, inventory, product orders, reports. Food: dashboard, food menu, food orders, food availability, reports. Service: dashboard, services, bookings, service availability, reports. Combined when a store has several types; nothing unrelated.
- Reuse the existing layout, navigation, auth and components. Validate store ownership and permitted business types on the backend for every request.

## 37. Product-based businesses

- Product management from points 1–32 continues, extended with store ownership and multiple categories.
- Seller and selected authorised store are set on the backend; no seller dropdown.
- Store with one category: inherited automatically. Several: grouped subcategory selection (or a category selection only when needed). Only permitted categories/subcategories shown.
- Marketplace category derived from the subcategory; not duplicated on the product.

## 38. Food-based businesses

- Restaurants, cafes, hotels etc., reusing the product architecture where practical; not a separate platform.
- Food item: name, subcategory, description, original price (optional), selling price, main image (single upload), additional images (multiple upload), food classification where applicable (veg / non-veg / egg), preparation time where applicable, portion variations where applicable (small/medium/large/half/full — configurable, not hardcoded), available/unavailable.
- Variable food items: price at variation level.
- Never force SKU, brand, MRP, fixed stock, warranty or physical product specifications. Availability works without stock quantity; quantity-based inventory only after confirmation.
- Discuss before building: add-ons, extra toppings, ingredient inventory, takeaway, dine-in, table booking, restaurant-specific delivery.

## 39. Service-based businesses

- Separate service module inside the existing Seller Panel (no separate app or auth).
- Service: name, subcategory, short description (where required), detailed description, main image, additional images, pricing type, original price (where applicable), selling or starting price (where applicable), estimated duration (where applicable), location type, dynamic service attributes, active/inactive. Direct file uploads.
- No SKU, stock, MRP, product brand (unless applicable), shipping dimensions or inventory. Availability does not depend on stock.
- Ask before adding service packages, subscriptions, employee assignment, service materials or advanced service inventory.

## 40. Service pricing types

- **Fixed price** (original + selling price), **Starting from** (minimum price; customer told the final price before confirming a chargeable service), **Request quotation** (no price fields; show Request Quote, never an artificial price).
- Discuss before adding hourly, inspection-charge, recurring or subscription pricing.

## 41. Service location types

- At seller's shop (uses the store address, never re-entered), at customer's location (address collected at booking), both (customer chooses), online (no address).
- Show only relevant location fields. Discuss coverage areas, distance-based charges, location tracking and geographic restrictions first.

## 42. Service booking workflow

- Simple request → seller confirmation: customer picks service, sees details and price, picks location, gives preferred date/time (where applicable) and notes, submits; seller accepts, rejects or proposes another time, confirms final price where needed; customer confirms revised price/time where needed; seller performs and marks completed.
- Quotation services: seller sends a quote; customer must accept before proceeding.
- A requested appointment is not confirmed until the seller confirms. Prevent conflicting confirmed appointments under the approved availability rules. Booking history for both sides.
- Not in the product cart; separate workflow reusing customer accounts, payments and shared components.
- Not automatic: advanced calendars, automatic slot generation, staff scheduling, recurring bookings. Fixed time slots discussed separately.

## 43. Separate operational workflows

- Shared design and components; separate operational logic.
- Suggested statuses — products: pending, confirmed, packed, shipped, delivered, cancelled. Food: pending, accepted, preparing, ready, out for delivery, delivered, cancelled. Services: requested, accepted, scheduled, in progress, completed, rejected, cancelled.
- Inspect and reuse existing statuses; no duplicate status systems. No shipping statuses for services, no appointment statuses for products, no preparation statuses for unrelated items. Valid transitions and backend authorization.
- Ask before finalising cancellation, refund, payment timing, delivery assignment and settlement rules. Discuss mixing products and food in one cart and how multi-store orders are processed.

## 44. Database architecture

- Inspect before creating tables. Conceptual: sellers, stores, store↔category (many-to-many), categories, subcategories, products, product images, product variations, attribute tables, services, service images, service attribute values (where required), service bookings — reuse existing tables wherever possible.
- Product architecture shared by physical products and food items; separate services table where necessary (different booking and pricing).
- No per-category product tables, no universal table with hundreds of nullable columns, no duplicated common attributes, no unnecessary slugs, UUIDs, metadata or generic media tables. Simplest structure for any food-specific storage.
- Preserve existing seller, product and order data when migrating from the single-category design; explain how existing sellers and products map to stores. Approval before any schema change.

## 45. Overall architecture

One Admin Panel, one Seller Panel, one customer website, one customer app (if applicable), one seller auth; multiple stores per seller; multiple categories per store; admin-managed categories and subcategories; product, food and service management; common customer design. No separate sites, apps or seller panels per business type. Reuse common functionality; keep business-specific logic separate only where necessary.

## 46. Dynamic field management (mandatory)

- Three levels: **1. business type** (product / food / service → its core fields), **2. subcategory** (its configured attributes only), **3. conditional fields** driven by chosen options (simple vs variable product; fixed / starting / quotation service pricing; customer-location vs shop-location; food-specific fields only where applicable).
- Never show disabled, empty or unrelated fields; never force irrelevant information.

## 47. Dynamic forms per subcategory

- Reusable forms showing only applicable fields, e.g. mobile phone (name, brand, description, type, pricing, stock, RAM, storage, processor, battery, screen, colour, images), clothing (size, colour, fabric, fit…), grocery (net weight, pack size, ingredients, shelf life…), restaurant food item, mobile repair service (pricing type, duration, location type, supported brands if configured…), salon service. Examples only.
- No hardcoded per-subcategory forms; fields load from the approved attribute configuration.

## 48. Field visibility

- **Common:** name, description, subcategory, main image, additional images, original price / selling price (where applicable), active/inactive.
- **Physical product only:** brand, SKU, stock, product type, specifications, variations, statutory MRP where required.
- **Food only:** classification, preparation time, portion variations, availability, food attributes.
- **Service only:** pricing type, duration, location type, service attributes, booking availability.
- Never add all fields to every form, never require irrelevant ones, never show the same information twice; a non-applicable field appears neither on the seller form nor on the customer page.

## 49. Admin — dynamic attribute configuration

- Recommended: admin configures standard attributes per subcategory (confirm before finalising if not yet approved — see #21). Name, input type (text, number, textarea, dropdown, multiple selection, yes/no), options, required/optional, used for variations.
- Examples: phones (RAM, storage…), clothing (size, colour, fabric), food (cuisine, classification, portion size), mobile repair (supported brands, repair type), salon. Never hardcoded in the schema; admin adds attributes without a developer.
- No generic form builder. Core business fields (pricing, inventory, booking, images) stay in their modules; no attribute duplicating a core field.

## 50. Conditional validation and storage

- **Frontend:** show only applicable fields; load them after subcategory choice and per configuration; clear obsolete unsaved values when the choice changes.
- **Backend:** validate store, ownership, permitted categories and subcategory; take the business type from trusted DB configuration; validate only applicable fields; reject unrelated or unauthorised fields; validate attribute values and options; prevent hidden-field manipulation.
- **Database:** store only relevant data; never save irrelevant submitted fields; no duplicates; proper relationships for attributes; keep historical order and booking data.
- **Editing:** load existing relevant values; show only applicable fields; keep valid data; handle obsolete attribute values safely on subcategory change; never auto-delete historical or required data; never silently turn a product into a service or vice versa — ask before any business-type conversion.
- Hiding fields with CSS/JS alone is not enough.

## 51. Laravel implementation approach

- Existing Blade layouts/components, reusable form sections, existing frontend JS, Form Request validation, Eloquent relationships, existing auth/authorization, Laravel Storage, dynamic attribute loading, DB transactions where needed.
- Three reusable form structures: **product**, **food item**, **service**, sharing sections (basic info, description, images, pricing, dynamic attributes, status).
- No per-category forms, no per-subcategory controllers, no generic form-building framework, no new packages without approval. New categories/subcategories configurable without schema changes.

## 52. Common customer-facing design (mandatory)

Same design for products, food and services across website and app: header, footer, navigation, search, category navigation, listing cards, detail layout, gallery, typography, colours, buttons, spacing, responsive behaviour. No separate themes, sites or apps; only content, fields, actions and workflows change.

## 53. Common listing card

- One reusable card: main image, name, category/subcategory (where required), original price struck through, selling price, discount %, availability, relevant action.
- Actions — product / food: Add to Cart + View Details. Fixed or starting-price service: Book Now + View Details. Quotation service: Request Quote + View Details.
- Never all buttons at once; no Add to Cart for services (unless a service purchase flow is approved); no Book Now for products. Same visual structure for every type.

## 54. Common detail page

- One layout with sections shown as applicable — product: gallery, name, original/selling price, discount, description, specifications, variations, stock, quantity, Add to Cart. Food: gallery, name, prices, discount, description, classification, preparation time, portions, availability, quantity, Add to Cart. Service: gallery, name, original price (where applicable), selling or starting price, discount (where applicable), description, attributes, duration, location options, Book Now / Request Quote.
- No empty or irrelevant sections; no stock for services; no duration for products; no preparation time for unrelated listings.
- Search and category pages use the same listing components; reuse existing APIs, returning only relevant data.

## 55. Common pricing structure

- Two common price fields where applicable: **original price** (genuine regular/reference price) and **selling price** (actual current price); common names `original_price` / `selling_price` where appropriate.
- Inspect existing price columns first; reuse them; no duplicate price columns.
- Where statutory MRP applies, keep the legally required MRP; never treat statutory MRP and an ordinary reference price as interchangeable.
- Variable products and food: both prices at variation level. Fixed-price services: both. Starting-price services: the starting price. Quotation services: no price required. Original price optional unless legally/business required.

## 56. Common pricing display

- One reusable price component everywhere (homepage, category pages, search, all listing cards, detail pages, app screens): original price struck through, selling price prominent, discount % when applicable. E.g. ₹20,000 → ₹15,000 (25% OFF); "From ₹500"; "Request Quote".
- Selecting a variation updates original price, selling price and discount for that variation; never mix prices from different variations into a misleading discount.

## 57. Mandatory pricing and discount rules

- Original price optional where legally permitted; selling price required for fixed-price listings; starting price required for starting-price services; quotation services need no price.
- No negative prices; selling price ≤ original price when original is given; appropriate decimal types.
- Discount % = ((original − selling) / original) × 100, calculated, never stored, no discount column; consistent rounding everywhere.
- No discount when none exists, when original is zero/missing, or when original = selling (then show selling price only). Original > selling → original struck through, selling prominent. Never artificial or misleading original prices.
- Variable products/food: discount from that variation's prices. Starting-price services clearly marked as starting price. Quotation services show Request Quote, never zero.
- Validate all prices on the backend; never trust customer-submitted prices. Historical orders and bookings keep their actual transaction prices; later price changes never alter them.
- No coupons, promotions, flash sales, dynamic pricing or advanced discounts without approval.

### Before implementing 33–57 provide

Existing implementation audit; architectural changes; database changes; fields/tables to keep and to remove; store↔category structure; product, food and service form structure; dynamic field approach; service booking workflow; common frontend components; common pricing implementation; existing data migration plan; files to create/modify/delete; dependencies and risks; pending business decisions. **Wait for approval before database, architectural or destructive changes**, then implement module by module with a completion report of real verification results.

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

#### Products (rules 13–32) — to be confirmed during the audit and proposal

| # | Item | Status | Decision |
|---|------|--------|----------|
| 21 | Admin-defined standard attributes per subcategory (rule 14) | Recommended approach; needs confirmation | — |
| 22 | Attribute inheritance, measurement units, advanced filtering (rule 14) | Not to be added unless asked | — |
| 23 | Seller custom specification name/value pairs (rule 16) | Ask | — |
| 24 | SKU uniqueness policy (rule 18) | Preferred: unique within each seller's products and variations | — |
| 25 | Admin product approval / rejection / suspension (rules 8, 23) | Ask; no workflow added automatically. Overlaps #9 | — |
| 26 | Optional product fields list (rule 27), and at which level each is managed | Discuss each | — |
| 27 | Product deletion when carts or orders reference it (rule 22) | Explain dependency and propose an alternative if hard delete is unsafe | — |
| 28 | Rich text editor for the detailed description (rule 15) | Use the existing one if present; ask before any new package | — |

#### Stores, business types and pricing (points 33–57) — to be confirmed during the audit and proposal

| # | Item | Status | Decision |
|---|------|--------|----------|
| 29 | **Conflict with implemented decisions #13 and #17** (one category per seller, admin-only change) | Points 33–34 take priority: multiple stores per seller, several categories per store. Needs a migration plan for `sellers.category_id` and existing items → stores before any change | — |
| 30 | Category approval / category-change request workflow (33) | Ask | — |
| 31 | Extra store fields, documents, licences, verification or approval (34) | Ask | — |
| 32 | Mapping the existing Product / Services / Both super-categories to the new Product / Food / Service business types set per category (35) | Propose during audit | — |
| 33 | Food: add-ons, toppings, ingredient inventory, takeaway, dine-in, table booking, restaurant delivery; quantity-based food stock (38) | Discuss | — |
| 34 | Services: packages, subscriptions, staff assignment, materials, advanced inventory (39) — the project already has service packages | Discuss | — |
| 35 | Hourly, inspection-charge, recurring or subscription service pricing (40) | Discuss | — |
| 36 | Service coverage areas, distance charges, location tracking, geographic limits (41) | Discuss | — |
| 37 | Fixed time-slot booking (42) — the project already has slots/weekly hours | Discuss | — |
| 38 | Cancellation, refund, payment timing, delivery assignment, settlement rules; products + food in one cart; multi-store orders (43) | Ask | — |
| 39 | Business-type conversion of existing listings (50) | Ask | — |
| 40 | Price storage: rules 18/55/57 say decimal types and `original_price`/`selling_price`; the project stores integer paise (`price_paise` etc.). Reuse vs rename vs convert | Propose during audit | — |
| 41 | Statutory MRP vs original price (55) | Confirm which categories need statutory MRP | — |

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
