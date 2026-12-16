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

## Additional Laravel Multivendor Marketplace Requirements — Points 33 to 57

These requirements extend the previously discussed points 1 to 32.

All previous development rules remain applicable unless explicitly overridden by the following requirements.

Where previous requirements restrict a seller to a single marketplace category, the new multiple-store and multiple-category architecture takes priority.

Do not create duplicate implementations of previously developed modules. Modify and extend the existing implementation.

### 33. Multiple Marketplace Categories per Vendor

A vendor must be able to operate businesses under multiple marketplace categories.

For example, a single vendor may operate:

- Mobile shop.
- Restaurant.
- Mobile repairing centre.
- Clothing shop.
- Grocery shop.
- Salon.

The vendor must be able to manage these businesses through a single seller account and login.

Do not restrict a vendor to a single marketplace category.

Marketplace categories and subcategories must remain controlled by the Admin Panel.

Vendors must not create their own marketplace categories or subcategories.

Allow vendors to select applicable marketplace categories during registration or business creation.

Ask me3 before implementing a separate category approval or category change request workflow.

### 34. Multiple Stores Under a Single Seller Account

Support multiple independent stores or businesses under one seller account.

Each store may have:

- Business/store name.
- Business address.
- Applicable marketplace categories.
- Business contact information.
- Business timings, where applicable.
- Active/inactive status.

Reuse existing business information wherever possible.

Do not duplicate seller account information unnecessarily.

For example:

Seller Account: ABC Enterprises

Store 1: ABC Mobile Shop

- Marketplace category: Electronics.
- Products: Mobile phones and accessories.

Store 2: ABC Restaurant

- Marketplace category: Food and Restaurant.
- Food items: Pizza, sandwiches and beverages.

Store 3: ABC Repairing Centre

- Marketplace category: Repair Services.
- Services: Mobile repairing and battery replacement.

Each store can have one or more permitted marketplace categories.

Products, food items, services, orders and bookings must be associated with the correct store.

Do not create separate seller accounts for every store.

Do not create separate authentication systems.

Ask me before adding additional store fields, documents, licences, verification or approval requirements.

### 35. Marketplace Business Types

Initially support three business types:

1. Product-based business.
2. Food-based business.
3. Service-based business.

Admin must configure the applicable business type for each marketplace category.

Examples:

- Electronics: Product.
- Clothing: Product.
- Grocery: Product.
- Furniture: Product.
- Restaurant: Food.
- Cafe: Food.
- Salon: Service.
- Mobile repairing: Service.
- AC repairing: Service.
- Plumbing: Service.
- Home cleaning: Service.

These are examples only. Do not hardcode marketplace category names or IDs into the application.

Determine business functionality from the configured business type, not from category names.

A store may support more than one business type through its assigned marketplace categories.

For example, a mobile shop may sell mobile phones and also provide mobile repairing services.

Do not create separate database tables or separate applications for every marketplace category.

Ask me before introducing additional business types.

### 36. Seller Panel — Store and Business Selection

Maintain a single Seller Panel.

When a seller has multiple stores, provide a store selection or store switching option.

If the seller has only one store, automatically select that store.

Do not display unnecessary store selection controls.

Display relevant modules according to the selected store's assigned business types.

For product-based businesses:

- Dashboard.
- Products.
- Inventory.
- Product orders.
- Relevant reports.

For food-based businesses:

- Dashboard.
- Food menu.
- Food orders.
- Food availability.
- Relevant reports.

For service-based businesses:

- Dashboard.
- Services.
- Service bookings.
- Service availability.
- Relevant reports.

If a store supports multiple business types, display the applicable modules together.

Do not display unrelated menus or modules.

Reuse the existing Seller Panel layout, navigation, authentication and components.

Validate store ownership and permitted business types on the backend for every request.

Do not rely only on frontend menu visibility.

### 37. Product-Based Business Management

Continue using the product management requirements defined in points 1 to 32.

Physical product management must support:

- Common product information.
- Admin-managed marketplace subcategories.
- Dynamic product specifications.
- Simple and variable products.
- Pricing.
- Stock management.
- Direct image uploading.
- Product orders.
- Cart and checkout integration.

Extend the existing product architecture to support store ownership and multiple marketplace categories.

Automatically assign the authenticated seller and selected authorized store on the backend.

Do not display a seller selection dropdown.

If the selected store has only one applicable marketplace category, automatically inherit it.

If the store has multiple applicable categories, provide either a grouped subcategory selection or a category selection only when necessary.

Display only permitted categories and subcategories.

Derive the marketplace category from the selected subcategory wherever possible.

Do not unnecessarily duplicate marketplace category information in the product record.

### 38. Restaurant and Food-Based Business Management

Support restaurant, cafe, hotel and other food-based businesses.

Reuse the existing product architecture wherever practical.

Do not create an entirely separate e-commerce platform for restaurants.

Food item creation should support:

- Food item name.
- Applicable subcategory.
- Description.
- Original price, optional.
- Selling price.
- Main image using direct single-file uploading.
- Additional images using direct multiple-file uploading.
- Food classification, where applicable.
- Preparation time, where applicable.
- Portion variations, where applicable.
- Available/unavailable status.

Food classification may include:

- Vegetarian.
- Non-vegetarian.
- Egg.

Display food classification only where applicable.

Food portion variations may include:

- Small.
- Medium.
- Large.
- Half.
- Full.

These are examples only.

Allow relevant variation options to be configured instead of hardcoding them.

For variable food items, manage prices at variation level.

Do not force restaurant sellers to enter:

- SKU.
- Brand.
- MRP.
- Fixed stock quantity.
- Product warranty.
- Unrelated physical product specifications.

Support food availability without requiring stock quantity.

If a food business requires quantity-based inventory, provide it only after confirmation.

Discuss food add-ons, extra toppings, ingredient inventory, takeaway, dine-in, table booking and restaurant-specific delivery requirements before implementation.

Do not automatically create these additional modules.

### 39. Service-Based Business Management

Support businesses that provide services instead of selling physical products.

Examples:

- Mobile repairing.
- Computer repairing.
- Salon services.
- AC repairing.
- Electrical services.
- Plumbing.
- Home cleaning.
- Car servicing.
- Online consultation.

These are examples only.

Maintain a separate service management module within the existing Seller Panel.

Do not create a separate seller application or authentication system.

Service creation should support:

- Service name.
- Applicable subcategory.
- Short description, where required.
- Detailed service description.
- Main service image.
- Additional service images.
- Pricing type.
- Original price, where applicable.
- Selling price or starting price, where applicable.
- Estimated service duration, where applicable.
- Service location type.
- Dynamic service-specific attributes.
- Active/inactive status.

Use direct file uploading for all service images.

Do not display physical product fields such as:

- SKU.
- Stock quantity.
- MRP.
- Product brand, unless specifically applicable.
- Product shipping dimensions.
- Product inventory.

Service availability must not depend on physical product stock.

Ask me before implementing service packages, subscriptions, employee assignment, service materials or advanced service inventory.

### 40. Service Pricing Types

Initially support three service pricing types:

1. Fixed price.
2. Starting from price.
3. Request quotation.

Fixed Price

The seller defines the actual service price.

Example:

Haircut:

- Original price: ₹300.
- Selling price: ₹200.

Starting From Price

The seller defines the minimum starting price.

Example:

Mobile repairing:

- Starting from ₹500.

The final price may depend on the customer's actual service requirements.

The customer must be informed of the final price before confirming the chargeable service.

Request Quotation

Use this pricing type when the final service price cannot be determined in advance.

Example:

- Home renovation.
- Complex mobile repairing.
- Custom software support.

Do not require original price or selling price for quotation-based services.

Display a Request Quote button instead of an artificial price.

Do not automatically implement hourly pricing, inspection charges, recurring pricing or subscription pricing.

Discuss these requirements with me first.

### 41. Service Location Types

Support applicable service location types:

- At seller's shop.
- At customer's location.
- Both seller's shop and customer's location.
- Online service.

Examples:

Mobile repairing:

- At seller's shop.

AC repairing:

- At customer's location.

Computer repairing:

- Both locations.

Software consultation:

- Online.

Display only relevant location-related fields.

For services at the seller's shop, use the existing store address.

Do not ask the seller to enter the same address repeatedly.

For services at the customer's location, collect the customer's service address during booking.

If the service is available at both locations, allow the customer to select the preferred location.

For online services, do not require a physical service address.

Discuss service coverage areas, distance-based charges, location tracking and geographical restrictions before implementation.

### 42. Service Booking Management

Initially use a simple booking request workflow with seller confirmation.

Customer booking process:

1. Customer selects a service.
2. Customer views the service details and pricing.
3. Customer selects the applicable service location.
4. Customer provides preferred date and time, where applicable.
5. Customer enters service requirements or notes.
6. Customer submits the booking request.
7. Seller reviews the request.
8. Seller accepts, rejects or proposes an alternative appointment.
9. Seller confirms the final price where required.
10. Customer confirms revised pricing or appointment details where necessary.
11. Seller performs the service.
12. Seller marks the service as completed.

For quotation-based services, allow the seller to provide a quotation and require customer acceptance before proceeding.

Do not treat a requested appointment as a confirmed appointment until the seller confirms it.

Prevent conflicting confirmed appointments according to the approved availability rules.

Provide the necessary booking history for customers and sellers.

Do not force service bookings into the existing physical product cart.

Keep the service booking workflow separate while reusing common customer accounts, payment functionality and other existing components where appropriate.

Do not automatically implement advanced appointment calendars, automatic slot generation, employee scheduling or recurring bookings.

Discuss fixed time-slot booking separately if required.

### 43. Separate Operational Workflows

Products, food items and services have different operational requirements.

Maintain common frontend design and reusable components, but separate their operational logic.

Physical Product Order Workflow

Suggested statuses:

- Pending.
- Confirmed.
- Packed.
- Shipped.
- Delivered.
- Cancelled.

Food Order Workflow

Suggested statuses:

- Pending.
- Accepted.
- Preparing.
- Ready.
- Out for delivery.
- Delivered.
- Cancelled.

Service Booking Workflow

Suggested statuses:

- Requested.
- Accepted.
- Scheduled.
- In progress.
- Completed.
- Rejected.
- Cancelled.

These are proposed workflows.

Inspect existing order statuses and reuse them wherever appropriate.

Do not create duplicate order status systems unnecessarily.

Do not display shipping-related statuses for services.

Do not display appointment-related statuses for ordinary physical products.

Do not display food preparation statuses for unrelated products.

Maintain valid status transitions and backend authorization.

Ask me before finalizing cancellation, refund, payment timing, delivery assignment and settlement rules.

Discuss whether physical products and food items can be combined in the same cart and how multi-store orders should be processed.

### 44. Proposed Database Architecture

Inspect the existing database before creating new tables.

The conceptual database structure may include:

- Existing sellers table.
- Stores table.
- Store category relationship table.
- Existing marketplace categories table.
- Existing marketplace subcategories table.
- Existing products table.
- Existing product images table.
- Existing product variations table.
- Existing dynamic attribute tables.
- Services table.
- Service images table.
- Service attribute values, where required.
- Service bookings table.

These are conceptual table names only.

Reuse existing tables and relationships wherever possible.

Use an appropriate many-to-many relationship between stores and marketplace categories.

Reuse the core product architecture for physical products and food items.

Use a separate services table where necessary because services have different booking and pricing requirements.

Do not create a separate product table for each marketplace category.

Do not create a universal table containing hundreds of unnecessary nullable fields.

Do not duplicate common product and service attributes unnecessarily.

If food-specific information requires additional storage, propose the simplest appropriate structure.

Do not create unnecessary slug columns, UUIDs, metadata or generic media tables.

Preserve existing seller, product and order data while migrating from the earlier single-category architecture.

Explain how existing sellers and products will be associated with stores.

Obtain approval before modifying the database structure.

### 45. Overall Marketplace Architecture

Maintain:

- One Admin Panel.
- One Seller Panel.
- One customer-facing website.
- One customer mobile application, if applicable.
- One common authentication structure for sellers.
- Multiple stores under each seller account.
- Multiple marketplace categories per store.
- Admin-managed categories and subcategories.
- Product-based business management.
- Food-based business management.
- Service-based business management.
- Common customer-facing design.

Do not create separate websites, applications or seller panels for different business types.

Reuse common functionality wherever practical.

Keep business-specific functionality separate only where necessary.

### 46. Dynamic Field Management

This is a mandatory requirement.

The seller must only see fields relevant to the selected business type, subcategory and listing configuration.

Manage field visibility at three levels:

Level 1 — Business Type

Determine whether the listing is:

- Physical product.
- Food item.
- Service.

Display only the relevant core fields for that business type.

Level 2 — Subcategory

Load the relevant attributes configured for the selected subcategory.

Do not display attributes belonging to unrelated subcategories.

Level 3 — Conditional Fields

Display additional fields only when required by the selected options.

Examples:

- Simple product: Display product-level SKU, price and stock.
- Variable product: Display variation-level SKU, price and stock.
- Fixed-price service: Display service pricing fields.
- Starting-price service: Display starting price.
- Quotation-based service: Do not display mandatory pricing fields.
- Customer-location service: Display relevant service coverage information only if required.
- Shop-location service: Use the existing store address.
- Food item: Display food-specific information only where applicable.

Do not display disabled or empty unrelated fields.

Do not force sellers to complete irrelevant information.

### 47. Dynamic Forms According to Subcategory

Create reusable form structures that dynamically display the applicable fields.

Example: Mobile Phone

Display:

- Product name.
- Brand.
- Description.
- Product type.
- Applicable pricing.
- Applicable stock.
- RAM.
- Internal storage.
- Processor.
- Battery capacity.
- Screen size.
- Colour.
- Images.

Do not display food or service fields.

Example: Clothing

Display:

- Product name.
- Brand, where applicable.
- Description.
- Product type.
- Applicable pricing.
- Applicable stock.
- Size.
- Colour.
- Fabric.
- Fit.
- Images.

Do not display mobile phone specifications.

Example: Grocery

Display:

- Product name.
- Description.
- Applicable pricing.
- Applicable stock.
- Net weight.
- Pack size.
- Ingredients, where applicable.
- Shelf life, where applicable.
- Images.

Do not display unrelated electronic specifications.

Example: Restaurant Food Item

Display:

- Food item name.
- Description.
- Original price, optional.
- Selling price.
- Food classification, where applicable.
- Preparation time, where applicable.
- Portion variations, where applicable.
- Images.
- Availability.

Do not display unnecessary SKU, brand or physical product specifications.

Example: Mobile Repairing Service

Display:

- Service name.
- Description.
- Pricing type.
- Applicable price.
- Estimated duration, where applicable.
- Service location type.
- Supported mobile brands, if configured.
- Images.
- Service status.

Do not display physical product stock or SKU.

Example: Salon Service

Display:

- Service name.
- Description.
- Applicable pricing.
- Estimated duration.
- Service location type.
- Applicable service-specific attributes.
- Images.
- Service status.

These are examples only.

Do not hardcode these subcategory-specific fields into separate forms.

Load them dynamically from the approved attribute configuration.

### 48. Relevant Field Visibility Rules

Common Fields

The following fields may be shared across products, food items and services:

- Name.
- Description.
- Subcategory.
- Main image.
- Additional images.
- Original price, where applicable.
- Selling price, where applicable.
- Active/inactive status.

Physical Product Fields

Display only where applicable:

- Brand.
- SKU.
- Stock quantity.
- Product type.
- Product specifications.
- Product variations.
- Statutory MRP, where required.

Food-Specific Fields

Display only where applicable:

- Food classification.
- Preparation time.
- Portion variations.
- Food availability.
- Food-specific attributes.

Service-Specific Fields

Display only where applicable:

- Pricing type.
- Estimated service duration.
- Service location type.
- Service-specific attributes.
- Booking-related availability.

Do not automatically add all these fields to every form.

Do not require irrelevant fields.

Do not display the same information twice.

When a field is not applicable, it must not appear on the seller form or customer-facing page.

### 49. Admin Panel — Dynamic Attribute Configuration

The recommended approach is to allow the admin to configure standard attributes for each marketplace subcategory.

Obtain confirmation before finalizing this module if it has not already been approved.

Admin should be able to define:

- Attribute name.
- Input type.
- Available options, where applicable.
- Required or optional.
- Used for variations, where applicable.

Supported input types:

- Text.
- Number.
- Textarea.
- Dropdown.
- Multiple selection.
- Yes/No.

For example:

Mobile Phones:

- RAM.
- Storage.
- Processor.
- Battery capacity.

Clothing:

- Size.
- Colour.
- Fabric.

Food:

- Cuisine.
- Food classification.
- Portion size.

Mobile Repairing:

- Supported mobile brands.
- Repair type.

Salon:

- Applicable service-specific attributes.

These are examples only.

Do not hardcode attributes into the database structure.

Admin should be able to add new subcategory attributes without developer involvement.

Do not create a complicated generic form builder.

Core business fields such as pricing, inventory, booking and images must remain part of their respective modules.

Do not create duplicate attribute definitions for information already handled by core fields.

### 50. Conditional Validation and Data Storage

Dynamic field management must work at frontend, backend and database levels.

Frontend

- Display only applicable fields.
- Dynamically load fields after subcategory selection.
- Dynamically display fields according to product or service configuration.
- Clear obsolete unsaved field values when the selection changes.

Backend

- Validate the selected store.
- Validate seller ownership.
- Validate permitted marketplace categories.
- Validate selected subcategory.
- Determine business type from trusted database configuration.
- Validate only applicable fields.
- Reject unrelated or unauthorized submitted fields.
- Validate dynamic attribute values and options.
- Prevent manipulation of hidden fields.

Database

- Store only relevant information.
- Do not save irrelevant submitted fields.
- Do not store unnecessary duplicate information.
- Use appropriate relationships for dynamic attributes.
- Maintain historical order and booking information.

Editing

- Load the existing relevant field values.
- Display only fields applicable to the current listing.
- Preserve valid existing information.
- Handle obsolete attribute values safely when the subcategory changes.
- Do not automatically delete historical or required information.
- Do not silently convert an existing product into a service or vice versa.

Ask me before implementing business-type conversion for existing listings.

Simply hiding fields using CSS or JavaScript is not sufficient.

### 51. Laravel Implementation Approach

Use the existing Laravel architecture.

Prefer:

- Existing Blade layouts and components, where applicable.
- Reusable form sections.
- Existing JavaScript or frontend framework.
- Laravel Form Request validation.
- Eloquent relationships.
- Existing authentication and authorization.
- Laravel Storage.
- Dynamic attribute loading.
- Database transactions where required.

Maintain three reusable business-specific form structures:

1. Product form.
2. Food item form.
3. Service form.

Reuse common sections such as:

- Basic information.
- Description.
- Image uploading.
- Applicable pricing.
- Dynamic attributes.
- Status.

Do not create separate forms for every marketplace category.

Do not create separate controllers for every subcategory.

Do not create a generic form-building framework.

Do not introduce new packages without approval.

New marketplace categories and subcategories should be configurable without requiring unnecessary database schema changes.

### 52. Common Customer-Facing Frontend Design

This is a mandatory requirement.

Maintain the same frontend design for physical products, food items and services.

Reuse the existing customer website and mobile application design.

Maintain common:

- Header.
- Footer.
- Navigation.
- Search bar.
- Category navigation.
- Listing cards.
- Detail page layout.
- Image gallery.
- Typography.
- Colours.
- Buttons.
- Spacing.
- Responsive design.

Do not create separate frontend themes for products, restaurants and services.

Do not create separate websites or mobile applications.

Only the relevant content, fields, actions and operational workflows should change dynamically.

### 53. Common Listing Card Design

Use one reusable listing card design for products, food items and services.

The common listing card should display applicable information:

- Main image.
- Listing name.
- Category or subcategory, where required.
- Original price with strikethrough, where applicable.
- Actual selling price, where applicable.
- Calculated discount percentage, where applicable.
- Relevant availability information.
- Relevant action button.

Action buttons should change according to the listing type.

Physical product:

- Add to Cart.
- View Details.

Food item:

- Add to Cart.
- View Details.

Fixed-price service:

- Book Now.
- View Details.

Starting-price service:

- Book Now.
- View Details.

Quotation-based service:

- Request Quote.
- View Details.

Do not display all action buttons together unnecessarily.

Do not display Add to Cart for services unless a specific service purchasing workflow has been approved.

Do not display Book Now for ordinary physical products.

Maintain the same visual card structure regardless of business type.

### 54. Common Detail Page and Customer Experience

Use a common detail page layout for products, food items and services.

Display relevant sections dynamically.

Physical Product

Display applicable:

- Product image gallery.
- Product name.
- Original price.
- Selling price.
- Discount percentage.
- Product description.
- Specifications.
- Variations.
- Stock availability.
- Quantity selection.
- Add to Cart button.

Food Item

Display applicable:

- Food image gallery.
- Food item name.
- Original price.
- Selling price.
- Discount percentage.
- Description.
- Food classification.
- Preparation time.
- Portion variations.
- Availability.
- Quantity selection.
- Add to Cart button.

Service

Display applicable:

- Service image gallery.
- Service name.
- Original price, where applicable.
- Selling price or starting price.
- Discount percentage, where applicable.
- Service description.
- Service-specific attributes.
- Estimated duration.
- Service location options.
- Book Now or Request Quote button.

Do not display empty sections.

Do not display irrelevant information.

Do not display stock quantity for services.

Do not display service duration for physical products.

Do not display food preparation time for unrelated listings.

Maintain the same customer-facing visual design across all listing types.

Search results and category pages should use the same reusable listing components.

Reuse existing APIs wherever possible and return only relevant listing information.

### 55. Common Pricing Structure

Maintain a uniform pricing structure across products, food items and services wherever applicable.

Use two common price fields:

- Original price.
- Selling price.

Original price represents the genuine regular or reference price.

Selling price represents the actual current selling price.

Use common database field names where appropriate:

- original_price
- selling_price

Inspect existing price columns before introducing new ones.

Do not create duplicate price columns for the same purpose.

If existing fields can be reused, reuse them.

For products where statutory MRP is applicable, preserve the legally required MRP information.

Do not incorrectly treat statutory MRP and ordinary reference prices as interchangeable.

For variable products and variable food items, manage original price and selling price at variation level.

For fixed-price services, support original price and selling price.

For starting-price services, display the actual starting price.

For quotation-based services, do not require price fields.

Original price is optional unless required by applicable business or legal requirements.

### 56. Common Frontend Pricing Display

Use the same pricing display design for products, food items and services.

Display the original price as a strikethrough.

Display the actual selling price prominently.

Display the calculated discount percentage when applicable.

Physical Product Example

Mobile Phone:

- Original price: ₹20,000.
- Selling price: ₹15,000.
- Discount: 25% OFF.

Food Item Example

Cheese Pizza:

- Original price: ₹300.
- Selling price: ₹240.
- Discount: 20% OFF.

Service Example

AC Servicing:

- Original price: ₹800.
- Selling price: ₹600.
- Discount: 25% OFF.

Starting-Price Service Example

Mobile Repairing:

- From ₹500.

Quotation-Based Service Example

Home Renovation:

- Request Quote.

Use a common reusable price display component.

Do not create separate price display designs for different business types.

Apply the same pricing presentation across:

- Homepage listings.
- Category pages.
- Search results.
- Product listing cards.
- Food listing cards.
- Service listing cards.
- Detail pages.
- Applicable customer application screens.

When a customer selects a product or food variation, update the displayed original price, selling price and discount according to the selected variation.

Do not display misleading discounts by combining prices from different variations.

### 57. Mandatory Pricing and Discount Rules

Follow these pricing rules throughout the project:

- Original price is optional where legally permitted.
- Selling price is required for fixed-price listings.
- Starting price is required for starting-price services.
- Quotation-based services must not require a selling price.
- Prices must not be negative.
- Selling price cannot exceed original price when original price is provided.
- Use appropriate decimal database types.
- Calculate discount percentage automatically.
- Do not store discount percentage unnecessarily.
- Do not create a separate discount column for calculated discounts.
- Do not display a discount when no genuine discount exists.
- Do not display artificial or misleading original prices.
- Do not display an original price when it is unavailable.
- If original price and selling price are equal, display only the selling price.
- If original pripointsce is greater than selling price, display the original price with strikethrough and the selling price prominently.
- Do not calculate a discount when the original price is zero or unavailable.
- For variable products and food items, calculate discounts from the respective variation prices.
- For starting-price services, clearly display the price as a starting price.
- For quotation-based services, display Request Quote instead of zero or an artificial price.
- Validate all prices on the backend.
- Do not trust prices submitted from the customer frontend.
- Preserve actual transaction prices in historical orders and service bookings.
- Later price changes must not modify historical transaction amounts.

Use the following discount calculation where applicable:

Discount percentage = ((Original price - Selling price) / Original price) × 100

Use consistent rounding throughout the project.

Do not automatically introduce coupon systems, promotional pricing, flash sales, dynamic pricing or advanced discount management without approval.

### Final Additional Development Instructions

The requirements from points 33 to 57 extend the previously discussed points 1 to 32.

The marketplace must now support:

- Multiple stores under one seller account.
- Multiple marketplace categories per store.
- Admin-managed marketplace categories and subcategories.
- Physical products.
- Food items.
- Service listings.
- Service booking requests.
- Dynamic subcategory-specific attributes.
- Relevant conditional form fields.
- Direct single and multiple file uploading.
- Common customer-facing frontend design.
- Common original price and selling price display.
- Separate operational workflows where necessary.

Do not repeat the implementation of modules already completed under points 1 to 32.

Inspect the existing implementation and identify only the changes necessary to support these additional requirements.

Where earlier instructions conflict with the new multiple-store, multiple-category, business-type or pricing requirements, follow the newer requirements after confirming the necessary migration plan.

Do not add unnecessary fields, tables, packages, modules or architecture.

Do not simply hide irrelevant fields while retaining unnecessary backend validation or data storage.

Do not create duplicate implementations.

Modify the actual existing project files after approval.

Before implementation, provide:

- Existing implementation audit.
- Required architectural changes.
- Required database changes.
- Existing fields and tables to retain.
- Existing fields and tables proposed for removal.
- Store and category relationship structure.
- Product, food and service form structure.
- Dynamic field management approach.
- Service booking workflow.
- Common frontend component structure.
- Common pricing implementation.
- Existing data migration plan.
- Files to create, modify or delete.
- Dependencies and potential risks.
- Pending business decisions.

Wait for my approval before implementing database, architectural or destructive changes.

After approval, implement the requirements module by module and provide a completion report with actual verification results.

## Additional Laravel Multivendor Marketplace Requirements — Points 58 to 85

These requirements extend the previously discussed points 1 to 57.

All previously approved development rules remain applicable.

Focus on the existing Admin Panel, vendor administration, marketplace configuration, subscription management, commission management, financial management and reporting.

Do not recreate existing working modules.

### 58. Admin Panel General Requirements

Maintain one centralized Admin Panel for managing the entire multivendor marketplace.

The Admin Panel must manage:

- Vendors.
- Vendor stores.
- Marketplace categories.
- Marketplace subcategories.
- Dynamic attributes.
- Physical products.
- Food items.
- Services.
- Subscriptions.
- Commissions.
- Orders.
- Service bookings.
- Customers.
- Payments.
- Vendor earnings.
- Settlements.
- Website content.
- Reports.
- System settings.

Reuse the existing Admin Panel design, authentication, sidebar, header, footer, components and layouts.

Do not introduce a new admin template without approval.

Do not create separate Admin Panels for product, food and service businesses.

Maintain a consistent design throughout all admin modules.

### 59. Admin Panel Sidebar Menu Structure

Organize the Admin Panel sidebar using the following menu groups.

Dashboard

Vendor Management

- All Vendors.
- Add Vendor.
- Pending Approvals.
- Stores.

Marketplace Management

- Marketplace Categories.
- Subcategories.
- Dynamic Attributes.
- Brands, where applicable.

Catalogue Management

- Products.
- Food Items.
- Services.

Subscription Management

- Subscription Plans.
- Vendor Subscriptions.
- Subscription Payments.
- Expired Subscriptions.

Commission Management

- Commission Settings.
- Category Commissions.
- Vendor Commission Overrides.
- Commission History.

Order Management

- Product Orders.
- Food Orders.
- Service Bookings.

Finance Management

- Transactions.
- Vendor Earnings.
- Settlements.
- Refunds.

Customer Management

- All Customers.

Website Management

- Banners.
- Homepage Content.
- Pages.
- Header and Footer.

Reviews and Support

- Reviews and Ratings.
- Customer Complaints.
- Vendor Support.

Reports

- Sales Reports.
- Vendor Reports.
- Subscription Reports.
- Commission Reports.
- Settlement Reports.

Settings

- General Settings.
- Payment Settings.
- Notification Settings.
- Tax Settings, where applicable.
- Admin Roles and Permissions.
- My Profile.

Logout

This is the proposed complete menu structure.

Inspect existing menus before making changes.

Do not create duplicate menus for existing functionality.

Do not create separate database tables or controllers merely because separate menu items exist.

For example, Pending Approvals and Expired Subscriptions may use filtered views of existing records.

Do not display non-functional menus, placeholder pages or modules that have not been approved or implemented.

Discuss additional modules before adding them.

### 60. Admin Dashboard

The Admin Dashboard should display actual marketplace statistics.

Vendor Statistics

- Total vendors.
- Active vendors.
- Pending vendor approvals.
- Suspended vendors.
- Total stores.
- Active stores.

Catalogue Statistics

- Total physical products.
- Total food items.
- Total services.
- Active listings.
- Inactive listings.

Order Statistics

- Total product orders.
- Total food orders.
- Total service bookings.
- Pending orders.
- Completed orders and bookings.
- Cancelled orders and bookings.

Subscription Statistics

- Active subscriptions.
- Expired subscriptions.
- Upcoming subscription expirations.
- Subscription revenue.

Financial Statistics

- Gross marketplace sales.
- Total commission earned.
- Total subscription revenue.
- Total platform revenue.
- Pending vendor settlements.
- Completed vendor settlements.
- Refund amounts.

Clearly distinguish gross marketplace sales from actual platform revenue.

Do not count the entire customer order amount as platform revenue.

Provide date filters such as:

- Today.
- This week.
- This month.
- Custom date range.

Use real database information.

Do not display hardcoded dashboard values.

Avoid unnecessary charts and duplicate statistics.

### 61. Vendor Management — All Vendors

Admin must be able to view and manage all registered vendors.

The vendor listing should display:

- Vendor ID.
- Vendor or business owner name.
- Mobile number.
- Email address.
- Number of stores.
- Applicable marketplace categories.
- Revenue model.
- Subscription status, where applicable.
- Account status.
- Registration date.
- Actions.

Provide applicable actions:

- View.
- Edit.
- Approve.
- Reject.
- Activate.
- Suspend.
- Reactivate.

Display actions according to the current vendor status.

Do not display all actions unnecessarily.

Provide search and filters for:

- Vendor name.
- Mobile number.
- Email address.
- Marketplace category.
- Business type.
- Revenue model.
- Subscription status.
- Account status.
- Registration date.

Use server-side pagination.

Do not load all vendor records at once.

Do not expose passwords, payment credentials or unnecessary private information.

### 62. Vendor Registration and Admin Vendor Creation

Support both:

1. Vendor self-registration.
2. Vendor creation by Admin.

Reuse the existing vendor registration process.

The basic vendor information should include:

- Vendor or business owner name.
- Mobile number.
- Email address.
- Authentication information.
- Account status.

Store-specific information should be maintained under the respective store.

Allow the vendor to operate multiple stores and marketplace categories.

Do not duplicate store information in the vendor account.

Do not force the vendor to enter the same information repeatedly.

When Admin creates a vendor, allow assignment of the applicable revenue model and subscription plan, where required.

Do not display subscription plan fields for commission-only vendors.

Do not display commission fields for subscription-only vendors.

Passwords must be securely hashed.

Do not store plain-text passwords.

Discuss the account invitation, password setup and OTP verification process before implementing new authentication functionality.

Do not automatically add Aadhaar, PAN, GST, business licence, bank documents or other KYC fields.

Discuss applicable legal and business verification requirements with me first.

### 63. Vendor Approval and Account Status

Admin should be able to manage vendor account status.

Suggested statuses:

- Pending approval.
- Active.
- Rejected.
- Suspended.

Use existing status fields wherever possible.

Do not create multiple duplicate approval and activation fields.

When rejecting or suspending a vendor, allow Admin to provide a reason.

The vendor should be able to view the applicable reason.

A pending, rejected or suspended vendor must not be able to accept new marketplace transactions.

Suspended vendors must not be able to bypass restrictions through direct API requests.

Preserve access to necessary historical information, pending obligations and financial records according to the approved suspension policy.

Do not automatically delete vendor products, stores, orders, bookings or financial records when a vendor is suspended.

Discuss whether vendor registration requires manual approval or automatic activation before finalizing the registration workflow.

### 64. Admin Vendor Details Page

Create or extend the existing vendor details page.

Organize vendor information into relevant tabs or sections.

Suggested sections:

Overview

- Vendor information.
- Contact information.
- Registration date.
- Account status.
- Revenue model.

Stores

- All stores belonging to the vendor.
- Assigned marketplace categories.
- Business types.
- Store status.

Catalogue

- Physical products.
- Food items.
- Services.

Orders and Bookings

- Product orders.
- Food orders.
- Service bookings.

Subscription

Display only when subscription functionality applies to the vendor.

- Current subscription plan.
- Start date.
- Expiry date.
- Subscription status.
- Payment history.
- Renewal history.

Commission

Display only when commission functionality applies to the vendor.

- Applicable commission rate.
- Category commission rates.
- Approved vendor overrides.
- Commission history.

Finance

- Gross sales.
- Vendor earnings.
- Commission deductions.
- Refund adjustments.
- Pending settlement.
- Completed settlement.

Do not duplicate existing records.

Reuse relationships and existing listing components.

Do not display irrelevant or empty tabs.

### 65. Admin Store Management

Admin must be able to manage all stores belonging to registered vendors.

The store listing should display:

- Store name.
- Vendor name.
- Marketplace categories.
- Business types.
- Location.
- Store status.
- Actions.

Admin should be able to:

- View store details.
- Edit permitted store information.
- Activate or deactivate a store.
- Manage permitted marketplace categories.
- View store products, food items and services.
- View store orders and bookings.

A vendor may have multiple stores.

Deactivating one store must not automatically deactivate all other stores belonging to the same vendor.

Deactivating the entire vendor account must restrict new marketplace activity across all associated stores.

Do not automatically delete store records.

Do not allow stores to operate under unauthorized marketplace categories.

Discuss whether new stores require separate approval.

### 66. Admin Marketplace Category Management

Marketplace categories must be managed by Admin only.

Category creation should contain only necessary fields:

- Category name.
- Business type.
- Category image or icon, where required.
- Display order, where required.
- Active/inactive status.

Supported business types:

- Product.
- Food.
- Service.

Use direct single-file uploading for category images.

Do not create a separate media library.

Do not automatically add:

- Slug.
- SEO title.
- SEO description.
- Meta keywords.
- Unnecessary descriptions.
- Duplicate image fields.

Allow Admin to create, view, edit, activate and deactivate categories.

Before deleting a category, check its relationships with stores, subcategories, products, services and historical transactions.

Do not delete dependent records automatically.

Commission configuration must use the approved commission management architecture.

Do not create duplicate category commission settings in multiple modules.

### 67. Admin Marketplace Subcategory Management

Admin must manage all marketplace subcategories.

Subcategory fields should include:

- Parent marketplace category.
- Subcategory name.
- Subcategory image, where required.
- Display order, where required.
- Active/inactive status.

Automatically inherit the business type from the parent marketplace category.

Do not ask Admin to select the same business type again.

Do not create unnecessary duplicate business type fields.

Vendors must select from the subcategories available under their permitted marketplace categories.

Vendors must not create their own marketplace subcategories.

Prevent unauthorized category and subcategory assignment.

Do not allow deletion of a subcategory containing dependent records without an approved migration or removal plan.

### 68. Admin Dynamic Attributes and Brands

Continue using the dynamic attribute architecture discussed in points 1 to 57.

Admin must be able to configure relevant attributes for each marketplace subcategory.

Examples:

Mobile Phones:

- RAM.
- Storage.
- Processor.
- Battery capacity.

Clothing:

- Size.
- Colour.
- Fabric.

Restaurant:

- Applicable food attributes.

Services:

- Applicable service-specific attributes.

Do not display unrelated attributes.

Do not create a separate database column for every dynamic attribute.

Brand management should be available only where relevant.

If a brand management module already exists, reuse it.

Do not require brands for restaurants, services or unbranded products unless applicable.

Do not create duplicate brand tables.

Obtain confirmation before introducing additional attribute types or a new brand management architecture.

### 69. Admin Catalogue Monitoring

Admin must be able to monitor listings created by vendors.

Provide separate filtered views for:

- Physical products.
- Food items.
- Services.

Display relevant listing information:

- Main image.
- Listing name.
- Vendor.
- Store.
- Marketplace category.
- Subcategory.
- Original price, where applicable.
- Selling price, where applicable.
- Listing status.
- Actions.

For quotation-based services, display Request Quote instead of an artificial price.

Admin should be able to:

- View listing details.
- Search and filter listings.
- Activate or deactivate listings according to permissions.
- Review reported or inappropriate listings.

Do not require Admin to create products, food items or services on behalf of vendors.

Do not allow Admin to silently modify vendor pricing, inventory or service details.

Discuss listing approval, rejection and admin editing permissions before implementation.

Reuse the existing product and service architecture.

### 70. Marketplace Revenue Models

The marketplace must support three configurable vendor revenue models.

Model 1 — Subscription Only

The vendor pays a subscription fee for using the marketplace.

No marketplace sales commission is charged.

Example:

- Subscription: ₹999 per month.
- Commission: 0%.

Model 2 — Commission Only

The vendor does not pay a subscription fee.

The marketplace earns a commission from eligible transactions.

Example:

- Subscription: ₹0.
- Commission: 10%.

Model 3 — Subscription and Commission

The vendor pays a subscription fee and a commission on eligible transactions.

Example:

- Subscription: ₹499 per month.
- Commission: 5%.

These amounts are examples only.

Do not hardcode subscription amounts or commission percentages.

Admin must be able to assign the applicable revenue model.

Initially propose vendor-level revenue model assignment covering the vendor's associated stores.

Discuss store-level revenue models before implementing them.

Do not automatically introduce additional revenue models.

### 71. Revenue Model Conditional Fields

Display fields according to the selected revenue model.

Subscription Only

Display:

- Revenue model.
- Subscription plan.
- Applicable subscription information.

Do not display commission percentage fields.

The effective marketplace commission must be zero.

Commission Only

Display:

- Revenue model.
- Applicable commission configuration.

Do not display subscription plan, subscription expiry or renewal fields.

Do not create artificial subscription records for commission-only vendors.

Subscription and Commission

Display:

- Revenue model.
- Subscription plan.
- Applicable subscription information.
- Applicable commission configuration.

Validate only the relevant fields on the backend.

Reject unauthorized or irrelevant submitted financial settings.

Do not rely only on JavaScript field visibility.

When changing the revenue model, preserve historical subscriptions, commissions and transactions.

Do not apply the new revenue model retrospectively.

Define the effective date and treatment of existing subscriptions before changing a vendor's revenue model.

### 72. Admin Subscription Plan Management

Admin must be able to create and manage subscription plans.

Initially include the following fields:

- Plan name.
- Subscription price.
- Duration value.
- Duration unit.
- Active/inactive status.

Supported duration units may include:

- Days.
- Months.
- Years.

Examples:

Basic Plan:

- Price: ₹499.
- Duration: 1 month.

Standard Plan:

- Price: ₹999.
- Duration: 3 months.

Premium Plan:

- Price: ₹2,999.
- Duration: 1 year.

These are examples only.

Allow Admin to configure actual plan names, prices and durations.

Do not create separate database columns for monthly, quarterly and yearly prices unless specifically required.

Do not automatically introduce:

- Free trials.
- Product limits.
- Store limits.
- Category limits.
- Order limits.
- Featured listing benefits.
- Premium badges.
- Unlimited plan flags.
- Complicated feature permission systems.

Discuss whether subscription plans require these limitations or benefits.

Admin should be able to create, view, edit, activate and deactivate plans.

Deactivating a plan must prevent new purchases without invalidating already paid subscription periods.

### 73. Vendor Subscription Management

Admin must be able to manage subscriptions belonging to vendors.

Display:

- Vendor name.
- Subscription plan.
- Actual subscription amount.
- Subscription start date.
- Subscription expiry date.
- Payment status.
- Subscription status.

Provide applicable actions:

- View subscription.
- Assign subscription.
- View payment history.
- View renewal history.
- Extend subscription with an authorized reason.
- Cancel subscription according to approved rules.

Maintain subscription history.

Do not overwrite previous subscription records during renewal.

Store the actual purchased plan amount and applicable duration so future plan changes do not modify historical purchases.

Subscription activation must depend on verified payment or an explicitly authorized administrative assignment.

Do not activate subscriptions based only on a frontend payment success message.

Do not automatically implement recurring payment deductions.

### 74. Subscription Renewal and Expiry

Calculate subscription expiry according to the purchased plan duration.

Use a consistent application timezone and date calculation policy.

Suggested subscription statuses:

- Pending payment.
- Active.
- Expired.
- Cancelled.

Derive expiry from the actual subscription end date.

Do not rely only on a scheduled task to determine whether a subscription remains valid.

A commission-only vendor must not be affected by subscription expiry.

For subscription-based vendors, the recommended expiry policy is:

- Allow vendor login.
- Allow viewing historical orders and bookings.
- Allow access to financial records.
- Allow subscription renewal.
- Restrict new marketplace transactions.
- Allow completion of existing obligations according to approved rules.

Do not delete stores or listings when subscriptions expire.

Restore permitted marketplace activity after successful renewal.

Discuss whether expired vendor listings should remain visible but unavailable or be temporarily hidden from customers.

Discuss grace periods, renewal reminders, early renewal, plan upgrades, downgrades and prorated charges before implementation.

Do not automatically introduce these features.

### 75. Subscription Payment Management

Maintain subscription payments separately from ordinary customer order payments.

The Admin Panel should display:

- Vendor.
- Subscription plan.
- Payment amount.
- Payment method.
- Payment date.
- Transaction reference.
- Payment status.

Reuse existing payment gateway integration where possible.

Verify payment signatures and payment status on the backend.

Prevent duplicate subscription activation from repeated payment callbacks.

Do not store card numbers, CVV or sensitive payment credentials.

Do not create a separate payment gateway integration for every subscription plan.

Discuss whether Admin should accept manual subscription payments through cash, bank transfer or UPI.

If manual payments are approved, record the actual payment reference, authorized admin and confirmation date.

Do not mark unpaid subscriptions as paid without a verified or authorized payment record.

## Laravel Multivendor Marketplace Requirements — Points 76 to 100

These requirements continue the previously discussed Points 1 to 75.

Always read the complete project requirements before implementing any individual module.

The latest approved requirements override earlier conflicting requirements.

Do not recreate existing working functionality.

### 76. Commission Management

Initially support percentage-based marketplace commission.

Admin must be able to configure:

1. Default marketplace commission.
2. Marketplace category commission.
3. Vendor-specific commission override.

Example:

Default marketplace commission: 10%.

Category commissions:

- Electronics: 5%.
- Clothing: 12%.
- Grocery: 4%.
- Restaurant: 15%.
- Services: 10%.

These percentages are examples only.

Admin must be able to configure actual commission percentages dynamically.

Validate commission percentages between 0 and 100.

Allow zero-percent commission.

Do not create duplicate commission settings across different modules.

Do not automatically introduce:

- Fixed-amount commission.
- Commission slabs.
- Quantity-based commission.
- Individual product commission.
- Complicated commission formulas.

Subscription-only vendors must have zero effective marketplace commission.

Commission-only and subscription-plus-commission vendors must use their applicable commission configuration.

### 77. Commission Priority Rules

Use the following proposed commission priority:

1. Check the vendor's revenue model.
2. Apply the vendor-specific commission override if configured.
3. Otherwise, apply the marketplace category commission if configured.
4. Otherwise, apply the default marketplace commission.

For subscription-only vendors, commission must always be zero.

Example:

Default marketplace commission: 10%.

Electronics category commission: 5%.

Vendor-specific commission: 3%.

Applicable commission: 3%.

If the vendor-specific commission is unavailable, apply 5%.

If the category commission is unavailable, apply 10%.

A configured zero-percent commission is a valid override.

Do not treat zero as a missing value.

Display the effective commission rate and its source to Admin and the applicable vendor.

Discuss whether vendor commission overrides should apply globally or separately to each assigned marketplace category.

Do not introduce store-level, subcategory-level or individual listing commission overrides without approval.

### 78. Commission Calculation Rules

Calculate commission using the approved actual transaction amount.

Do not calculate commission using the original strikethrough price.

Example:

- Original product price: ₹1,200.
- Actual selling price: ₹1,000.
- Applicable commission: 10%.
- Marketplace commission: ₹100.
- Vendor earnings before other applicable deductions: ₹900.

Physical Products

Calculate commission using the actual purchased product or variation price and quantity.

Food Items

Calculate commission using the actual purchased food item or portion price and quantity.

Services

Calculate commission using the confirmed final service amount.

Do not calculate final commission from an estimated starting price or an unaccepted quotation.

Calculate commission at order-item or service-booking level so different marketplace categories can have different commission rates.

Preserve the following transaction information:

- Applicable revenue model.
- Applied commission rate.
- Commission calculation base.
- Calculated commission amount.

Future commission changes must not modify historical transactions.

Discuss and obtain approval for the treatment of:

- GST and other taxes.
- Delivery charges.
- Packaging charges.
- Vendor-funded discounts.
- Marketplace-funded discounts.
- Payment gateway charges.
- Partial refunds.

Do not silently assume commission applies to all these amounts.

Use appropriate decimal monetary values and consistent rounding.

### 79. Commission History and Recognition

Maintain reliable commission history.

Display:

- Order or booking reference.
- Vendor.
- Store.
- Marketplace category.
- Transaction amount.
- Commission calculation base.
- Applied commission percentage.
- Commission amount.
- Commission status.
- Transaction date.

Distinguish estimated commission from earned commission.

The recommended approach is to recognize commission after successful order or service completion, subject to approved payment, refund and settlement rules.

Do not recognize every newly placed order as earned commission.

Cancelled or fully refunded transactions must not retain earned commission unless an explicitly approved contractual policy applies.

For partial refunds, calculate appropriate commission adjustments.

Preserve original financial records.

Record adjustments separately.

Prevent duplicate commission generation.

Do not permanently delete financial history.

Use appropriate database transactions and uniqueness constraints.

### 80. Admin Order and Booking Monitoring

Admin must be able to monitor all marketplace transactions.

Provide separate filtered views for:

- Product orders.
- Food orders.
- Service bookings.

Display:

- Order or booking reference.
- Customer.
- Vendor.
- Store.
- Transaction amount.
- Payment status.
- Order or booking status.
- Transaction date.

Provide applicable filters:

- Vendor.
- Store.
- Business type.
- Marketplace category.
- Payment status.
- Transaction status.
- Date range.

Reuse the previously approved order and booking workflows.

Do not force identical statuses across products, food and services.

Sellers remain responsible for managing their respective orders and bookings.

Admin should be able to view transaction details and status history.

Administrative intervention must follow approved permissions and valid status transitions.

Do not allow arbitrary status changes that incorrectly trigger payments, commissions or settlements.

Discuss cancellation, returns, refunds and disputes before implementing additional workflows.

### 81. Finance Management and Vendor Earnings

Maintain accurate financial information.

Clearly distinguish:

- Gross marketplace sales.
- Customer payments.
- Subscription revenue.
- Commission revenue.
- Vendor earnings.
- Refund adjustments.
- Vendor payable amounts.
- Amounts owed by vendors to the marketplace.
- Completed settlements.

Example:

Vendor monthly subscription: ₹499.

Eligible completed sales: ₹20,000.

Commission: 5%.

Marketplace commission revenue: ₹1,000.

Vendor earnings before other applicable deductions: ₹19,000.

Marketplace revenue:

- Subscription revenue: ₹499.
- Commission revenue: ₹1,000.
- Total marketplace revenue: ₹1,499.

Do not treat the entire ₹20,000 customer sales amount as marketplace revenue.

Do not deduct an already-paid subscription fee again from vendor earnings.

Maintain separate financial records for subscription payments and customer marketplace transactions.

Discuss who receives customer payments before finalizing the settlement architecture.

Possible payment collection models:

- Customer payment received by the marketplace.
- Customer payment received directly by the vendor.
- Cash on delivery, where applicable.

Do not assume the marketplace holds money actually collected by a vendor.

### 82. Vendor Settlement Management

Admin must be able to monitor vendor settlements.

For marketplace-collected payments, calculate the approved amount payable to the vendor.

For vendor-collected payments, calculate the commission or other approved amounts owed to the marketplace.

Do not treat both payment collection models identically.

Display applicable information:

- Vendor.
- Settlement period.
- Eligible transaction amount.
- Commission deductions.
- Refund adjustments.
- Other approved deductions.
- Net settlement amount.
- Settlement status.
- Payment reference.
- Settlement date.

Suggested settlement statuses:

- Pending.
- Processing.
- Paid.
- Failed.

Reuse existing financial statuses wherever possible.

Prevent duplicate settlement of the same transaction.

Do not mark settlements as paid without verified payment or authorized confirmation.

Maintain complete settlement history.

Discuss the following before implementation:

- Manual or automatic settlement.
- Daily, weekly or monthly settlement.
- Bank transfers.
- UPI settlements.
- Payment gateway split payments.
- Minimum settlement amount.
- Settlement holding periods.
- Vendor withdrawal requests.
- Refund reserve amounts.

Do not automatically create a vendor wallet, withdrawal system or automated payout module.

### 83. Customer, Website Content, Reviews and Support Management

Customer Management

Admin should be able to:

- View registered customers.
- Search and filter customers.
- View customer order history.
- View customer service booking history.
- Manage customer account status.

Do not expose passwords or unnecessary private information.

Website Management

Continue using the previously approved banner and homepage content management requirements.

Manage applicable:

- Banners.
- Homepage content sections.
- About Us.
- Contact Us.
- Privacy Policy.
- Terms and Conditions.
- Refund and Cancellation Policy.
- Header and footer content.

Use direct single or multiple file uploading wherever applicable.

Do not create a separate media library.

Do not create a complicated page builder.

Do not automatically add text overlays, buttons, links, SEO fields or metadata fields.

Ask before adding additional content fields.

Reviews and Ratings

Reuse existing customer review functionality.

Allow authorized Admin monitoring and moderation.

Do not allow Admin to fabricate customer reviews or ratings.

Support Management

Discuss customer complaints and vendor support requirements before implementation.

Do not automatically create:

- Live chat.
- Ticketing systems.
- Chatbots.
- Third-party support integrations.

Delivery Management

Delivery management will be discussed separately.

Do not automatically introduce delivery boy applications, courier integrations, delivery zones or distance-based pricing.

### 84. Admin Reports and System Settings

Reports

Provide applicable reports:

- Vendor registration report.
- Store report.
- Product sales report.
- Food sales report.
- Service booking report.
- Subscription revenue report.
- Active subscription report.
- Expired subscription report.
- Commission report.
- Vendor earnings report.
- Settlement report.
- Refund report.
- Total marketplace revenue report.

Provide relevant date, vendor, store, category and status filters.

Use actual database information.

Do not create unnecessary reporting tables.

Reuse common report components.

Discuss Excel, CSV and PDF export requirements before introducing new packages.

General Settings

Manage applicable:

- Marketplace name.
- Logo.
- Favicon.
- Contact information.
- Currency.
- Timezone.

Use direct file uploading for logos and favicons.

Payment Settings

Reuse existing payment gateway configuration.

Protect sensitive gateway credentials.

Do not expose secret credentials to unauthorized users.

Tax Settings

Discuss GST, invoice generation and applicable marketplace tax obligations before implementation.

Do not hardcode tax rates.

Do not introduce a complicated accounting system without approval.

Notification Settings

Reuse existing notification functionality.

Discuss email, SMS, WhatsApp and push notifications before introducing additional integrations.

Admin Roles and Permissions

Reuse existing authentication and authorization.

Restrict important functionality according to administrator permissions.

Examples:

- Vendor approval.
- Vendor suspension.
- Subscription plan changes.
- Subscription extensions.
- Commission configuration.
- Financial record access.
- Settlement confirmation.

Maintain an audit trail for important financial and administrative changes.

Do not create a separate authentication system for every admin role.

### 85. Mandatory Admin Panel Development and Verification Rules

Before implementation, inspect the existing Laravel project.

Identify:

- Existing Admin Panel menus.
- Existing vendor management.
- Existing store management.
- Existing marketplace categories.
- Existing subcategories.
- Existing dynamic attributes.
- Existing brand functionality.
- Existing admin catalogue functionality.
- Existing subscription functionality.
- Existing commission functionality.
- Existing payment integration.
- Existing order and booking functionality.
- Existing financial records.
- Existing database tables and relationships.

Prepare an implementation proposal containing:

- Final Admin Panel menu structure.
- Existing modules to retain.
- Existing modules to modify.
- Duplicate modules proposed for removal.
- Required new modules.
- Required database changes.
- Existing brand data migration plan, if applicable.
- Removal plan for duplicate Admin Catalogue Management.
- Vendor listing monitoring approach.
- Subscription architecture.
- Commission architecture.
- Vendor earnings architecture.
- Settlement architecture.
- Required administrator permissions.
- Files to create, modify or delete.
- Existing data migration requirements.
- Pending business decisions.

Do not create unnecessary:

- Slug columns.
- UUIDs.
- Metadata.
- Duplicate status fields.
- Duplicate price fields.
- Brand tables.
- Media library tables.
- Generic form builder tables.
- Duplicate product tables.
- Unnecessary services.
- Repositories.
- Packages.
- Abstraction layers.

Reuse existing Laravel models, controllers, routes, views, components and services wherever appropriate.

Maintain compatibility with the existing hosting environment.

Do not simply hide obsolete menus while retaining unnecessary duplicate implementations.

After dependency verification and approval, remove obsolete routes, controllers, views and database fields where they are genuinely unnecessary.

Do not remove shared functionality required by the Seller Panel or customer frontend.

Do not execute destructive database commands without approval.

Do not modify historical financial records when subscription prices, commission rates or vendor revenue models change.

After approval, implement module by module.

Verify at minimum:

- Vendor registration and approval.
- Multiple stores under one vendor.
- Multiple marketplace categories per store.
- Admin-managed marketplace categories.
- Admin-managed subcategories.
- Dynamic attribute configuration.
- Brand selection through dynamic attributes.
- Relevant seller field visibility.
- Seller-only product creation and editing.
- Seller-only food item management.
- Seller-only service management.
- Admin vendor listing monitoring.
- Administrative listing restrictions.
- Subscription-only vendor functionality.
- Commission-only vendor functionality.
- Subscription-plus-commission vendor functionality.
- Subscription plan management.
- Subscription payment verification.
- Subscription expiry enforcement.
- Subscription renewal.
- Category-specific commission.
- Vendor-specific commission.
- Zero-percent commission override.
- Product commission calculation.
- Food commission calculation.
- Service commission calculation.
- Vendor suspension.
- Store deactivation.
- Duplicate payment prevention.
- Duplicate commission prevention.
- Duplicate settlement prevention.
- Historical financial record preservation.
- Admin authorization.
- Seller authorization.

Provide actual verification results.

Do not claim functionality is complete without testing.

### Additional Testing, Development and Architecture Correction Requirements

### 86. Mandatory Functional Testing Rules

After implementing or modifying any functionality, verify that the actual functionality works correctly.

Do not claim that a module is working simply because:

- PHP syntax validation passes.
- Database migrations execute successfully.
- Seeder execution succeeds.
- Database records exist.
- Routes are registered.
- The application starts successfully.

These checks alone do not confirm that the actual business functionality works.

Actual verification must include the relevant application workflow, validation, authorization and database results.

### 87. Seeder Restrictions

Do not create new seeder files without my approval.

Do not modify existing seeders unnecessarily.

Do not use seeder execution as proof that a module is working.

Reuse existing authorized test data wherever possible.

Existing seeders may be used only when essential for initial authentication or mandatory master data in an isolated testing environment.

If additional test data is required, create it through:

- Actual application forms.
- Actual HTTP requests.
- Actual API endpoints.

Do not insert records directly into the database to bypass application validation and business logic.

Do not create unnecessary dummy:

- Vendors.
- Customers.
- Products.
- Food items.
- Services.
- Orders.
- Subscriptions.
- Financial transactions.

Do not insert test data into the production database.

### 88. Unnecessary Test File Restrictions

Do not automatically create new PHPUnit, Pest, feature test, unit test or browser test files for every modification.

Reuse existing relevant test files.

Run only the existing tests relevant to the modified functionality during initial verification.

Do not create unnecessary:

- Test classes.
- Test controllers.
- Test routes.
- Test Blade files.
- Test API endpoints.
- Debug files.
- Temporary scripts.
- Mock services.
- Factories.
- Seeders.
- Testing documentation files.

If a permanent automated test is necessary, explain its purpose and obtain my approval before creating it.

For critical financial, security and authorization functionality, recommend focused automated regression tests where appropriate.

Do not remove useful existing automated tests merely to reduce token consumption.

### 89. Preferred Testing Order

Follow this testing order according to the applicable module:

1. Inspect modified files.
2. Check PHP syntax.
3. Verify relevant routes.
4. Verify database structure and relationships.
5. Run relevant existing automated tests.
6. Test actual HTTP/API requests.
7. Perform targeted browser testing where necessary.
8. Verify actual database changes resulting from application requests.
9. Check relevant application logs.
10. Provide the final verification report.

Do not repeat successful checks unnecessarily.

Use relevant existing Laravel commands:

- php -l
- php artisan route:list
- php artisan migrate:status
- php artisan about
- php artisan tinker
- php artisan test --filter

Filter command output according to the affected module.

Do not repeatedly display the complete route list.

Use read-only database queries for database inspection.

Do not execute unrelated commands.

### 90. HTTP and API Testing

Prefer actual HTTP requests for verifying backend functionality.

Use existing tools such as curl or an available HTTP client.

Verify applicable:

- Authentication.
- Authorization.
- Form submission.
- Record creation.
- Record editing.
- Record deletion.
- Validation errors.
- File uploading.
- Database changes.
- HTTP response codes.
- Response content.
- Redirect behaviour.
- Business rules.

Test successful and invalid requests.

Verify unauthorized access restrictions.

Do not bypass authentication, CSRF protection, validation or middleware merely to make a test pass.

Verify that vendors cannot access or modify another vendor's records.

Use actual application routes and controllers.

Do not create separate testing endpoints unnecessarily.

### 91. Targeted Browser Testing

Use browser testing when actual user interface verification is necessary.

Browser testing is required for applicable:

- New forms.
- Modified forms.
- Dynamic fields.
- Dropdown dependencies.
- Image uploading.
- Image previews.
- JavaScript functionality.
- Buttons and actions.
- Modal windows.
- Navigation menus.
- Responsive layouts.
- Actual user workflows.

Use the browser only for relevant pages.

Do not browse the entire application after every minor modification.

Prefer inspecting relevant DOM elements, browser console errors and network requests instead of repeatedly capturing full-page screenshots.

Capture screenshots when visual verification is necessary.

Reuse the existing authenticated browser session wherever possible.

Do not repeatedly log in unnecessarily.

Do not repeatedly reload pages without a specific reason.

Do not claim that frontend functionality works if it has not actually been verified.

If browser access is unavailable, clearly report frontend verification as Not Tested.

### 92. Actual CRUD and Business Logic Verification

For each newly implemented or modified CRUD module, verify applicable operations through the actual application.

- Create a record.
- Verify the record is saved correctly.
- View the record.
- Edit the record.
- Verify updated values.
- Verify validation errors.
- Verify authorization.
- Verify deletion or deactivation according to approved rules.

For image uploading, verify:

- Actual file submission.
- File validation.
- File storage.
- Database image path.
- Image display.
- Image replacement.
- Image removal.

For financial and business modules, verify applicable scenarios:

- Subscription-only vendor.
- Commission-only vendor.
- Subscription-plus-commission vendor.
- Subscription expiry.
- Subscription renewal.
- Commission priority.
- Zero-percent commission.
- Vendor suspension.
- Store deactivation.
- Invalid payment.
- Duplicate payment prevention.
- Duplicate commission prevention.
- Duplicate settlement prevention.
- Unauthorized access.
- Historical financial data preservation.

Use controlled test data and payment gateway sandbox functionality.

Never initiate real payments or settlements during testing without approval.

Do not treat a successful seeder as verification of financial calculations.

### 93. Token Optimization Rules

Minimize unnecessary token consumption without compromising necessary verification.

Do not repeatedly read the same unchanged files.

Do not scan the entire project when only a specific module has changed.

Inspect relevant files and dependencies only.

Do not repeatedly output complete source files.

Do not display large database dumps.

Do not display complete application logs.

Read only relevant recent error logs.

Filter command output.

Do not create unnecessary test files, documentation files or temporary files.

Do not repeatedly execute identical successful tests.

Do not repeatedly explain the same completed implementation.

Do not perform complete project-wide browser testing after every minor change.

Use concise implementation and testing summaries.

Reuse existing testing tools and environments.

Do not skip necessary verification merely to reduce token consumption.

### 94. Regression Testing

After modifying existing functionality, verify the directly affected modules and shared dependencies.

Run broader existing automated tests after major changes involving:

- Authentication.
- Authorization.
- Database architecture.
- Shared components.
- Payment functionality.
- Subscription functionality.
- Commission functionality.
- Order management.
- Service bookings.
- Vendor settlements.

If additional automated regression tests are necessary, explain the requirement and obtain approval.

Do not claim that all existing modules remain functional merely because the modified module passes its syntax check.

### 95. Local Testing Environment Setup

If the workspace contains a fresh Laravel clone without vendor dependencies, environment configuration or a database, configure a safe local testing environment where the available tools and permissions allow it.

I authorize the following local environment setup:

1. Inspect existing composer.json and composer.lock.
2. Run composer install.
3. Do not run composer update or unnecessarily upgrade packages.
4. Create a local .env file using the existing .env.example.
5. Generate the Laravel application key.
6. Prefer a separate local MySQL or MariaDB testing database if available.
7. If MySQL or MariaDB is unavailable, use SQLite only if existing migrations and queries are compatible.
8. Verify the database connection before executing migrations.
9. Run existing migrations on the isolated testing database.
10. Start the Laravel application locally.
11. Reuse existing seeders only if essential for initial authentication or mandatory master data.
12. Create functional test records through actual application forms or HTTP requests.
13. Perform actual CRUD, validation, authorization and database verification.
14. Use targeted browser testing if browser access is available.
15. Use sandbox or fake integrations for external services.

Do not modify production database architecture merely to support SQLite testing.

Do not install unnecessary packages.

Do not repeatedly configure the testing environment for every module.

Reuse the configured environment for subsequent modules whenever it remains available.

If the environment is temporary and resets, report that limitation.

If installation, database compatibility, dependency availability or environment permissions prevent testing, report the issue before making architectural changes.

Do not request production server credentials merely to overcome local testing limitations.

SQLite testing is acceptable for initial compatible functionality.

Final verification of MariaDB-specific queries, constraints, locking and financial transaction behaviour should use a representative MySQL or MariaDB testing environment.

### 96. Database, Environment and Production Safety

Never execute the following commands without explicit approval:

- php artisan migrate:fresh
- php artisan migrate:refresh
- php artisan migrate:reset
- php artisan db:wipe
- php artisan db:seed, except specifically authorized existing initialization seeders in an isolated testing database.

Do not truncate database tables.

Do not delete existing business data.

Do not reset the production database.

Verify the active environment and database connection before performing write-based tests.

Do not assume APP_ENV alone guarantees database isolation.

Use a separate testing database for destructive or automated database tests.

Do not connect to or modify the production database during functional testing.

Do not commit:

- .env files.
- Database credentials.
- API credentials.
- Testing databases.
- Sensitive logs.
- Vendor dependency files.

Do not send actual SMS, WhatsApp messages or emails during testing unless explicitly authorized.

Use sandbox, fake or disabled external integrations.

Do not execute real financial transactions during testing.

### 97. Mandatory Final Verification Report

After completing a module, provide a concise verification report containing:

- Module modified.
- Files modified.
- Testing methods used.
- Actual test results.
- Passed functionality.
- Failed functionality.
- Issues fixed.
- Functionality not tested.
- Remaining issues.

Clearly distinguish:

- Syntax verified.
- Route verified.
- Backend verified.
- Database verified.
- Browser verified.
- Business logic verified.
- Not tested.

Do not report untested functionality as passed.

If browser access, authentication, dependencies, test data or a safe testing environment is unavailable, report the limitation honestly.

Do not claim a module is fully working based only on code inspection, syntax validation or seeder execution.

Keep the verification report concise.

### 98. Mandatory Correction of Earlier Category and Vendor Requirements

Before implementing Points 9–12, read all requirements from Points 1–100.

Points 33–57 supersede the earlier single-category seller architecture.

Do not implement one marketplace category per seller.

Review existing decisions recorded in PROJECT_NOTES.md.

Claude previously reported that decisions #12–#18 included:

- Product / Services / Both registration.
- One category per seller.
- Two-level categories and subcategories.
- Removal of seller-created categories.
- Products storing their subcategory.
- Removal of the icon column.
- Existing products under top-level categories moved to Draft.
- Category changes allowed only when a store has no products.

Some of these decisions conflict with later marketplace requirements.

Review and correct the conflicting decisions before implementation.

Vendor Registration

Support three business types:

- Product.
- Food.
- Service.

A vendor can operate multiple business types.

Do not restrict registration to Product, Services or Both.

Prefer deriving applicable business types from the selected marketplace categories instead of asking vendors to enter the same information twice.

Confirm the revised registration interface before replacing an existing working registration step.

Vendor and Store Architecture

One vendor account can manage multiple independent stores.

Each store can have multiple permitted marketplace categories.

For example, one vendor can operate:

- A mobile shop under Electronics.
- A restaurant under Food.
- A mobile repairing centre under Services.

Use one Seller Panel and one vendor authentication system.

Do not restrict vendors to one marketplace category.

Marketplace Category Structure

Maintain two levels:

1. Marketplace category.
2. Marketplace subcategory.

Both must be managed exclusively by Admin.

Sellers must not create marketplace categories or subcategories.

Reuse the existing category table if it supports the required relationships correctly.

Each marketplace category must have an applicable business type:

- Product.
- Food.
- Service.

Subcategories must inherit the business type from their parent category.

Do not create duplicate business type fields.

Seller Listing Creation

When creating a product, food item or service:

- Select the store if the vendor has multiple stores.
- Display only permitted marketplace categories and subcategories.
- Display category selection only when necessary.
- Load relevant dynamic attributes.
- Display only fields applicable to the selected business type and subcategory.

Derive the parent marketplace category from the selected subcategory wherever appropriate.

Do not store duplicate category information unnecessarily.

Existing Product Migration

Identify existing products assigned directly to top-level categories.

Propose moving these products to Draft until the seller selects a valid subcategory.

Preserve all existing:

- Product information.
- Images.
- Prices.
- Stock.
- Variations.
- Historical orders.

Do not automatically assign incorrect subcategories.

Provide the affected record count before migration.

Obtain approval before executing the migration.

Vendor Category Changes

Admin can manage permitted marketplace categories for each vendor store.

Admin must be able to add new categories even when the store already has existing products.

Do not restrict category additions to empty stores.

Before removing an assigned category, check whether products, food items or services depend on it.

If dependencies exist, prevent removal until an approved resolution is completed.

Preserve historical orders, bookings and financial records.

Unnecessary Database Columns

Inspect the existing icon column and its dependencies.

If the column is genuinely unused and unnecessary, propose removing it.

Do not remove columns blindly.

Do not introduce slug columns or unnecessary fields.

### 99. Final Marketplace Management and Seller Responsibility Corrections

Marketplace Management in the Admin Panel must contain only:

1. Marketplace Categories.
2. Subcategories.
3. Dynamic Attributes.

Do not create separate menus for:

- Brands.
- Business Types.
- Catalogue Management.
- Products.
- Food Items.
- Services.
- Inventory.
- Product Variations.
- Media Library.

Business type selection must be part of the marketplace category form.

Brand must be managed as an optional dynamic dropdown attribute for applicable subcategories.

Do not require brands for unrelated products, food items or services.

If an existing Brands module contains useful data, propose a safe migration before removing it.

Preserve existing brand values and applicable customer filtering.

Seller Responsibilities

The Seller Panel exclusively manages:

- Products.
- Food items.
- Services.
- Listing images.
- Original prices.
- Selling prices.
- Stock.
- Variations.
- Dynamic attribute values.
- Food availability.
- Service availability.

Admin Responsibilities

Admin can monitor vendor listings through:

Vendor Management → All Vendors → Vendor Details → Vendor Listings.

Admin may view listings and apply authorized administrative restrictions.

Do not create duplicate product creation or editing functionality in the Admin Panel.

Do not allow Admin to silently change vendor prices, inventory or listing information.

Distinguish seller-controlled availability from administrative restrictions.

Sellers must not be able to bypass administrative restrictions.

Display only applicable fields, tabs and functionality.

Maintain one common customer-facing design for products, food items and services, with relevant information and actions according to business type.

### 100. Complete Project Requirement Review and Implementation Discipline

Before implementing any individual requirement, read the complete project requirements.

Do not implement earlier requirements independently when later requirements modify or override them.

Maintain consistency between:

- PROJECT_REQUIREMENTS.md, if used.
- PROJECT_NOTES.md.
- CLAUDE.md.
- Existing approved project decisions.
- Actual project architecture.

Reuse existing documentation files.

Do not create unnecessary duplicate documentation.

Update outdated project decisions when newer requirements have been approved.

Do not silently treat proposed business rules as approved decisions.

If requirements conflict:

1. Identify the conflicting points.
2. Explain the conflict concisely.
3. Recommend the simplest compatible solution.
4. Obtain approval when the decision remains unresolved.
5. Update the existing project decision record.
6. Implement the approved solution.

Do not repeatedly ask questions that have already been clearly answered.

Do not make architectural changes based on incomplete reading of the project requirements.

Do not introduce unnecessary fields, tables, modules, packages or abstractions.

Modify existing working implementations instead of creating duplicate functionality.

After dependency verification and approval, remove genuinely obsolete code.

Do not leave unnecessary implementations commented out or hidden behind unused menus.

Preserve existing working functionality and business data.

### Final Mandatory Instructions

The marketplace must support:

- One centralized Admin Panel.
- One Seller Panel.
- One common customer-facing design.
- Multiple stores per vendor.
- Multiple marketplace categories per store.
- Product-based businesses.
- Food-based businesses.
- Service-based businesses.
- Admin-managed categories and subcategories.
- Admin-managed dynamic attributes.
- Brand as an optional dynamic attribute.
- Seller-managed products, food items and services.
- Admin listing monitoring through vendor details.
- Subscription-only revenue model.
- Commission-only revenue model.
- Subscription-plus-commission revenue model.
- Accurate financial records.
- Relevant conditional fields.
- Direct single and multiple file uploading.
- Actual functional verification.
- Token-efficient development and testing.

Do not create unnecessary:

- Slug columns.
- Duplicate database fields.
- Duplicate modules.
- Separate Brands module.
- Separate Admin Catalogue Management module.
- Media libraries.
- Generic form builders.
- Seeders.
- Test files.
- Debug files.
- Documentation files.
- Packages.
- Abstraction layers.

Do not implement undecided business requirements automatically.

First inspect the existing project and prepare the required implementation proposal.

Wait for approval before architectural changes, database changes, financial workflows or destructive modifications.

The authorized local testing environment setup may proceed within the safety restrictions described above.

After approval, implement module by module.

Verify actual functionality using existing automated tests, HTTP/API requests, database verification and targeted browser testing.

Report all testing limitations honestly.

Never claim that functionality is working without actual verification.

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

### Implementation batches

Work goes in batches of about 10 points; each batch is proposed, questions answered, then implemented and verified.

- **Batch 2 — points 11–20** (answers 12-12-2026, see *Batch 2 decisions*) — **implemented 12-12-2026** except the price storage change to decimal rupees (waits for #42). See *Implemented → Batch 2*.
- **Batch 1 — points 1–8** (approved 12-12-2026) — **implemented 12-12-2026**, see *Implemented → Batch 1*. Points 9–10 stay **pending** until the multiple-store / multiple-category work (points 33–36, 98); they are not complete.

### Open

#### Banners (rule 6) — table `home_banners`, module `modules/Admin/Banner`

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|

#### Admin product functions (rule 8) — module `modules/Admin/Catalog`

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|

#### Homepage (rule 7) — `modules/Customer/Home`

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|

#### Slug columns (rule 3 / 4)

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 11 | Slug columns | Present on `super_categories`, `categories`, `sellers`, `items`, `cms_pages`. Not to be touched until requested; removal needs a dependency audit and proposal first (admin CSV import in #8 depends on them) | — |

#### Products (rules 13–32)

#21–#25 and #28 answered in *Batch 2 decisions* below. #26 (rule 27 optional fields) and #27 (deleting a listing used by carts/orders) are still open.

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

#### Questions for points 21–50 (asked 12-12-2026)

| # | Point | Question (recommendation) | Decision |
|---|-------|---------------------------|----------|
| 42 | 18 / Q8 | Price conversion plan: about 45 money columns in about 20 tables (items, orders, order lines, bookings, payments, payouts, ledger, coupons, plans, subscriptions, refunds, withdrawals, GST, sellers, commission slabs, carts) become DECIMAL(12,2) via new migrations (value ÷ 100). Code keeps exact arithmetic internally (existing `Money` class) and converts to paise only for the payment gateway. Rename columns without `_paise` (e.g. `price_paise` → `selling_price`, `compare_at_price_paise` → `original_price`)? Recommended: rename; run it as its own step right after the batch 2 features | — |
| 43 | 22 | Sellers have no Delete for products today. Add Delete: allowed only if the listing was never ordered or booked (else offer Deactivate); removes it from carts and deletes its images? | — |
| 44 | 27 | Add any of the rule-27 optional fields now? Recommended: none | — |
| 45 | 34 | Store structure: keep `sellers` as the seller account (login, KYC, bank, subscription, wallet, payouts) and add a `stores` table (name, address, contact, logo/cover, active; timings reuse weekly hours) plus a store ↔ category pivot. Each existing seller becomes Store 1 with its current details; listings, carts, orders, bookings, coverage, hours, holidays and favourites move to `store_id`. Approve? | — |
| 46 | 34 | Per account or per store: subscription, KYC, bank, wallet/settlement? Recommended: all per account; commission stays per category | — |
| 47 | 33 | Category approval / change request workflow? Recommended: none — seller picks categories when creating a store; admin can add or remove them (removal blocked while listings use it) | — |
| 48 | 34 | New store: extra documents/licences or admin approval? Recommended: none; a new store is live once the seller account is approved | — |
| 49 | 35 / 98 | Business type (Product/Food/Service) as one column on top-level categories, subcategories inherit. Remove the `super_categories` level (Product/Services/Both) after moving its settings (min order, subscription, food-type flag) to categories? Customer pages that group by super category would group by category | — |
| 50 | 36 | Several stores: a store switcher in the seller panel header (remembered in the session); menus shown by the store's business types. OK? | — |
| 51 | 38 | Food stays in the `items` table; available/unavailable instead of stock quantity; portions through variation attributes; Veg/Non-veg/Egg uses the existing food-type field; preparation time = 1 new column. Approve? | — |
| 52 | 38 | Food add-ons, toppings, takeaway, dine-in, table booking: not now? | — |
| 53 | 39 / 44 | Services stay in the `items` table (not a separate services table) — they already work with bookings, packages and slots. Keep existing service packages? | — |
| 54 | 40 | Pricing type fixed / starting from / quotation = 1 new column. Quotation: customer sends a request without price, seller sends a quote, customer accepts before it is confirmed. Approve? | — |
| 55 | 41 | Existing at-shop / at-customer / both covers it. Add an "Online" option? Keep existing coverage areas as they are? | — |
| 56 | 42 | Booking: add "seller proposes another time / revised price → customer confirms" (1 new status + proposed time/price columns on bookings)? Keep existing slot booking? | — |
| 57 | 43 | Cart is one store per cart today. Keep that (customer checks out each store separately)? Products and food from the same store in one cart: yes? Keep current cancellation, refund, payment and settlement rules unchanged for now? | — |
| 58 | 46–48 | One product form, one food form, one service form, chosen by the subcategory's business type; non-applicable fields hidden and rejected on the backend. Food and service forms have no SKU, MRP or stock quantity. OK? | — |
| 59 | 50 | Converting an existing listing to another business type (product ↔ service): not allowed? | — |
| 60 | — | Also open: #19 fix lost error messages on list actions? #20 add one focused test file? | — |

#### Answers to #42–#60 (owner, 12-12-2026)

42. Price conversion

Approved. Convert monetary columns from whole paise to DECIMAL(12,2) rupees.

Rename columns appropriately, such as:

- price_paise → selling_price
- compare_at_price_paise → original_price

Perform this conversion as a separate step immediately after Batch 2 features.

Take a database backup, preserve existing monetary values, update all dependent calculations and verify historical financial records. Payment gateways must continue receiving paise where required. Do not use FLOAT or DOUBLE.

43. Listing deletion

Approved for Products, Food and Services.

- Allow permanent deletion only if the listing has never been ordered or booked.
- Otherwise, allow deactivation only.
- Remove deleted listings from carts.
- Safely remove associated images after checking dependencies.
- Preserve historical orders, bookings and financial records.

44. Optional fields

Do not add any additional optional fields from Point 27 now. Keep existing fields unchanged until further discussion.

45. Multiple stores

Approved.

- One seller account can manage multiple stores.
- Create a stores table with name, address, contact, logo, cover image and active/inactive status.
- Each store can have multiple permitted marketplace categories.
- Convert each existing seller's business into their first store, preserving existing business information.
- Associate listings, cart items, orders and bookings with the appropriate store.
- Do not restrict the cart itself to a single store.

46. Seller-account-level management

Keep subscription, KYC, bank details, existing wallet, payouts and settlements at seller-account level, not store level.

Support store-wise sales and earnings reporting. Do not introduce new wallet functionality.

47. Category approval

No separate Admin approval is required when sellers select existing marketplace categories.

Admin exclusively manages marketplace categories and can add or remove permitted categories for stores.

Check dependent listings before removing categories. Do not automatically delete dependent records.

48. New store approval

No additional documents, separate KYC or Admin approval are required when an existing seller creates another store.

Existing seller verification applies to all stores.

Admin can deactivate an individual store without affecting the seller's other stores.

49. Business types and categories

Approved.

Maintain only two category levels:

- Marketplace category.
- Subcategory.

Assign Product, Food or Service business type to the marketplace category. Subcategories inherit their parent's business type.

Remove the old super-category structure after safely migrating existing data and checking dependencies.

50. Store switcher

Approved.

- Display a store switcher in the Seller Panel header only when the seller has multiple stores.
- Display relevant menus according to the selected store's permitted business types.
- If a store supports multiple business types, display all applicable menus.
- Scope listings, orders and bookings to the selected store.
- Enforce store ownership through backend authorization.

51. Food management

Approved.

- Reuse the existing product table for food items.
- Use available/unavailable instead of compulsory stock quantity.
- Support portion sizes as variations with separate prices.
- Reuse the existing Veg/Non-veg/Egg field where applicable.
- Add one preparation time column.
- Do not require SKU or inventory for food items.

52. Advanced food features

Do not implement food add-ons, toppings, takeaway, dine-in or table booking now. Discuss these separately later.

53. Services and service packages

Reuse the existing services table and booking functionality.

Keep existing service packages. Do not create duplicate modules or introduce additional package functionality without approval.

54. Service pricing

Approved. Support:

- Fixed price.
- Starting from price.
- Request quotation.

For quotation-based services, the seller sends a quotation and the customer accepts or rejects it.

Add one pricing type column if necessary. Display only applicable pricing fields.

55. Service location

Approved. Support:

- Seller shop.
- Customer location.
- Both seller shop and customer location.
- Online.

Keep existing coverage areas where applicable. Display customer address fields only when required.

56. Service bookings

Approved.

- Seller can accept, reject or propose an alternative appointment time or revised price.
- Customer must confirm the revised proposal.
- Keep existing slot booking functionality.
- Add the proposed status and two columns only if necessary.
- Preserve existing booking history.

57. Multi-store cart — Important change

Do not retain the single-store cart restriction.

Implement a multi-store cart system:

- Customers can add products and food from multiple stores to one common cart.
- Group cart items store-wise.
- Allow products and food from the same store in the same cart.
- Provide a common checkout.
- Generate separate orders for each store.
- Calculate applicable delivery charges store-wise.
- Sellers can manage only their own store's orders.
- Maintain store-wise commission and settlement calculations.
- Keep services separate through service bookings.

Retain existing cancellation, refund and settlement rules wherever compatible.

Discuss any additional payment, delivery, cancellation, refund or settlement changes before implementing them.

58. Dynamic listing forms

Approved. Maintain three reusable forms:

- Product.
- Food.
- Service.

Select the applicable form according to the subcategory's inherited business type.

Display only relevant fields. Backend validation must reject irrelevant fields.

Do not force SKU, statutory MRP or stock on food and services. Original price and selling price should remain available wherever applicable.

Do not create separate forms for every subcategory.

59. Changing listing business type

Block conversion between Product, Food and Service.

Allow subcategory changes within the same business type.

For a different business type, create a new listing. Preserve existing orders, bookings and financial records.

60. Error messages and testing

Approved.

- Fix missing success, error and validation messages on listing actions.
- One focused automated test file is approved.
- Do not create unnecessary test files, seeders or factories.
- Perform actual HTTP/API and targeted browser testing.
- Verify database changes, authorization and business workflows.
- Clearly report completed, deferred and untested functionality.

General implementation instructions

- Products, Food and Services are managed exclusively through the Seller Panel.
- Admin can only view listings through Vendor Details.
- Follow all previously approved requirements.
- Reuse existing functionality.
- Avoid unnecessary columns, tables, files, packages and abstraction layers.
- Preserve existing business data.
- Check dependencies before removing obsolete functionality.
- Ask before introducing additional business decisions.
- Minimize token consumption.
- Do not implement unrelated future requirements prematurely.

The subscription validation and listing activation workflow will be discussed separately. Do not redesign that functionality until further instructions are provided.

#### Questions before steps C–E (asked 12-12-2026)

| # | Point | Question (recommendation) | Decision |
|---|-------|---------------------------|----------|
| 61 | 49 | Default commission: today each super category points to a default commission slab (used when a store has no own slab), and shared slabs can be limited to a super category. After removing super categories: (A) one marketplace-wide default slab; (B) shared slabs limited by business type, with a default per business type; (C) a default slab per marketplace category (1 new column on categories). Recommended: B (the existing `super_category_id` on slabs becomes `business_type`) | — |
| 62 | 49 | Super-category minimum order: copy it onto each store that has no minimum of its own (behaviour unchanged), then drop it? Recommended: yes | — |
| 63 | 49 | Unused super-category settings (icon, colour, image, display mode, delivery type, prescription, subscription flag, handler): drop them. Customer filters that use super categories (store directory tabs, offers, nearby places, admin reports) filter by business type (Product / Food / Service) instead. OK? | — |
| 64 | 49 | Existing categories under the "Both" super category: which business type? Recommended: Product (admin can change it while no listings depend on it) | — |
| 65 | 45 | Besides name, address, contact, logo, cover and active: these are on the seller today and differ by location — slug, description, city/pincode/map location, opening hours and holidays, delivery area (pincodes/radius), delivery or pickup, delivery fee, minimum order, preparation time, open/closed switch, return policy. Move them to the store too? Recommended: yes. GSTIN, KYC, bank, subscription, wallet stay on the account | — |
| 66 | 45 | Reviews, ratings, favourites and store coupons move to the store (each store has its own)? Recommended: yes | — |
| 67 | 57 | One checkout for several stores: with pay-on-delivery each store's order is placed as now. With online payment, one payment must cover several orders — needs one link (e.g. `orders.payment_id` instead of one order per payment). Options: (A) one online payment for the whole checkout; (B) online payment only when the cart has one store; (C) pay-on-delivery only for multi-store carts. Recommended: A | — |
| 68 | 57 | Coupons in a multi-store cart: a store coupon applies only to that store's group; one coupon per store. OK? | — |
| 69 | 57 | Minimum order: checked per store group (a store below its minimum blocks checkout and says which store). OK? | — |
| 70 | 34 | Store slug/URL: existing store URLs stay as they are (first store keeps the seller's slug). OK? | — |

#### Answers to #61–#70 (owner, 12-12-2026)

61. Default commission — Option B

Maintain separate default commission rates for each business type.

Example:

- Product: 10%
- Food: 15%
- Service: 5%

These percentages are examples only. Admin can configure them.

Keep marketplace category and vendor-specific commission overrides according to previously approved requirements. Subscription-only sellers must have zero commission.

62. Minimum order migration

Approved. Copy the existing super-category minimum order amount to stores that do not already have their own minimum order amount. Preserve existing store-specific values.

63. Super-category settings

Approved. Remove obsolete super-category settings after checking dependencies. Update customer website and report filters to use Product, Food and Service.

64. Remove Both business type

Completely remove the old Both classification.

Maintain only three business types:

- Product.
- Food.
- Service.

Keep their fields, forms, functionality and business workflows separate to avoid mixing them.

Do not blindly assign all existing Both categories to Product. Inspect existing categories and listings and assign the appropriate business type. Ask before migrating ambiguous categories.

65. Store information

Approved. Each store can have its own:

- Unique slug.
- Description.
- Location.
- Opening hours.
- Holidays.
- Delivery area.
- Delivery/pickup options.
- Delivery fee.
- Minimum order.
- Preparation time.
- Open/closed status.
- Return policy.

Display only applicable fields according to the store's business types.

GSTIN, KYC, bank details, subscription and existing wallet remain at seller-account level.

Reuse existing fields wherever possible.

66. Reviews, ratings, favourites and coupons

Approved. These should belong to individual stores rather than the seller account.

Preserve existing product and service reviews wherever applicable.

67. Multi-store online payment — Option A

Allow one online payment for the entire multi-store checkout.

Example:

- Mobile store: ₹1,000.
- Restaurant: ₹500.
- Total customer payment: ₹1,500.

Generate separate store-wise orders linked to the common payment.

Maintain separate order amounts, commissions, vendor earnings, refunds and settlements.

One additional linking field is approved if necessary. Prevent duplicate payments and financial records.

68. Store coupons

Approved. A store coupon applies only to that store's items.

Allow one applicable coupon per store.

Example: A customer purchasing from three stores can apply three coupons, one for each store.

69. Minimum order validation

Approved. Validate minimum order amounts separately for each store.

Example: If Shree Restaurant requires a ₹200 minimum order and the customer adds ₹150 worth of items, display:

"Add ₹50 more from Shree Restaurant to meet the minimum order requirement."

Other stores' order amounts cannot satisfy this requirement.

70. Store URLs

Approved. Preserve the existing seller URL for the first store. Each additional store must have its own unique customer-facing URL.

Example:

One seller account manages three stores:

- Shree Mobile: example.com/store/shree-mobile
- Shree Restaurant: example.com/store/shree-restaurant
- Shree Mobile Repairing: example.com/store/shree-mobile-repairing

URL rules:

- Automatically generate the store slug from the store name.
- Maintain only one unique slug per store.
- If a duplicate slug exists, append the numeric store ID.

Example:

- example.com/store/shree-mobile

- example.com/store/shree-mobile-105

- Do not require sellers to enter slugs manually.

- Preserve the first store's existing URL.

- Use numeric IDs internally for database relationships.

- Do not create unnecessary additional slug columns.

- Do not automatically change existing URLs when a store name changes.

- Inspect and reuse existing Laravel routes wherever possible.

The above URLs are examples. Follow the existing project's URL structure.

General instructions

- Follow all previously approved requirements.
- Reuse existing code and database structures.
- Avoid unnecessary fields, tables, files and modules.
- Preserve existing business and financial data.
- Check dependencies before removing obsolete functionality.
- Maintain backend authorization and validation.
- Perform actual functional testing.
- Clearly report completed, pending and untested functionality.
- Minimize token consumption.

The subscription validation and listing activation problem will be discussed separately. Do not redesign that functionality until further instructions are provided.

#### Found while implementing (not yet fixed)

| # | Item | Current implementation | Decision |
|---|------|------------------------|----------|
| 19 | Messages from table row actions and imports are not shown | A blocked delete (e.g. a category with subcategories) or a failed import is correctly refused, but its error message never appears — it is lost after the Livewire update. Affects every admin/seller list (super categories too), so it is a shared-component issue, not a category one | Resolved — the table shows the message (rechecked 12-12-2026: "This category still has 7 catalog items…") |
| 20 | Regression tests for rules 10–12 (resolved: covered by the category/subcategory smoke tests) | The three test files for the removed seller-category features were deleted. Proposed (needs approval): one focused test file for subcategory rules — form shows only the store's subcategories, a foreign/top-level id is refused, admin category change is blocked when the store has products, migrated items stay draft until re-filed | — |

### Batch 2 decisions — points 11–20 (owner's answers, 12-12-2026)

All 13 decisions are confirmed. Proceed according to the following:

1. Seller category — Point 12

Keep the existing single-category behaviour temporarily. Implement multiple stores and multiple categories together in Points 33–36. Avoid creating new dependencies on the temporary structure.

2. Dynamic attributes — Point 14

Admin manages attributes per subcategory through Marketplace Management → Dynamic Attributes.

Support Products, Food and Services.

The proposed three tables are approved if necessary. First inspect existing tables and reuse applicable functionality. Design attribute value storage to support all three business types.

3. Brand — Point 99

Brand must be an optional dropdown attribute for applicable subcategories. No separate brand management module or brand table is required. Preserve existing brand data through an approved migration before removing obsolete functionality.

4. Seller specifications — Option A

Keep the existing free-text specification box. Sellers can enter additional specifications apart from Admin-defined attributes. No additional specification tables.

5. Description

Add an optional short description field if an equivalent field does not exist. Keep the existing plain-text detailed description. Do not install a rich text editor package.

6. Product variations

Support Simple and Variable product types.

- Simple: Product-level price, stock and optional SKU.
- Variable: Variation-level price, stock and optional SKU.
- Reuse existing variant tables.
- Preserve existing variants and their functionality until sellers edit them.
- Maintain compatibility with existing carts and orders.
- Avoid conflicting price and stock values at product and variation levels.

7. Original price and selling price

- Original price is optional, except where legally required.
- Selling price is compulsory for physical products.
- Selling price cannot exceed original price when provided.
- Calculate discount percentage automatically.
- No separate discount percentage column.
- Preserve statutory MRP where applicable.
- Reuse existing pricing fields where appropriate, subject to the decimal conversion in Question 8.

8. Price storage — Decimal rupees

Follow Point 18. Change whole-paise storage to decimal rupees.

Example: Existing 49950 paise becomes 499.50 rupees.

- Use appropriate DECIMAL database columns, not FLOAT or DOUBLE.
- Inspect all dependent columns, models, controllers, APIs, calculations and integrations.
- Preserve existing monetary values and historical financial records.
- Update dependent cart, order, payment, commission and finance calculations.
- Convert to paise only where external payment gateways require it.
- Prevent double conversion and rounding errors.
- Present the migration approach and affected areas for approval before executing the conversion.
- Do not leave inconsistent monetary units between dependent modules.

9. SKU

SKU is optional. When provided, it must be unique across the same seller's products and variations. Different sellers can use the same SKU. Do not force SKU on food items or services.

10. Variation image

Allow one optional image per variation. Reuse an existing image field if available; otherwise, one additional image column is approved. Fall back to the main product image when no variation image exists.

11. Extra fields

Remove tags after checking dependencies and preserving existing data where necessary.

Keep the following fields unchanged until Point 27 is discussed:

- Purchase price.
- Maximum quantity per order.
- HSN.
- GST.
- Food type.
- Return policy.
- Unit.

12. Subcategory changes

When a seller changes the subcategory:

- Display applicable attributes for the new subcategory.
- Preserve compatible attribute values.
- Remove incompatible attribute values only after seller confirmation.
- Validate newly required attributes.
- Check variation dependencies before removing attributes.
- Do not silently delete variations or inventory.
- Preserve historical order records.

13. Customer product page and cart

Keep existing customer product pages and cart functionality working during this batch. Complete their full changes in their respective batches.

Verify that pricing, attributes, variations, stock validation, cart and orders continue working correctly.

General instructions

- Products, Food and Services are managed exclusively through the Seller Panel.
- Admin can only view listings through Vendor Details.
- Follow all previously approved requirements.
- Reuse existing code and database structures.
- Do not introduce unnecessary fields, tables, files, packages or abstraction layers.
- Preserve existing business data.
- Ask before introducing additional functionality.
- Perform actual functional testing, not merely seeder execution or syntax checks.
- Clearly report completed, deferred and untested functionality.
- Minimize token consumption.
- Do not implement unrelated future requirements prematurely.

### Decided

| # | Item | Decision (12-12-2026) |
|---|------|-----------------------|
| 1 | Banner `title` | Remove (12-12-2026) |
| 2 | Banner redirection | Keep |
| 3 | Banner display order | Keep |
| 4 | Banner active / inactive | Keep |
| 5 | Banner start/end scheduling | Remove |
| 6 | Banner CSV import | Remove |
| 7 | Separate mobile banner image | Add (desktop + mobile image) |
| 8 | Admin CSV product import | Remove. Products, food items and services are managed only in the Seller Panel (seller keeps its own CSV import and bulk repricing) |
| 9 | Admin approve/reject, bulk reprice, bulk withdraw | Remove all admin listing management (no add/edit/delete/active/bulk/import/pricing/inventory/availability, no approval workflow). Admin only views listings via Vendor Management → All Vendors → Vendor Details → Vendor Listings. Admin restrictions on inappropriate listings: to be discussed separately |
| 10 | Homepage sections | Keep all existing sections unchanged |
| 10a | Listings rejected under the old admin review | The seller can edit and publish them again (no data change) |
| 10b | Listings an admin already withdrew from sale (`is_stock_blocked`) | Stay blocked; the seller cannot lift it; no admin unblock until admin restrictions are discussed |
| 10c | Mobile banner image | Optional; phones fall back to the desktop image |
| 10d | Removing product/service photos | Allowed down to none (photos were already optional) |
| 12 | Product / Services / Both type step at registration | Keep it — **superseded by points 35 and 98** (Product / Food / Service per category); correction pending approval |
| 13 | One marketplace category per seller | Approved: `sellers.category_id` replaces the `category_seller` pivot — **superseded by points 33–34 and 98** (multiple stores, multiple categories per store); correction pending approval |
| 14 | Subcategories | Approved: two levels in the existing `categories` table, admin subcategory CRUD, names unique per parent |
| 15 | Seller-created categories | Approved: removed completely; products store only their admin subcategory |
| 16 | Existing products on a top-level category | Moved to Draft until the seller picks a subcategory |
| 17 | Category change for an existing seller | Admin only, and only while the store has no products or services — **superseded by point 98** (admin can add categories to stores with products; removal blocked only while listings depend on it); correction pending approval |
| 18 | Category fields | Keep image, sort order, active; `icon` column dropped |

### Multiple stores, seller account, KYC and store publishing — owner's requirements (12-12-2026, recorded as given)

Multivendor Marketplace — Multiple Stores, Seller Account, KYC and Store Publishing

I approve Option A as the preferred architecture for supporting multiple stores under one seller account.

Implement the following requirements in the existing project, subject to verification of existing database relationships and functionality.

1. Multiple Stores Architecture — Option A

- Each existing seller record should become a store record.
- Create a small centralized seller-account record to manage common seller information.
- One seller account must support multiple stores.
- Preserve existing store IDs and existing relationships wherever possible.
- Avoid unnecessarily migrating existing listings, products, cart items, orders, bookings, reviews and other dependent records.
- Do not rebuild the entire marketplace architecture.

The centralized seller account should manage common information such as:

- Seller name and contact details.
- Login credentials and authentication.
- Common KYC documents.
- GSTIN and applicable business identification details.
- Bank account details.
- Wallet.
- Payouts.

Subscription ownership must remain subject to our pending discussion. Do not permanently assume that one subscription covers all stores.

Before implementation, inspect the existing database, authentication system, seller relationships, APIs and dependencies.

If Option A creates any serious architectural, security or migration problems, explain them before proceeding.

2. Seller Registration

Keep seller registration common and simple.

- Do not ask the seller to select a business type during registration.
- Do not require marketplace category selection during registration.
- Do not automatically create a store during registration.
- After successful registration, allow the seller to access the Seller Panel.
- One seller account must use one login to manage all its stores.
- Do not require separate registration or login credentials for every store.

Remove unnecessary business-type and store-specific fields from seller registration after checking existing dependencies.

Preserve existing authentication functionality wherever possible.

3. Common Seller KYC

KYC functionality is already available in the Seller Panel.

Reuse the existing KYC module. Do not create another duplicate KYC module.

- Common KYC documents must belong to the seller account, not individual stores.
- The seller should submit common KYC documents only once.
- Common approved KYC should be applicable to all stores under that seller account.
- Before allowing the seller to add a store, verify that the required common KYC documents are submitted and approved.
- Do not allow sellers to bypass KYC requirements through direct URLs or API requests.

Display the appropriate message according to KYC status.

KYC Not Completed

"Complete your KYC verification to create your first store and start selling on our marketplace."

Provide a Complete KYC button that redirects to the existing KYC page.

KYC Under Review

"Your KYC documents are under review. You can create your store once your verification is approved."

KYC Rejected

"Your KYC verification requires attention. Please review the rejection reason and resubmit the required documents."

Provide an Update KYC button.

KYC Approved

Allow the seller to create stores.

Do not repeatedly request common KYC documents when the seller creates additional stores.

If any business type requires additional store-specific regulatory documents, discuss those requirements with me separately before implementing them.

4. Centralized Store Management Menu

Create one centralized Store Management menu in the Seller Panel.

Menu structure:

- Store Management
  - All Stores
  - Add Store

Do not create separate sidebar menus for Edit Store, View Store or Publish Store.

Provide these actions within the All Stores listing.

Reuse existing seller/store management functionality wherever possible.

5. Add Store

Business type must be selected at the time of adding a store, not during seller registration.

Supported business types:

1. Product
2. Food
3. Service

Each store must have its own business type.

For example, one seller account may manage:

- Store A — Product business.
- Store B — Food business.
- Store C — Service business.

Each store should manage its own applicable information, including:

- Store name.
- Store logo and images.
- Business type.
- Marketplace categories.
- Store address.
- Store-specific contact information, if required.
- Products, food items or service listings.
- Store status.
- Publish/Unpublish status.

Support multiple marketplace categories per store according to our previously approved requirements.

Show applicable categories and fields according to the selected business type.

Do not create unnecessary fields, tables, metadata or duplicate information.

Do not ask for common seller KYC, bank details or GSTIN again unless a separately approved business requirement requires it.

6. Multiple Store Management

The seller must be able to independently manage each store.

- Products must belong to their respective stores.
- Food items must belong to their respective stores.
- Services must belong to their respective stores.
- Orders and bookings must remain associated with the correct stores.
- Store-specific settings must not affect other stores unnecessarily.
- Preserve the previously approved multi-store cart functionality.
- Ensure correct seller and store ownership validation throughout the project.

Review existing Seller Panel modules and provide appropriate store selection or store filters wherever necessary.

Do not mix data belonging to different stores.

7. All Stores Listing

Provide the following columns in the Seller Panel All Stores page:

- Store name and logo.
- Business type.
- Categories.
- Total listings.
- Commission.
- Store status.
- Publish status.
- Actions.

Actions:

- View.
- Edit.
- Manage Listings.
- Publish/Unpublish.

Display the actual store information from the database.

Do not hardcode store information or commission values.

The Add Store button should remain disabled when the seller has not completed the required KYC verification.

Display the appropriate KYC message and redirect option.

8. Store View Page

The Store View page should display:

- Store details.
- Business type.
- Categories.
- Store address.
- Total listings.
- Minimum listings required for publishing.
- Remaining listings required.
- Applicable commission.
- Applicable subscription information, where relevant.
- Store status.
- Publish status.

Commission must be displayed as read-only information.

The seller must not be allowed to modify commission values.

9. Store-Level Publish/Unpublish

Move seller-controlled Publish/Unpublish functionality from individual products to the store level.

- Remove unnecessary individual product Publish/Unpublish buttons from the Seller Panel.
- Provide Publish/Unpublish functionality in Store Management.
- Newly created stores must remain unpublished by default.
- Sellers must be able to create stores and add listings without publishing the store.
- Unpublished stores and their listings must not appear on the customer-facing application or website.
- Publishing a store should make its eligible listings visible to customers.
- Unpublishing a store must hide the store and its listings without deleting any data.
- Existing orders, bookings, payments and order history must remain unaffected.

Do not remove necessary product availability, stock status, admin approval, rejection, moderation or other essential listing controls.

Check all dependencies before removing existing individual product publishing functionality.

Fix the existing Publish/Unpublish functionality properly instead of only changing its button or UI.

10. Minimum Listings Required to Publish

Add a new configurable setting in the existing Admin Panel Settings section.

Setting name:

Minimum Listings Required to Publish Store

The admin must be able to configure the required number, for example:

- 5 listings.
- 10 listings.
- 20 listings.

Do not hardcode the value.

Reuse the existing settings table and settings functionality.

Apply the minimum requirement independently to each store.

For Product stores, count eligible products.

For Food stores, count eligible food items.

For Service stores, count eligible service listings.

Inspect the existing database structure before implementing the counting mechanism.

Do not count:

- Deleted listings.
- Incomplete listings.
- Rejected listings.
- Listings belonging to other stores.

Do not require individual product publishing before counting products because seller publishing is now managed at the store level.

Use one common configurable minimum for now. If separate minimum settings for Product, Food and Service are necessary, discuss this with me before implementation.

11. Publish Button Activation

The Publish Store button must remain disabled until the minimum listing requirement is fulfilled.

Display the current listing count and required listing count.

Example:

Required listings: 10

Current listings: 6

Remaining listings: 4

Display a professionally designed message with an information icon and progress indicator.

For Product stores:

"Add 4 more products to unlock publishing and make your store available to customers."

For Food stores:

"Add 4 more food items to unlock publishing and make your store available to customers."

For Service stores:

"Add 4 more services to unlock publishing and make your store available to customers."

The remaining count and message must update dynamically.

Provide an Add Product, Add Food Item or Add Service button according to the store business type.

Once the minimum requirement is fulfilled, enable the Publish Store button.

Display:

"Your store meets the minimum listing requirements and is ready to publish."

Validate the minimum listing requirement on the backend as well.

Do not rely only on disabling the frontend button.

12. Subscription Validation During Publishing

Do not force sellers to purchase a subscription during:

- Seller registration.
- KYC submission.
- Store creation.
- Product creation.
- Food item creation.
- Service creation.

Subscription validation must occur when the seller attempts to publish a store.

When the seller clicks Publish Store:

1. Verify seller ownership.
2. Verify common KYC approval.
3. Verify the minimum listing requirement.
4. Check applicable admin restrictions.
5. Check the applicable marketplace revenue model.
6. Check whether a subscription is required.
7. If a required subscription is not active, display the available applicable subscription plans.
8. Allow the seller to complete the subscription purchase.
9. Verify successful payment and subscription activation on the backend.
10. Publish the store only after all applicable requirements are satisfied.

If an applicable active subscription already exists, do not unnecessarily request another subscription purchase.

If the marketplace operates on a commission-only model, do not force the seller to purchase a subscription.

If payment fails, is cancelled or remains pending, do not publish the store.

The following subscription-related decisions are still pending:

- Subscription per seller or per store.
- Subscription-only revenue model.
- Commission-only revenue model.
- Combined subscription and commission revenue model.
- Subscription expiry behaviour.
- Subscription renewal behaviour.
- Grace period, if applicable.

Do not independently finalize these pending decisions.

13. Store Commission Management

Commission must be controlled exclusively by the Admin Panel.

- Display a Commission column in the Seller Panel All Stores listing.
- Display applicable commission on the Store View page.
- Commission must be read-only for sellers.
- Do not provide an editable commission field in Add Store or Edit Store.
- Retrieve the actual applicable commission from the backend.
- Do not hardcode commission values.
- Prevent commission modification through unauthorized API requests.
- Reuse the existing commission management functionality.

If different stores under the same seller have different applicable commissions, display the correct commission for each store.

If commission assignment or calculation rules conflict with existing requirements, ask me before modifying them.

14. Admin Panel Changes

Update the existing Admin Panel to support the approved multiple-store architecture.

The admin should be able to:

- View seller accounts.
- View common seller KYC documents.
- Approve or reject seller KYC.
- View all stores belonging to a seller account.
- View store business types and categories.
- Manage applicable store commissions.
- Configure the minimum listings required for publishing.
- View store publishing status.
- Manage existing store approval, suspension and moderation functionality.
- View store-specific orders, bookings and other applicable information.

Reuse existing Admin Panel modules wherever possible.

Do not create duplicate modules unnecessarily.

15. Customer App and Website Changes

Review the existing customer-facing application and website.

Ensure that:

- Only eligible published stores are visible.
- Listings belonging to unpublished stores are not visible.
- Store categories and business types work correctly.
- Store details display correctly.
- Product, Food and Service listings are associated with their correct stores.
- Multi-store cart functionality continues to work.
- Orders and bookings are associated with the correct stores.
- Unpublished store listings cannot be purchased through old URLs or direct API requests.
- Existing customer orders and booking history remain accessible.

Check actual frontend visibility, not just database status values.

16. Database Migration and Existing Data

Before changing the architecture:

- Review existing database tables and relationships.
- Identify every module currently dependent on seller IDs.
- Preserve existing seller/store IDs wherever possible.
- Preserve existing products, orders, bookings, reviews and cart relationships.
- Preserve existing authentication access.
- Migrate existing common seller information to the new seller-account structure safely.
- Avoid duplicate KYC documents, wallet balances, bank details and payout records.
- Verify financial data integrity.
- Prepare safe migrations and rollback procedures.

Do not use destructive migration commands such as migrate:fresh on existing project data.

Do not delete existing records without my approval.

17. General Development Rules

- Keep the implementation simple and practical.
- Reuse existing Laravel functionality.
- Prefer numeric IDs.
- Avoid unnecessary tables and columns.
- Avoid unnecessary slug fields, UUIDs, metadata and SEO fields.
- Avoid unnecessary packages, repositories, services and abstraction layers.
- Modify existing functionality instead of creating duplicate implementations.
- Check dependencies before removing obsolete functionality.
- Maintain proper authentication, authorization and seller ownership validation.
- Preserve previously approved marketplace requirements.

18. Functional Testing

After implementing these changes, test the complete workflow across the Customer App/Website, Seller Panel and Admin Panel.

Test at least the following:

1. Seller registration without business type.
2. Seller login.
3. KYC submission.
4. KYC approval and rejection.
5. Add Store restrictions before KYC approval.
6. Store creation after KYC approval.
7. Multiple stores under one seller account.
8. Different business types under the same seller account.
9. Multiple categories per store.
10. Store View and Edit functionality.
11. Product, Food and Service listing creation.
12. Independent listing counts for each store.
13. Admin minimum listing settings.
14. Disabled Publish button below the required count.
15. Dynamic remaining listing messages.
16. Enabled Publish button after fulfilling the requirement.
17. Subscription validation according to approved rules.
18. Successful, failed and pending subscription payment handling.
19. Store publishing and unpublishing.
20. Actual customer frontend listing visibility.
21. Commission display and read-only restrictions.
22. Multi-store cart.
23. Correct order and booking relationships.
24. Seller ownership and API security.
25. Existing data and functionality after migration.

Do not declare a module completed only because its code has been written.

Perform actual functional testing wherever the environment permits.

Provide a testing report showing Passed, Failed, Pending and Not Tested modules, with reasons and evidence.

Fix incomplete workflows and retest them.

19. Before Starting Implementation

First review the existing code and provide:

- Confirmation that Option A is technically suitable.
- Existing tables that require modification.
- New tables that are genuinely required.
- Existing modules affected by the architecture change.
- Migration strategy for existing sellers.
- Authentication changes required.
- Any conflicts with previously approved requirements.
- Any questions requiring my decision.

Do not make independent decisions regarding unresolved business rules.

Ask all necessary questions together before starting implementation.

### Multiple stores — answers taken (owner: "Go for pending points … complete pending points", 12-12-2026 18:39–18:40)

The owner asked to proceed; the recommended answers to questions 1–7 and 10–13 are used. Question 9 (revenue models) and question 8 (Razorpay) stay open.

| # | Question | Answer used |
|---|----------|-------------|
| 1 | Stores live today | Marked Published |
| 2 | Hiding one listing after per-listing Publish is removed | Available / Unavailable switch on every listing; listings unpublished today become Unavailable |
| 3 | Minimum listings | Admin setting, default 5; a product with variations counts as 1; out-of-stock / unavailable listings count |
| 4 | Store drops below the minimum later | Stays published; the minimum is checked when publishing |
| 5 | Subscription at publish | Today's rule: if admin offers active plans, the store needs its own running plan; subscriptions stay per store |
| 6 | FSSAI | Optional field on Food stores; no new documents |
| 7 | Store phone and email | Per store, prefilled from the account |
| 10 | Menus without a feature | Not shown |
| 11 | Admin catalogue actions | View, and Deactivate / Reactivate with a reason the vendor sees; no admin editing |
| 12 | Admin Add Vendor | Name, mobile, email, password (hashed); no invitation or OTP for now |
| 13 | Brands | The "Brand" dropdown attribute per subcategory; no brand table |
| — | Money records | Each store keeps its own ledger, wallet balance, settlements and payouts (store-wise, #57); the seller account holds login, KYC documents, GSTIN and the one bank account; the wallet page shows every store and the total |
| — | Store categories | `sellers.category_id` stays the store's main marketplace category (it fixes the business type); further permitted categories of the same business type in one pivot table `seller_categories` |

## Implemented

### Rules 9–12 — categories and subcategories (12-12-2026)

- **Database** (new migrations, `2026_12_13_1000*`): `sellers.category_id` added and back-filled from the pivot (subcategory links count as their parent; several → the one with most items), pivot dropped; items not under a subcategory of their store's category set to Draft (rejected stay rejected); `items.seller_category_id` and `seller_categories` dropped; `categories.icon` dropped.
- **Admin › Categories**: one form for categories and subcategories (Parent select lists marketplace categories only). Guards: two levels only; unique name per level; a category with subcategories, sellers or products cannot become a subcategory or change super category; a subcategory with products keeps its parent; delete refused while anything uses it. Category image can now be removed (file deleted).
- **Admin › Sellers › Marketplace category**: new screen to change a store's category; refused while the store has products/services; recorded in the account history.
- **Registration**: offers only active marketplace (top-level) categories; stored on `sellers.category_id`.
- **Seller panel**: Product/Service categories screens, routes, menus, imports and the seller's own category form removed. Add/Edit product and service show only the subcategories of the store's category (no category or seller dropdown); the id is re-checked on save and again in `UpsertItemAction`. Imports use a `subcategory` column. Publishing (seller or admin) is refused until the item sits under a subcategory of its store's category.
- **Storefront**: store shelf grouped by subcategory; category pages and the services directory include their subcategories; booking questions set on a category apply to its subcategories; GST default falls back from subcategory to its category.

### Batch 1 — points 1–8 (12-12-2026)

- **Banners (6):** new migration `2026_12_13_200001` adds `mobile_image_path` and drops `title`, `starts_at`, `ends_at`. Form: desktop image (replace only), optional mobile image (replace / remove), link, display order, active. CSV import removed (export kept). Hero uses `<picture>`: phones get the mobile image, else the desktop image. Files of a replaced/removed/deleted banner are deleted.
- **Uploads (5):** shared `crud.image-field` partial (preview before upload, current image, Replace, Remove where allowed). Now removable: product/service photos (individually), store logo and cover, offer image, business logo, banner mobile image; files deleted on save. Previews added to the KYC upload modal and the customer return photo. **Not changed:** KYC documents stay replace-only (verification records; KYC rules to be discussed per point 62). Category images already complied.
- **Admin listings (8, decision 9):** removed admin Catalog menu and routes, approve/reject screen, bulk reprice, bulk withdraw/return, admin CSV product import, pending-review badge, and their actions (`PublishItemAction`, `RejectItemAction`, `BlockItemStockAction`, `BlockItemsStockAction`). The former list/detail screens are now read-only **Vendor Listings** at Vendor Details → `admin/sellers/{id}/listings` (and `/{itemId}`); a listing of another store is a 404. Sellers keep add, edit, delete, active/inactive, bulk reprice, CSV import, stock and availability.
- **Homepage (7):** unchanged.
- **Tests:** admin catalog list/moderation test files deleted (feature removed); fixtures publish through the seller's own publish action; banner, photo, offer image, storefront and rejected-listing tests updated. Smoke suite: 1078 passed.

### Batch 2 — points 11–20 (12-12-2026)

- **Points 11–12:** unchanged (single seller category kept until points 33–36). Deleting a subcategory is also refused while it has attributes.
- **Dynamic attributes (14, 16, 49):** new tables `attributes` (subcategory, name, input type, required, used for variations, sort order), `attribute_options`, `item_attribute_values` (migration `2026_12_13_300001`). Admin › Catalog › **Dynamic Attributes**: list, create, edit, delete. Input types text, number, textarea, dropdown, multiple selection, yes/no; options one per line. Guards: name unique per subcategory; an attribute in use keeps its subcategory and input type; an option in use cannot be removed; a variation attribute used by variations stays one; delete refused while any listing uses it. Only a dropdown can be "used for variations".
- **Seller forms:** product and service forms show the chosen subcategory's attributes (loaded when the subcategory is picked), validated on the form and again in `SaveItemAttributeValuesAction` against the listing's own subcategory; other posted values are ignored. Changing the subcategory keeps compatible values; values that no longer apply are removed only after the seller ticks a confirmation. The free-text specifications box stays as "Other specifications".
- **Brand (99):** no brand table or module; the admin adds an optional "Brand" dropdown attribute where needed. There was no existing brand data to migrate.
- **Short description (15):** new nullable `items.short_description` (255), on product and service forms. Detailed description stays plain text.
- **Simple / Variable (17, 19):** new `items.product_type` (default `simple`; migration `2026_12_13_300002`). Simple: own original price, selling price, stock, SKU. Variable: variations only — each is a row of the existing variant structure (`parent_item_id`) holding one option of every variation attribute (stored in `item_attribute_values`), its own original price, selling price, stock, SKU and optional image; duplicate combinations refused. Variations are entered on the Add screen and managed in the Variations card on Edit. The product row's own price is kept at its cheapest variation (for listing/sorting) and its own stock at 0, so only variations sell; a variable product cannot be published without a variation. Changing type or subcategory is refused while variations would be affected (nothing is deleted silently). Existing size/pack variants of simple products keep working ("Older sizes or packs") until the seller removes them; CSV import cannot change a variable product.
- **Original price (18):** products and variations use the existing `compare_at_price_paise`; selling price may not exceed it (form and backend); discount % is calculated (`Item::discountPercent()`), not stored. Statutory MRP is not enforced for any category yet.
- **SKU (18):** optional; unique within the same seller's products and variations (forms, variation card and backend). Services have no SKU field. Not a database index (existing duplicates would block it).
- **Variation image (20):** one optional image per variation in the existing `items.image_path` of the variation row, with preview, replace and remove; the customer side falls back to the product image.
- **Tags (decision 11):** removed from the form, import, export and storefront search; `TagList` deleted. The `items.tags` column and its data are kept — dropping it needs approval.
- **Shared form kit:** `Field::live()` for fields that show or hide others.
- **Tests:** smoke suite 1078 passed (tag tests changed to name search; the add-screen variants test now covers a variable product). Browser-tested: admin attribute CRUD and guards; seller simple product (specs, required spec, MRP rule, duplicate SKU); variable product create (no variation, duplicate combination, success); variations card (duplicate, SKU, price above original, image upload/preview/remove with file deleted); type and subcategory change guards; legacy product with older variant; customer product page and cart with a variation.
- **Not done / untested:** customer page does not yet show attribute values (point 24); admin vendor listing detail does not yet show variations/attributes (point 23); service form attributes not browser-tested (no service store in the test data); importing products does not check required attributes; price conversion to decimal rupees (#42).

### Step A — price conversion to decimal rupees (#42, 12-12-2026)

- **Migration** `2026_12_14_100001_convert_money_columns_to_decimal_rupees`: 43 money columns in 18 tables become `DECIMAL(12,2)` rupees, copied with an exact division (49950 → 499.50) and renamed without `_paise` (`items.price_paise` → `selling_price`, `compare_at_price_paise` → `original_price`, `purchase_price_paise` → `purchase_price`, `refund_requests.approved_paise` → `approved_amount`, others drop the suffix: `orders.grand_total`, `order_lines.line_total`, `payments.amount`, `seller_ledger_entries.amount`, …). `down()` converts back. **Take a database backup before `php artisan migrate` on a live database.**
- **Code:** arithmetic stays exact through the existing `Money` value object (integer paise in memory, never floats). `App\Models\Concerns\StoresRupees` is the single conversion point: each model maps its paise attribute names to its rupee columns (`Money::fromDecimal()` / `toDecimal()`, exact string conversion). Queries, sorting, sums and raw SQL use the rupee columns; report sums are summed in rupees and converted once. The payment gateway still receives paise (`toPaise()`).
- **Verified:** test database backed up first (`/home/claude/tools/pre-price-conversion.sql`, local only); every converted value compared with the backup (0 differences); full order on MariaDB (cart → checkout → accept → deliver): order, lines, commission and ledger stored in rupees and shown correctly to customer, seller and admin; invoice PDF; reports, earnings, wallet, coupons, plans, settlements, listings with price sorting; plan saved at ₹999.50. Smoke suite 1078 passed.
- **Not changed:** `config/seller.php` `withdrawal_min_paise` (a setting, not stored money). Online payment settlement not run in the browser (offline driver only).

### Step B — listing deletion and list messages (#43, #60, 12-12-2026)

- **Delete (#43):** sellers have a Delete row action on Products and Services lists (food items are products). `DeleteOwnListingAction` deletes only a listing (with its variations/packages) that was never ordered, booked or reviewed; it removes it from every cart and deletes its photo files when no other listing uses them. Otherwise the list says it cannot be deleted and to unpublish it (existing deactivation). Orders, bookings and financial records are untouched.
- **Messages (#19/#60):** row, bulk and import actions on every list now show their success/error message above the table at once (`DataTable::$notice`), instead of losing it or showing it on a later page.
- **SKU check** is now case-insensitive on every database.
- **Test file (#60):** `tests/Smoke/ListingLifecycleSmokeTest.php` — delete with cart lines and photos, blocked delete message, required/removed attribute values, SKU uniqueness, decimal rupee storage. Smoke suite 1082 passed. Browser: blocked delete (ordered variable product) and allowed delete on MariaDB; admin attribute delete message now visible.

### Service pricing, Online location and booking proposals (#54–#56, points 40–42, 12-12-2026)

- **Migration** `2026_12_14_200001`: `items.price_type` (fixed / starting_from / quotation; existing services keep "starting from"), `items.serves_online`, `bookings.proposed_starts_at`, `bookings.proposed_price`.
- **Service form:** Pricing select (Fixed price / Starting from / Request quotation) — price fields hidden for quotation; "Where the service is done" select (my shop / customer's location / both / online) — visit fee shown only when visiting the customer. Backend checks the same.
- **Customer:** prices show as "₹X", "From ₹X" or "Price on quotation"; a quotation service shows "Request quotation"; Online bookings ask for no address.
- **Proposals:** new booking status *Awaiting customer reply*. On a booking not yet confirmed the provider can send another time, a revised price or both (for quotation services the quoted price is required and plain Confirm is not offered). The customer accepts (new time/price applied, total recalculated, booking confirmed) or declines (booking cancelled). The slot stays held meanwhile; existing slot booking and reschedule requests unchanged.
- **Tested (MariaDB, browser):** service seller registered/KYC/approved; quotation service (customer location) and fixed online service created; quotation booking → seller quote (empty price refused) → customer accepted → confirmed at ₹1,499 + ₹49 visit fee; online booking without address → seller proposed new time + price → customer declined → cancelled. Smoke suite passes.


### Step C — business types replace super categories (#49, #61–#64, 12-12-2026)

- Migration `2026_12_14_300001`: `categories.business_type` (marketplace categories only; subcategories inherit) and `commission_slabs.business_type`. Each existing marketplace category got its type from its old super category and its listings; **a category it could not decide is left without a type and the admin must set it** (none on the test DB). Super-category min order copied to stores without one (#62). Super categories table, columns, admin screens, settings card and menu removed (#63). "Both" removed (#64).
- Admin: business type on the category form, list, filter and import; changing the type of a category in use is refused. Commission slabs can be the shared default for one business type (#61): store override → business-type default → shared default. Seller list and reports filter by business type.
- Seller registration picks Product, Food or Service, then a marketplace category of that type; a type with no live category is not offered. Food stores get the Veg/Non-veg/Egg field.
- Customer: categories page, home tiles, offers and nearby filters use Product / Food / Service.
- Fixes found on the way: offers business-type filter never applied; item page selected old paise columns; a service under a switched-off marketplace category is no longer bookable. A store whose category has no type keeps listing products, as before.
- Tests: smoke suite 1067 passed, 0 failed. 10 tests for stores selling several types are skipped until multiple stores (#45) is built. Checked on MariaDB: Food category, Food default 15% slab, Food seller registration → approval → item → order (commission 15%), all admin/seller/customer pages 200.

### Food form, three listing forms and business-type lock (#51, #58, #59, 12-12-2026)

- Migration `2026_12_15_100001`: one `items.prep_minutes` column (#51).
- Food stores use the item form as the **Food form**: Portions (one portion, or several such as Half / Full each with its own price), Original price (no MRP wording), Available switch instead of a stock count, optional preparation time (1–240 min), Veg / Non-veg / Egg. No SKU or stock anywhere, including the portions card and the import file. Product form unchanged; Service form unchanged (#58).
- Backend refuses fields that do not belong: SKU or stock count on food, preparation time on products and services — on the form, in `UpsertItemAction`, `SaveItemVariantAction` and the import.
- #59: a listing cannot move to a subcategory of another business type, nor change between product and service; another subcategory of the same type is allowed.
- Customer item page shows "Ready in about N min" when the item has a preparation time.
- Fixed: the store review screen loaded the store category twice with too few columns.
- Tests: 3 tests added to `ItemExtraFieldsSmokeTest`; smoke suite 1070 passed. Browser (MariaDB): food item with prep time saved with no SKU/stock; preparation time over 240 refused with its message; admin added a "Portion" variation attribute (Half, Full) to North Indian; food item with Half ₹180 / Full ₹320 created, portions card shows no SKU/Qty; customer saw "Ready in about 30 min" and added Full to the basket.

### Multi-store checkout and per-store minimum (#57, #68, #69, 12-12-2026)

- The basket already held one cart per store; checkout now takes **all store baskets at once**: one page, one address, a fulfilment choice per store, each store's own items, delivery fee, coupon (#68 — one per store, already per cart) and total, plus the grand total. "Place N orders" creates **one order per store** in one transaction — if any store refuses (closed, sold out, below its minimum, address outside its area), nothing is placed and the message names the store. A second click finds the baskets empty, so nothing is ordered twice. Services stay separate as bookings.
- #69 message everywhere (basket, checkout, order refusal): "Add ₹X more from <store> to meet the minimum order requirement." Other stores' items never count.
- Basket page: one "Proceed to Checkout" button, enabled when every store's basket is ready.
- **#67 (one online payment for several store orders) is not built yet:** checkout has no online payment today (payment is offline — each order goes straight to its store). It needs the online payment flow switched on first; see the open question.
- Tests: checkout tests updated; 2 added (two stores → two orders with their own delivery fees; one store under its minimum blocks the whole checkout). Smoke suite 1072 passed. Browser (MariaDB): basket with Old Electro Store + Shree Restaurant → "2 stores, one checkout" → 2 orders placed (commission 10% and 15% respectively), baskets emptied; Shree minimum ₹500 → "Add ₹140.00 more from Shree Restaurant…" and checkout disabled.

### Common price display and listing actions (points 52–57, 12-12-2026)

- `App\Support\PriceTag` + partial `customer::catalog.price-tag`: one price display for products, food and services on the category listing, home page, store page, related items and the service page — selling price, original price struck through and "N% OFF" only for a genuine discount (from the same option's own two prices), "From" for a choice of options or a starting-price service, "Request Quote" for a quotation service (no ₹0). Discount is calculated, never stored, rounded down everywhere.
- Point 53 actions: products and food → Add to Cart / View details; fixed or starting-price service → Book Now; quotation service → Request Quote. Service cards open the service page, not the product page.
- Food shows "Available" instead of "In stock" on the item page and in the basket. Item detail page already updates price and discount with the chosen variation.
- Tests: 2 added to `CustomerCatalogSmokeTest`. Browser (MariaDB): Veg Biryani card "₹220.00 ₹260.00 15% OFF" on category, home and store pages; Paneer Butter Masala "From ₹180.00"; Online Cleaning Consult "₹299.00 · Book Now"; Sofa Deep Clean "Request Quote".

### Admin catalogue, listing details and specifications (points 23–24, 69, 12-12-2026)

- Admin → Marketplace → **Catalogue → Products / Food Items / Services** (`modules/Admin/Catalogue`): every vendor's listings of that business type — image, listing, vendor, store, category, subcategory, price (same rules as the storefront: Request Quote, From, original struck through), status, availability; search, status / subcategory / availability filters, server-side paging. **Read-only** (point 8 / decision 9); View opens the existing listing detail. Deactivate / reactivate waits for question 11.
- Listing detail (point 23): business type, selling / original price and discount, food type, preparation time, stock, the subcategory's specifications, and a Variations / Portions / Packages table with each option's prices, SKU, stock or availability.
- Customer item page (point 24): Specifications tab now shows the subcategory's dynamic attributes (e.g. Brand Samsung, Processor, Battery, Features, Dual SIM) and the preparation time for food.
- Tests: 1 added to `ItemExtraFieldsSmokeTest`, 3 routes added to `AdminPanelSmokeTest`; smoke suite passes. Browser (MariaDB): the three catalogue screens list only their own type; Galaxy shows 4 variations, Paneer Butter Masala 2 portions; customer specifications show the attributes.

### Admin dashboard with real figures (point 60, 12-12-2026)

- `DashboardRepository` + rebuilt dashboard: vendors (total, active, pending, suspended), stores (total, active), catalogue (products, food items, services, active, inactive listings), orders and bookings in the period (product orders, food orders, bookings, pending, completed, cancelled), subscriptions (active, expired, expiring in 7 days, revenue) and money in the period (gross sales, commission, subscription revenue, platform revenue = commission + subscriptions, pending and completed settlements, refunds). Gross sales and platform revenue are shown apart.
- Period: Today / This week / This month / Custom range (IST), validated with field messages. No charts, no typed-in values; the duplicate "Sellers by status" card removed.
- Browser (MariaDB): 4 stores, 3 vendors; 5 products, 3 food items, 2 services; gross ₹16,000.00, commission ₹1,600.00, platform ₹1,600.00 — matches the database. Test added to `AdminPanelSmokeTest`; smoke suite 1076 passed.

### Vendor list and status decisions (points 61, 63, 12-12-2026)

- All vendors list: ID, store, owner, mobile, email, number of stores on the same account, marketplace category, city, subscription (running / none), status, KYC, documents, dates. Search by store, owner, mobile, email or city; filters for status, business type, marketplace category, subscription, KYC and registration date; server-side paging. No passwords or bank data shown.
- Row actions follow the status (CRUD kit `RowAction::visibleWhen`): Pending → Approve / Reject; Approved → Suspend; Suspended / Inactive / Rejected → Reactivate. Each opens the review screen with that decision's reason box already open; the reason is required and the transition is checked there (existing actions). The vendor sees the reason on its approval status screen (point 63, already in place). Revenue model column/filter waits for question 9.
- Test added to `AdminInactiveSellersSmokeTest`. Browser (MariaDB): Pending store shows Approve/Reject, approved stores show Suspend; Suspend opens "Confirm suspend" with the reason field.

### Admin sidebar regrouped (point 59, 12-12-2026)

- Groups as in point 59: Dashboard · Vendor Management (All Vendors, Pending Approvals = filtered list, Deactivated) · Marketplace Management (Categories, Dynamic Attributes, Booking questions) · Catalogue Management (Products, Food Items, Services) · Subscription Management (Subscription Plans, Vendor Subscriptions) · Commission Management (Commission Settings) · Order Management (All, Product Orders, Food Orders — filtered views of one list) · Finance Management (Settlements, Refunds, Vendor Earnings → Transactions, Withdrawals, Bank accounts) · Customer Management · Website Management (Banners, Pages, Header and Footer) · Reviews and Marketing (Reviews and Ratings, Store Coupons) · Reports · Settings (General, Notification, Tax, Pincodes, Review).
- Only screens that exist are listed. Not shown until built/approved: Add Vendor (question 12), Stores (multiple stores), Brands (question 13), Service Bookings, Expired Subscriptions, Category/Vendor commission sub-menus and Commission History (points 76–80), Customer Complaints, Vendor Support, Payment Settings, Admin Roles and Permissions, Homepage Content.
- Sidebar entries can carry route parameters, so filtered views need no extra routes or tables. Admin order list gained a Product / Food orders filter.
- Smoke suite 1077 passed. Browser: Food Orders lists only Shree Restaurant's orders; Pending Approvals lists only New Cloth Store.

### Categories and subcategories (points 66–68, 12-12-2026)

- Point 67: the category form asks for the business type only for a marketplace category; choosing a parent hides it, and a subcategory inherits the parent's type (the backend already stored none for subcategories). Point 66: name, business type, image (direct upload), display order, active; deletion stays blocked while stores, subcategories, listings or orders depend on it. Slug column left as is (rule 11).
- Point 68: dynamic attributes per subcategory already in place; brands are the "Brand" dropdown attribute until question 13 is answered.

### Multiple stores, seller account, KYC and store publishing (12-12-2026)

**Database** (migrations `2026_12_16_100001`–`100003`, backup `pre-stores.sql` taken first; rollback of 100001 tested): `seller_accounts` (one per user: GSTIN, KYC back-side waiver, account status / reason) · `sellers.seller_account_id`, `sellers.is_published` (stores live before → published) · `seller_documents` and `seller_bank_accounts` moved to the account (no duplicates; files untouched) · `seller_categories` (further categories of a store) · `business_settings.min_listings_to_publish` (default 5) · `seller_account_events.seller_account_id` (KYC / account events with no store). Draft listings with a subcategory became complete-but-unavailable listings.

**Seller**: registration = name, mobile, email, password, OTP → seller account only, panel opens. Account status screen with the four KYC messages and buttons (Complete KYC / under review / Update KYC / approved). Store Management → All Stores (store name and logo, business type, categories, listings, commission read-only, status with reason, publish status; View, Edit, Manage Listings, Publish) and Add Store (disabled until KYC approved; business type, main + further categories of that type, name, contact prefilled from account, order type, FSSAI for food, address; slug from name, store id added when taken). Store View: details, listings vs minimum with progress bar and the product / food item / service message, Add Product / Food Item / Service button, commission read-only, subscription line, Publish Store (disabled below minimum; backend checks ownership, KYC, admin status, minimum, plan) / Unpublish Store. One login switches between stores; every store screen works on the chosen store and checks it belongs to the account. Per-listing Publish removed; listings are available / unavailable; creating listings never asks for a plan.

**Admin**: Vendor Management → All Vendors (accounts: mobile, email, stores, categories, status, KYC; status-based actions), Add Vendor, Pending Approvals, Stores, Deactivated stores. Vendor review: account details, GSTIN, bank account, common KYC cards (verify / reject with reason), approve / reject / suspend / reactivate with reason, stores with type, categories, status and publish state, history. Business settings: Minimum Listings Required to Publish Store. Listing detail: Deactivate / Reactivate with a reason the vendor sees.

**Customers**: only approved stores of approved accounts that are published are listed; unpublished stores and their listings 404 and cannot be added to a cart or ordered; existing orders untouched.

**Not built / open**: questions 8–13 (online payment, revenue models, combined wallet, seller editing store categories, FSSAI required, legacy pending store); admin editing a store's further categories (only the main category has an admin screen today).

**Testing report** — smoke suite 1061 passed, 0 failed. Browser on MariaDB:
| # | Check | Result |
|---|-------|--------|
| 1 | Seller registration without business type | Passed — fields: owner, mobile, email, password; lands on account status |
| 2 | Seller login (saved session) | Passed |
| 3 | KYC submission (6 papers) | Passed |
| 4 | KYC rejection and approval | Passed — "requires attention" + Update KYC; re-upload; admin verified 6, approved |
| 5 | Add Store before approval | Passed — button disabled, /stores/create and store screens redirect |
| 6 | Store creation after approval | Passed |
| 7–9 | Two stores, Food + Product, product store with two categories | Passed — slugs multi-kitchen / multi-kitchen-6 |
| 10 | Store View / Edit | Passed (Edit opens store profile for that store) |
| 11 | Food listing creation per store | Passed |
| 12 | Independent listing counts | Passed — 2 vs 0 |
| 13 | Admin minimum setting | Passed — 5 → 2 |
| 14 | Publish disabled below minimum + backend refusal | Passed — forced call refused with the message |
| 15 | Dynamic remaining message | Passed — 2 → 1 → ready |
| 16 | Publish after minimum | Passed |
| 17 | Subscription at publish | Passed in tests (no plans offered on MariaDB) |
| 18 | Payment success / failure / pending | Not tested — online payment not built (question 8) |
| 19–20 | Publish / unpublish and real customer pages | Passed — store and item 200 when published, 404 after unpublish; unpublished second store 404 |
| 21 | Commission read-only | Passed — 15.00% food, 10.00% product shown, no field |
| 22–23 | Multi-store cart, order relations | Passed earlier today (#57) |
| 24 | Ownership | Passed in tests — another account's store 404, cannot be selected |
| 25 | Existing data | Passed — old stores still published and listed, 18 documents moved |

### Points 76–78, 98, 99 (implemented)

- **Point 99:** Marketplace Management menu = Marketplace Categories, Subcategories, Dynamic Attributes. Catalogue menu removed; admin sees listings at All Vendors → vendor → Vendor Listings (`admin.vendor.listings`), filtered by Products / Food items / Services, store, status, availability. Booking Questions moved under Settings.
- **Points 76–78:** `commission_slabs.category_id` (migration `2026_12_17_100001`). Order: store override → marketplace category commission → business-type default → platform default. Worked out per order line by the line's marketplace category. Admin store commission screen and seller store page show rate and source per category. Commission list filter "Category commission".
- **Point 98:** listings may be filed under subcategories of the store's main category or its further categories (`seller_categories`).
- Tests: 1062 smoke tests; browser-checked on MariaDB (Clothing 7% category slab shown for store 6).


## Consolidated confirmed requirements (pasted 12-12-2026, recorded as it is)

Multivendor Marketplace — Consolidated Confirmed Requirements

I have reviewed and confirmed the following requirements for the existing multivendor marketplace project.

Treat these as the approved business requirements. Do not change them based on assumptions. If any requirement conflicts with the existing code or database architecture, explain the conflict and propose a solution before making changes.

Important: This project is separate from Florex.

1. General Project Requirements

1. The marketplace supports multiple sellers.
2. One seller account can own multiple stores.
3. A seller can own stores with different business types.
4. Supported business types:
   - Product
   - Food
   - Service
5. Customers can add products from multiple stores to one cart and place a multi-store order.
6. Create separate store orders linked to the same customer transaction.
7. Support decimal pricing.
8. Reuse existing functionality wherever possible.
9. Avoid unnecessary database tables, columns, abstractions and duplicate functionality.
10. Preserve existing data, IDs and relationships.
11. Never use destructive migrations or "migrate:fresh" on the existing database.

2. Seller Account and Store Management

1. Seller registration must not ask for business type or category.

2. Registration must not automatically create a store.

3. One seller account can manage multiple stores.

4. The seller must have approved common KYC before creating a store.

5. Common KYC belongs to the seller account, not individual stores.

6. Reuse the existing Seller Panel KYC functionality.

7. Keep common seller information, such as GSTIN/business IDs and bank details, at seller-account level.

8. A seller can have multiple stores with different business types.

9. Seller Panel sidebar should contain:
   
   Store Management
   
   - All Stores
   - Add Store

10. Store viewing, editing, listing management and publishing actions should be accessible through All Stores. Avoid unnecessary separate sidebar entries.

11. Newly created stores must be unpublished by default.

3. Business Type, Category and Subcategory Selection

1. The seller selects a business type while creating a store.
2. After selecting the business type, display only categories belonging to that business type.
3. When the seller selects a category, display its corresponding subcategories.
4. Allow sellers to select multiple existing categories for the same store.
5. Display the respective subcategories under each selected category.
6. Admin alone creates and manages marketplace categories and subcategories.
7. Sellers can directly add or remove existing categories from their stores, provided they belong to the selected business type.
8. Sellers cannot create new marketplace categories or subcategories.
9. Category changes must not incorrectly invalidate existing listings or order history.

Example:

If the seller selects Food, show only Food categories. If the seller selects Vegetables, show the subcategories belonging to Vegetables. If the seller also selects Fruits, show the subcategories belonging to Fruits.

Do not display unrelated Product or Service categories.

4. Store Publishing Requirements

1. Newly created stores remain unpublished until publishing requirements are met.
2. Admin can configure the minimum number of eligible listings required to publish a store.
3. Check the minimum independently for each store.
4. The count must be appropriate to the store's business type:
   - Product store: products
   - Food store: food items
   - Service store: services
5. Admin can configure the required count, for example 5, 10 or 20.
6. Disable the Publish button until the minimum count is reached.
7. Display a dynamic message explaining how many more listings are needed.
8. Provide an appropriate action to add the required listing.
9. Once the minimum is reached, display that the store is ready to publish.
10. Enforce all publishing conditions on the backend/API as well as the frontend.
11. Publishing must check:
    - Seller KYC approval
    - Minimum eligible listing count
    - Admin restrictions or approval requirements already applicable
    - Store revenue model
    - Applicable subscription and payment status
12. Pending or failed payments must not allow publishing.
13. Unpublished stores and their listings must not be visible or accessible to customers through the website, APIs or old URLs.
14. Preserve existing orders, bookings and history when a store becomes unpublished.
15. Commission information must be visible in All Stores and Store View.
16. Sellers must not be able to modify commission through the frontend or API.

Suggested messages:

Before the minimum is reached:

"Add N more products/food items/services to unlock publishing and make your store available to customers."

After the minimum is reached:

"Your store meets the minimum listing requirements and is ready to publish."

5. KYC and Regulatory Documents

1. Common KYC is maintained at seller-account level.

2. Reuse existing KYC functionality.

3. If KYC is incomplete, show:
   
   "Complete your KYC verification to create your first store and start selling on our marketplace."
   
   Provide a Complete KYC action.

4. If KYC is under review, show:
   
   "Your KYC documents are under review. You can create your store once your verification is approved."

5. If KYC is rejected, show:
   
   "Your KYC verification requires attention. Please review the rejection reason and resubmit the required documents."
   
   Provide an Update KYC action.

6. Food-store FSSAI submission is optional in the marketplace workflow.

7. If the seller submits FSSAI details, the admin can review and approve or reject them.

8. FSSAI approval must not be a mandatory marketplace publishing condition.

9. Applicable legal licensing requirements remain the seller's responsibility.

6. Subscription and Revenue Models

1. Subscription is configured per store, not per seller account.

2. Admin must support these three revenue models:
   
   A. Subscription only
   
   - Seller pays a subscription.
   - Commission is 0%.
   
   B. Commission only
   
   - No subscription.
   - Commission is charged on eligible transactions.
   
   C. Subscription + Commission
   
   - Seller pays a subscription.
   - Commission is also charged.

3. Different stores belonging to the same seller can use different revenue models.

4. Subscription plans use months as their duration.

5. Subscription plans are category-linked.

6. One applicable subscription is purchased per store, not a separate subscription for every category.

7. Admin can assign, extend and cancel subscriptions.

8. Admin can record manual subscription payments.

9. Support both automatic and manual subscription renewal.

10. Sellers should be able to enable or disable automatic renewal.

11. Automatic renewal must use an authorized recurring payment arrangement through Razorpay.

12. Obtain the seller's consent before enabling automatic renewal.

13. Send a subscription expiry reminder 7 days before expiry.

14. Grace period after expiry is 3 days by default.

15. Admin should be able to configure the grace period.

16. After the grace period, automatically unpublish the store.

17. Existing orders and bookings must remain manageable and completable after unpublishing.

7. Payments and Multi-Store Orders

1. Razorpay online payment is required at the time of placing an order or booking.
2. Cash on Delivery is also supported. COD payment is collected after delivery.
3. For a multi-store cart, use one customer payment transaction and create separate store orders linked to that transaction.
4. Maintain the correct store-wise amounts, commissions, order records and settlement records.
5. ZooneOne (the marketplace platform) collects customer payments and subsequently pays sellers.
6. Keep the payment and settlement records traceable.
7. Support appropriate store-wise cancellations and refunds without incorrectly affecting other stores' orders.
8. Do not hardcode Razorpay credentials. Use secure environment/configuration variables. I will provide test credentials through the appropriate secure configuration.

8. Commission Calculation

1. Commission is calculated on the item price after discounts.
2. Exclude GST from the commission calculation.
3. Exclude delivery charges from the commission calculation.
4. Commission is earned only after:
   - Product/food order is delivered.
   - Service or booking is completed.
5. Commission must not be considered earned merely because an order is placed.
6. Commission rates are controlled by admin.
7. Sellers cannot change commission rates.

Commission calculation base:

Discounted item subtotal excluding GST and delivery charges.

9. Seller Wallets and Settlements

1. Maintain separate wallet balances for each store.
2. Maintain separate wallet transactions for each store.
3. Maintain separate settlements and payouts for each store.
4. A seller can use one common bank account at seller-account level.
5. A combined seller dashboard may show a read-only total across stores, but it must not combine the underlying store wallets.
6. A combined customer wallet is not required now. Defer it for later.
7. Settlements should happen weekly.
8. Minimum payout amount is ₹500.
9. Preserve proper transaction and settlement history.

10. Support Tickets

1. Customers can raise support tickets.
2. Sellers can raise support tickets.
3. Keep the ticket system simple.
4. Admin handles the tickets.
5. Avoid unnecessary advanced ticketing features.

11. General Settings and Admin

1. Currency is INR.
2. Timezone is IST.
3. Currency and timezone should remain fixed.
4. Only favicon and logo should be editable in branding settings.
5. One admin account is sufficient for now.
6. Do not build sub-admin accounts or an advanced permission system at this stage.
7. Admin manages categories and subcategories.
8. Admin manages store revenue models, commission and subscription plans.
9. Admin can review submitted FSSAI details.
10. Admin can manage store subscriptions, including manual payment records.

12. Exports and Reports

1. CSV export only.
2. Do not add a new package just for Excel or PDF exports.
3. Admin reports should cover:
   - Bookings
   - Refunds
   - Settlements
   - Category sales
   - Other agreed marketplace reports
4. Reports should support CSV export.

13. Booking Management

1. Admin can view bookings.
2. Admin can cancel bookings.
3. Cancellation reason is required.
4. Do not add booking reassignment functionality unless separately approved.

14. Existing Pending Stores

For legacy stores, an existing pending store should be approved automatically when its associated seller account is approved, according to the agreed legacy-store approval workflow.

However, do not automatically approve KYC merely because a store is approved. Keep seller KYC approval as a separate status.

15. Architecture Decision — Inspect Before Implementing

The preferred direction discussed is Option A, subject to verification against the actual code and database.

Preferred approach:

1. Reuse the existing seller/store structure if technically feasible.
2. Introduce only the necessary seller-account-level structure for information shared across multiple stores.
3. Preserve existing IDs and relationships wherever possible.
4. Avoid migrating every dependent table to a completely new stores architecture unless there is a strong technical reason.
5. Do not start implementation until you have inspected the existing architecture.
6. If Option A creates significant problems, explain them and propose an alternative before implementation.

Before changing anything, inspect:

- Database tables and columns
- Existing models and relationships
- Controllers and services
- Routes and APIs
- Seller Panel workflows
- Admin Panel workflows
- Customer App and Website workflows
- Existing order, cart, booking, payment, wallet and settlement logic
- Existing category and listing structure
- Existing KYC functionality

Prepare a clear list of affected files, tables, relationships and migration requirements.

Do not make destructive database changes. Provide safe migration and rollback plans.

16. Implementation and Testing Requirements

After the requirements and architecture are verified, implement the changes in a controlled manner.

Once all implementation is complete, perform comprehensive end-to-end testing across all three areas:

Customer App and Website

- Registration and login
- Store discovery and visibility
- Category and subcategory browsing
- Product/food/service listing visibility
- Multi-store cart
- Order and booking placement
- Razorpay payments
- COD
- Order history
- Cancellation and refund flows
- Support tickets

Seller Panel

- Seller registration and login
- KYC submission and approval status
- Multiple store creation and management
- Different business types for different stores
- Category and subcategory selection
- Product, food and service management
- Minimum listing requirements
- Store publishing and unpublishing
- FSSAI submission and admin review
- Subscription purchase, expiry and renewal
- Automatic and manual renewal
- Store-wise wallet balances
- Settlements and payout history
- Support tickets

Admin Panel

- Seller and KYC management
- Store management
- Category and subcategory management
- Minimum listing configuration
- Store publishing controls
- FSSAI review
- Revenue model configuration
- Commission configuration
- Subscription plan management
- Manual subscription payment records
- Orders and bookings
- Cancellation and refunds
- Store-wise settlements
- Support tickets
- Reports and CSV exports

Cross-Panel Integration

Verify that actions in one panel correctly update the other panels.

Examples:

- Admin approves seller KYC → seller can create a store.
- Seller creates a store → admin can view it.
- Seller adds categories → customer browsing reflects the correct categories.
- Seller publishes a store → customer can access it.
- Admin unpublishes a store → customer cannot access it.
- Customer places a multi-store order → correct separate store orders appear in Seller Panel and Admin Panel.
- Customer payment succeeds → correct payment and store-wise records are created.
- Delivery or booking completion → commission becomes eligible.
- Subscription expires → store is unpublished after the configured grace period.
- Refund or cancellation → all affected financial records are updated correctly.

Testing Report

Do not consider a feature complete just because its page, screen or button works.

Test actual database changes, API responses, authorization, validation, payment status, cross-panel synchronization and error handling.

Fix discovered failures and retest them.

Provide a final report containing:

Status| Meaning
Passed| Tested successfully
Failed| Tested and not working correctly
Pending| Requires further work or information
Not Tested| Not tested yet

Include:

- Feature/module
- Test scenario
- Result
- Issue found, if any
- Fix applied
- Retest result

Final instruction: Do not silently skip any approved requirement. If something cannot be implemented because of an existing architectural limitation or missing information, explain it and wait for my decision rather than making an unapproved assumption.

### Consolidated requirements — inspection result and plan (12-12-2026)

**Already in place, reused:** Razorpay client (Laravel Http, no package), `payments` per order, `seller_subscriptions` with gateway fields, store-wise wallet (`seller_ledger_entries`, earnings released on delivery), settlements (`payouts`, `payout_lines`), withdrawals, refunds (`refund_requests`), bookings, store-wise orders per checkout, commission per line, minimum-listing publish gate, account KYC, CSV export in admin lists.

**Gaps:** online payment at checkout/booking, one transaction for a multi-store cart, store revenue model, plans in months + category-linked, auto-renew with consent, 7-day reminder, grace period + auto-unpublish, manual subscription payment by admin, commission and wallet for completed bookings, FSSAI per food store with admin review, seller editing own store categories, admin bookings list + cancel with reason, support tickets, favicon, weekly settlement with ₹500 minimum, reports (bookings, refunds, settlements, category sales), legacy pending store auto-approval, read-only combined seller total.

**Proposed database changes (awaiting approval):**
1. `orders.checkout_reference` — links the store orders of one customer transaction; the per-order `payments` rows share the Razorpay order id. `payments.booking_id` (nullable) for booking payments.
2. `sellers.revenue_model` — subscription_only / commission_only / subscription_commission.
3. `subscription_plans.duration_months`, `subscription_plans.category_id`.
4. `seller_subscriptions.auto_renew`, `auto_renew_consented_at`, `gateway_subscription_id`, `reminder_sent_at`; manual payments use `gateway = manual` + `payment_reference`.
5. `business_settings.subscription_grace_days` (default 3), `business_settings.favicon_path`.
6. `seller_documents.seller_id` (nullable) — FSSAI document of one food store, reviewed with the existing verify/reject flow.
7. `bookings` commission columns (`commission_slab_id`, `commission_rate_bps`, `commission`, `seller_payout`); `seller_ledger_entries.booking_id`, `payout_lines.booking_id` (nullable).
8. New tables `support_tickets`, `support_ticket_messages`.

### Answers to the 10 questions (12-12-2026, recorded as given)

1. Database changes: Yes, approve all 8 database changes listed in the MD: link multiple store orders to one customer payment; store-level revenue model; subscription plan duration in months and category associations; automatic renewal fields; configurable grace days and favicon setting; FSSAI document per Food store; commission on bookings; support ticket tables.
2. Existing stores' revenue model: Subscription + Commission. Keep the same model as today for existing stores.
3. Multiple categories in one store: The subscription plan should follow the store's main category.
4. Subscription plan categories: One subscription plan can be linked to multiple categories.
5. Existing subscription plans: Convert existing durations from days to months, using 30 days = 1 month. Preserve existing subscription data as safely as possible.
6. COD commission: The store's delivery person collects cash from the customer. The applicable commission should be deducted from that store's wallet.
7. Failed or unfinished online payment: Automatically cancel the unpaid order after 30 minutes. Ensure successful payments are not affected by this cancellation process.
8. Removing a category with existing listings: Block category removal until all associated listings are moved to another valid category or removed.
9. Automatic Razorpay plans: Yes. Automatically create the corresponding Razorpay plan for each subscription plan. Handle API errors and avoid duplicate Razorpay plans.
10. Razorpay credentials and testing: Use a simulated payment gateway for development and initial testing. Once I add "RAZORPAY_KEY_ID" and "RAZORPAY_KEY_SECRET" to the local ".env", perform a real Razorpay test-mode integration test.

**Schema notes that follow from these answers:** answer 4 (one plan, several categories) needs a pivot `subscription_plan_categories` in place of a single `subscription_plans.category_id`; answer 9 (no duplicate Razorpay plans) needs `subscription_plans.gateway_plan_id`. `subscription_plans.duration_days` and `seller_subscriptions.duration_days` are kept (not dropped) so history stays readable.

### Consolidated requirements — implemented (12-12-2026)

**Database** (migrations `2026_12_18_100001`–`100008`, backup `pre-consolidated.sql` first; full rollback and re-run tested): `orders.checkout_reference`; `payments.booking_id`, `payments.order_id` nullable, gateway order id now a plain index (several store payments share one gateway order); `sellers.revenue_model` (existing stores = subscription_commission); `subscription_plans.duration_months` (30 days = 1 month), `gateway_plan_id`; pivot `subscription_plan_categories`; `seller_subscriptions.duration_months / auto_renew / auto_renew_consented_at / gateway_subscription_id / reminder_sent_at`; `business_settings.subscription_grace_days` (3) and `favicon_path`; `seller_documents.seller_id`; `bookings.commission_slab_id / commission_rate_bps / commission / seller_payout`; `seller_ledger_entries.booking_id`, `payout_lines.booking_id`; `support_tickets`, `support_ticket_messages`.

**What was built**
- **Payments (7):** checkout offers Pay online (Razorpay, or the simulated gateway while `PAYMENT_DRIVER=simulated`) or Cash on Delivery. Online: every store order of the checkout shares one `checkout_reference` and one gateway order; each store order keeps its own payment row and amount. Pay page `/pay/{reference}` with retry; orders reach stores only once paid. Unpaid after 30 minutes → cancelled by `payments:cancel-unpaid` (every 5 min); Razorpay is asked first, so a captured payment is recorded, never cancelled. COD: payment row recorded at placing, marked collected on delivery, commission debited from the store wallet. A paid store order that is cancelled or rejected is refunded on its own amount only. Razorpay webhook handles checkout, booking and subscription charges. No credentials in code.
- **Commission (8):** per line by marketplace category (store override → category → business-type default → platform default); base = discounted item price **excluding GST** and delivery; earned on delivery / booking completion (wallet entry then). Subscription-only stores pay 0%.
- **Bookings (13):** optional online payment when booking (not for quotation-only services); commission snapshot on the package price (visit fee excluded); provider does not see an unpaid booking; completion credits (online) or debits commission (cash); admin Service Bookings list (status, provider, category, payment filters, CSV) and detail with cancel-with-reason (refunds an online payment). No reassignment.
- **Subscriptions (6):** revenue model per store set by admin (Vendor → store → Revenue); plans in months, linked to several categories (none = all), offered by the store's main category; admin assigns (manual payment reference), extends (months, reference) and cancels (reason); sellers pay online (simulated/Razorpay) or by UTR for admin check; automatic renewal with consent checkbox (Razorpay plan created once per plan, Razorpay subscription starting at period end; simulated renewal by `subscriptions:housekeeping`); 7-day reminder email (logged in testing); store stays visible during the grace period (admin setting, default 3 days) and is unpublished after it; orders/bookings stay manageable.
- **Stores (3, 4, 5, 14):** seller adds/removes categories of the store's business type; removal blocked while the category has listings; subcategories shown under each category (create and view); listings may use subcategories of any of the store's categories; revenue model and commission per category shown on All Stores / Store View; FSSAI number + document per food store (optional), admin verifies/rejects in Vendor Details; legacy pending stores approved when the account is approved (KYC untouched).
- **Wallets and settlements (9):** wallet per store; All Stores shows each store's wallet and a read-only total; weekly settlement builder `payouts:weekly` (Mondays) per store with ₹500 minimum, including completed bookings; paying stays an admin action.
- **Support (10):** customers (Account → Help & support) and sellers (Support menu) raise tickets; admin Support Tickets list and reply/close; open → answered → closed.
- **Settings (11):** favicon upload beside the logo; INR and IST fixed; one admin.
- **Reports (12):** new Category sales, Bookings, Refunds, Settlements reports; all exports are CSV only (XLSX/XLS export options removed; imports unchanged).

**Decisions taken while building (please confirm)**
1. A store is asked for a subscription only when an active plan is offered for its main category; otherwise it could never comply (a category with no plan would be locked out).
2. "CSV export only": the existing XLSX/XLS export choices were removed from every list.
3. Online payment is not offered for quotation-only services (the price is not known when booking).
4. During the 30 minutes an online booking may be paid, its slot is held.

### Consolidated requirements — testing report (12-12-2026)

Automated smoke suite: **1079 passed, 0 failed**. Browser tests on MariaDB `zooneone_test` with the simulated gateway.

| Area | Scenario | Result | Issue found | Fix | Retest |
|---|---|---|---|---|---|
| Customer | Online checkout, one store: pay page → simulated pay → order placed, payment paid | Passed | `checkout_reference` not saved (not fillable) | Added to Order fillable | Passed |
| Customer | Online checkout, two stores: one payment, two store orders, shared gateway order, separate amounts | Passed | Unique key on gateway order id refused the second row | Migration 100008 (plain index) | Passed |
| Customer | Failed payment then retry within 30 min | Passed | — | — | — |
| Customer | COD checkout → payment row "created" → seller delivers → collected; commission ₹37.50 debited | Passed | — | — | — |
| Customer | Cancel one paid store order of a two-store checkout → only that store's ₹250 refunded, other order untouched | Passed | — | — | — |
| Customer | Online booking (fixed price) → pay → provider sees it → complete → ₹269.10 credited to store wallet | Passed | Wording said "pay after the service" | Wording follows the payment method | Passed |
| Customer | Quotation-only service: online option hidden | Passed | — | — | — |
| Customer | Raise support ticket, see admin reply | Passed | — | — | — |
| Customer | Unpublished / no-plan store and its items 404; visible again after subscribing | Passed | — | — | — |
| Seller | Subscribe online (simulated) → active 1 month; turn on automatic renewal with consent | Passed | — | — | — |
| Seller | Plans offered only for the store's main category | Passed | A store whose category had no plan was locked out | Decision 1 above | Passed |
| Seller | Add / remove store category; removal blocked with listings (automated) | Passed | — | — | — |
| Seller | FSSAI number + document → admin verifies → seller sees Verified | Passed | — | — | — |
| Seller | All Stores wallet column and read-only total | Passed | — | — | — |
| Seller | Support ticket | Passed | — | — | — |
| Admin | Marketplace menu (categories, subcategories, attributes); Vendor Listings | Passed | — | — | — |
| Admin | Category commission (Clothing 7%) shown with source to admin and seller; per-line commission (automated) | Passed | — | — | — |
| Admin | Revenue model change; assign subscription with manual payment reference | Passed | — | — | — |
| Admin | Extend / cancel subscription; reminder once; grace then unpublish; simulated renewal (automated) | Passed | — | — | — |
| Admin | Service bookings list/detail; cancel paid booking with reason → refunded (automated) | Passed | — | — | — |
| Admin | Orders filtered by payment status and category | Passed | — | — | — |
| Admin | New reports + CSV export (category sales, bookings) | Passed | — | — | — |
| Admin | Support tickets reply / close | Passed | — | — | — |
| System | Unpaid online orders/bookings cancelled after 30 min, paid ones untouched (automated) | Passed | — | — | — |
| System | Weekly settlement ₹500 minimum (automated) | Passed | — | — | — |
| System | Commission excludes GST (automated) | Passed | Base included GST | Base is the taxable value | Passed |
| Razorpay | Real test-mode payment, refund, recurring mandate, webhook | Pending | Needs RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET (and webhook secret + public URL for webhooks) | — | — |
| Email | Real reminder email delivery | Not Tested | Mail is logged in testing by rule | — | — |


## Final task: end-to-end testing, bug fixing and integration verification (pasted 12-12-2026, recorded as it is)

Final Task: Complete End-to-End Testing, Bug Fixing and Integration Verification

The Multivendor Marketplace implementation and approved requirement changes are now complete.

Your next task is to perform a comprehensive end-to-end audit and testing of the entire existing project.

Do not assume the project is complete just because the screens, buttons, APIs or database migrations are implemented. Verify that the complete business workflows actually work.

The testing must cover all three areas:

1. Customer App and Website
2. Seller Panel
3. Admin Panel

The objective is to identify incomplete functionality, broken workflows, incorrect business logic, API integration problems, database inconsistencies, permission issues and frontend/backend mismatches. Fix the problems you find and test them again.

1. Important Rules Before Testing

1. First inspect the current project structure, implemented changes, database schema, routes, APIs, models, controllers and services.
2. Review the approved requirements and compare them against the actual implementation.
3. Identify all modified and newly created files, tables, columns, APIs and workflows.
4. Do not rewrite working modules unnecessarily.
5. Reuse existing architecture and functionality.
6. Do not introduce unnecessary tables, columns, packages or dependencies.
7. Do not delete existing data.
8. Do not run "migrate:fresh", destructive migrations or database-reset commands.
9. Do not use real customer payments or real payouts during testing.
10. Use simulated payment testing initially. Use Razorpay test mode only after the test credentials are configured.
11. Do not change business requirements or make assumptions where a decision is required. Ask me before changing approved behavior.
12. Never claim that a feature passed unless you actually tested it.

Before running tests that modify data, use an appropriate test environment or isolated test records. Protect production data.

2. Database and Architecture Audit

Verify all relevant database changes and relationships.

Check the following:

- Seller accounts and multiple stores.
- Seller-account-level KYC and common information.
- Store-specific business types.
- Store categories and subcategories.
- Store listings for Product, Food and Service.
- Multiple store orders linked to one customer payment.
- Store-level revenue models.
- Subscription plans and category associations.
- Subscription duration in months.
- Automatic renewal fields and payment references.
- Subscription expiry and grace period.
- FSSAI documents and review status per Food store.
- Product/order commission records.
- Booking commission records.
- Separate store wallets and transactions.
- Store-wise settlements and payouts.
- Support ticket tables and relationships.
- Payment records and refund records.
- Favicon and branding settings.

Verify:

1. Foreign keys and relationships are correct.
2. Existing records remain intact.
3. Existing seller/store IDs and order relationships have not been unnecessarily changed.
4. Database columns have appropriate types, nullability and defaults.
5. Duplicate records cannot be created accidentally.
6. Transactions are used where multiple related financial records must be updated together.
7. Failed operations do not leave partially updated financial records.
8. Database indexes are appropriate for frequently used queries.
9. No unnecessary duplicate columns or tables were introduced.

Report any migration or data-integrity concerns.

3. Customer App and Website Testing

A. Registration and Authentication

Test:

- Customer registration.
- Login and logout.
- Validation errors.
- Incorrect credentials.
- Session handling.
- Protected routes and APIs.

B. Store Discovery and Categories

Test:

- Display only published and eligible stores.
- Hide unpublished or restricted stores.
- Display the correct business type.
- Display categories and subcategories correctly.
- Ensure unrelated categories are not displayed.
- Direct URL access to unpublished stores must fail safely.
- Direct API requests must not expose unpublished store listings.

C. Product, Food and Service Listings

Test:

- Listing details.
- Prices and decimal values.
- Discounts.
- GST calculations.
- Delivery charges.
- Listing availability.
- Store association.
- Category and subcategory association.

D. Multi-Store Cart and Orders

Test:

- Add products from one store.
- Add products from multiple stores.
- Update quantities.
- Remove items.
- Calculate discounts and totals correctly.
- Handle unavailable items.
- Create one customer payment transaction.
- Create separate store orders linked to the same transaction.
- Verify correct store-wise order amounts.
- Verify order history.

E. Payment Testing

Test simulated Razorpay payments:

- Successful payment.
- Failed payment.
- Cancelled payment.
- Pending payment.
- Duplicate callback/webhook.
- Repeated payment attempts.
- Invalid payment signature.
- Payment amount mismatch.
- Network failure during payment.
- Payment callback received more than once.

Verify that payment status and order status remain consistent.

Test the 30-minute unpaid-order cancellation rule:

- Unfinished online payments must be cancelled after 30 minutes.
- Successfully paid orders must not be cancelled.
- Late payment callbacks must not create inconsistent orders or financial records.
- Cancellation must correctly update associated store orders.

Test COD:

- Customer selects COD.
- Order is created correctly.
- Store delivery person collects cash after delivery.
- Commission is deducted from the correct store wallet.
- No incorrect Razorpay payment record is created for COD.

F. Cancellation and Refunds

Test:

- Customer cancellation.
- Store-wise cancellation in multi-store orders.
- Refund calculation.
- Refund status.
- Partial refunds where supported.
- Financial records after cancellation.
- One store's cancellation must not incorrectly cancel another store's order.

G. Bookings and Services

Test:

- Service listing discovery.
- Booking creation.
- Booking status updates.
- Booking completion.
- Booking cancellation.
- Cancellation reason.
- Commission calculation after completion.
- Refund handling where applicable.

H. Customer Support

Test:

- Create support ticket.
- View ticket.
- Send replies if supported.
- Ticket status changes.
- Admin response visibility.

4. Seller Panel Testing

A. Seller Account and KYC

Test:

- Seller registration.
- Login and logout.
- KYC submission.
- KYC under review.
- KYC approval.
- KYC rejection.
- KYC resubmission.
- Common KYC shared across multiple stores.
- Prevent store creation when KYC is incomplete or rejected.
- Allow store creation when KYC is approved.

B. Multiple Store Management

Test:

- Create first store.
- Create additional stores.
- Create stores with different business types under one seller account.
- Edit store details.
- View store information.
- Store publishing and unpublishing.
- Ensure one store's changes do not incorrectly affect another store.

C. Category and Subcategory Selection

Test:

- Select Product business type and display only Product categories.
- Select Food business type and display only Food categories.
- Select Service business type and display only Service categories.
- Selecting a category displays its corresponding subcategories.
- Multiple categories can be selected.
- Subcategories appear under the correct selected categories.
- Sellers cannot create categories or subcategories.
- Sellers can add and remove existing categories.

Test category removal:

- If a category has existing listings, removal must be blocked.
- Show a clear explanation.
- Allow removal only after listings are moved to another valid category or removed.
- Do not lose existing order history.

D. Product, Food and Service Management

Test:

- Create listing.
- Edit listing.
- Delete listing where allowed.
- Update price.
- Update discount.
- Update availability.
- Upload and manage images.
- Category and subcategory validation.
- Listing visibility.
- Correct association with the selected store.

E. Store Publishing

Test:

- New store is unpublished.
- Admin-configured minimum listing count.
- Count is checked independently for each store.
- Correct listing type is counted.
- Publish button disabled below the minimum.
- Dynamic remaining-listing message.
- Publish enabled when the requirement is met.
- Backend rejects invalid publishing requests.
- KYC restrictions.
- Subscription restrictions.
- Admin restrictions.
- Unpublished stores hidden from customers.
- Store can be unpublished when subscription expires after the grace period.

F. FSSAI

Test:

- FSSAI details are optional.
- Seller can submit FSSAI information.
- Seller can upload the relevant document.
- Admin can review the submitted details.
- Admin can approve or reject.
- Rejection status and reason are visible to the seller.
- FSSAI approval is not incorrectly enforced as a mandatory store publishing condition.

G. Subscription Management

Test all three revenue models:

1. Subscription only — 0% commission.
2. Commission only — no subscription.
3. Subscription + Commission.

Verify:

- Different stores can have different revenue models.
- Existing stores retain Subscription + Commission.
- Plans use months.
- Existing day-based plans were converted using 30 days = 1 month.
- Plans can be linked to multiple categories.
- Store subscription follows the store's main category.
- One applicable subscription is purchased per store.
- Subscription purchase.
- Subscription activation.
- Subscription extension.
- Manual payment recording.
- Manual renewal.
- Automatic renewal.
- Enable/disable automatic renewal.
- Renewal consent.
- Expiry reminder 7 days before expiry.
- Configurable 3-day grace period by default.
- Store is unpublished after grace period.
- Existing orders and bookings remain manageable after unpublishing.

H. Wallet and Settlement

Test:

- Separate wallet for each store.
- Separate wallet transactions.
- Correct credit and debit records.
- Commission deductions.
- COD commission deduction from the correct store wallet.
- Booking commission.
- Store-wise settlement.
- Weekly settlement eligibility.
- Minimum payout of ₹500.
- Common seller bank account.
- Correct transaction history.
- No cross-store wallet contamination.

I. Seller Support

Test:

- Create ticket.
- View tickets.
- Reply where supported.
- View admin response.
- Ticket status.

5. Admin Panel Testing

A. Seller and KYC Management

Test:

- Seller listing.
- Seller details.
- KYC document viewing.
- KYC approval.
- KYC rejection.
- Rejection reason.
- Resubmission.
- Multiple stores belonging to the same seller.

B. Store Management

Test:

- View all stores.
- View store details.
- View store business type.
- View store categories and subcategories.
- View listing counts.
- View revenue model.
- View commission.
- Approve/restrict/publish/unpublish according to existing approved controls.
- Verify legacy pending-store approval behavior.
- Ensure store approval does not automatically approve seller KYC.

C. Category Management

Test:

- Create categories.
- Edit categories.
- Delete categories where permitted.
- Create subcategories.
- Edit subcategories.
- Delete subcategories where permitted.
- Assign categories to business types.
- Prevent invalid category/business-type associations.
- Ensure seller selection reflects admin changes correctly.

D. Publishing Configuration

Test:

- Configure minimum listing count.
- Change minimum count.
- Verify frontend updates.
- Verify backend validation.
- Verify separate counts for Product, Food and Service stores.

E. FSSAI Review

Test:

- View submitted FSSAI information.
- View uploaded documents.
- Approve.
- Reject with reason.
- Verify seller sees updated status.
- Confirm optional FSSAI behavior remains correct.

F. Revenue Model, Commission and Subscription

Test:

- Configure all three revenue models.
- Configure commission rates.
- Verify commission is not editable by sellers.
- Create subscription plans.
- Link one plan to multiple categories.
- Configure plan duration in months.
- Assign subscriptions.
- Extend subscriptions.
- Cancel subscriptions.
- Record manual payments.
- Configure grace period.
- Verify expiry behavior.
- Verify automatic renewal configuration.

G. Razorpay Integration

Initially use the simulated gateway.

Verify:

- Razorpay plan creation logic.
- Plan-to-subscription mapping.
- Duplicate plan prevention.
- API error handling.
- Subscription renewal behavior.
- Payment callback validation.
- Payment records.

Once I configure the Razorpay test credentials in ".env", perform actual Razorpay test-mode checks.

Do not use live credentials or initiate real customer charges.

H. Orders, Bookings and Refunds

Test:

- View customer orders.
- View separate store orders.
- View payment transaction.
- View bookings.
- Cancel bookings with a required reason.
- View cancellation history.
- View refunds.
- Verify commission and wallet effects.

I. Settlements and Reports

Test:

- View store-wise wallet balances.
- View wallet transactions.
- View settlements.
- View payout history.
- Verify weekly settlement logic.
- Verify ₹500 minimum payout.
- Verify CSV exports.
- Check report calculations against database records.

Reports should include bookings, refunds, settlements, category sales and other implemented agreed reports.

J. Support Tickets

Test:

- View customer tickets.
- View seller tickets.
- Reply to tickets.
- Update status.
- Verify responses appear in the correct customer/seller panel.

K. Settings

Test:

- Logo upload and display.
- Favicon upload and display.
- Ensure currency remains INR.
- Ensure timezone remains IST.
- Verify settings are saved and reflected correctly.

6. Cross-Panel Integration Testing

This is one of the most important parts of the task.

Test complete workflows across all three panels.

Workflow 1: Seller Registration to Store Publishing

1. Seller registers.
2. Seller completes KYC.
3. Admin reviews and approves KYC.
4. Seller creates a store.
5. Seller selects business type.
6. Correct categories appear.
7. Seller selects categories and subcategories.
8. Seller adds listings.
9. Minimum listing requirement is reached.
10. Seller satisfies revenue/subscription requirements.
11. Seller publishes the store.
12. Customer can see the published store.

Workflow 2: Multi-Store Customer Order

1. Seller A owns Store A.
2. Seller B owns Store B.
3. Customer adds items from both stores.
4. Customer places one order and pays once.
5. System creates separate store orders.
6. Both sellers see only their respective orders.
7. Admin sees the complete transaction and associated store orders.
8. Delivery/completion updates the correct store records.
9. Commission is calculated correctly.
10. Store-wise wallet and settlement records are updated.

Workflow 3: COD Order

1. Customer places a COD order.
2. Correct store order is created.
3. Store delivery person collects cash after delivery.
4. Correct commission is deducted from that store's wallet.
5. Other stores' wallets remain unchanged.

Workflow 4: Subscription Expiry

1. Subscription approaches expiry.
2. Seller receives reminder 7 days before expiry.
3. Automatic renewal is attempted if enabled and authorized.
4. Manual renewal remains available.
5. Grace period starts after expiry.
6. Store is unpublished after the grace period if not renewed.
7. Customer cannot access the unpublished store.
8. Seller and admin can still manage existing orders and bookings.

Workflow 5: Category Management

1. Admin creates a category and subcategory.
2. Seller sees the correct category for the selected business type.
3. Seller selects the category and adds listings.
4. Seller attempts to remove the category while listings remain.
5. System blocks the removal.
6. Seller moves or removes the listings.
7. Category can then be removed.

Workflow 6: FSSAI Review

1. Food seller optionally submits FSSAI details.
2. Admin reviews the information.
3. Admin approves or rejects.
4. Seller sees the updated status.
5. Store publishing is not blocked solely because FSSAI verification is pending or absent.

Workflow 7: Booking and Commission

1. Customer books a service.
2. Seller sees the booking.
3. Admin sees the booking.
4. Booking is completed.
5. Commission becomes eligible only after completion.
6. Correct store wallet and financial records are updated.

7. API, Security and Validation Audit

Inspect all affected APIs and verify:

- Authentication.
- Authorization.
- Seller can access only their own stores.
- Seller can access only their own orders and wallet information.
- One seller cannot access another seller's financial records.
- Admin-only actions cannot be executed by sellers.
- Commission cannot be modified by sellers.
- Category/business-type validation is enforced on the backend.
- Publishing conditions are enforced on the backend.
- Payment callbacks are verified.
- Duplicate callbacks do not create duplicate financial records.
- Invalid IDs and unauthorized requests are rejected.
- Validation errors are clear.
- Sensitive credentials are not exposed in API responses.
- File uploads validate type and size.
- Private documents cannot be accessed by unauthorized users.
- No sensitive information is exposed in logs or error messages.

Also inspect:

- N+1 query problems.
- Slow or unnecessary database queries.
- Duplicate API requests.
- Incorrect transaction boundaries.
- Missing exception handling.
- Incorrect status transitions.
- Broken frontend/backend integrations.

Do not introduce advanced infrastructure or unnecessary optimization packages. Fix actual problems using the existing architecture.

8. UI and Functional Audit

For every changed screen, verify:

- Page loads successfully.
- Data displays correctly.
- Forms save correctly.
- Edit functionality works.
- Delete functionality works where allowed.
- Buttons perform the correct action.
- Loading states are handled.
- Empty states are handled.
- Validation messages are understandable.
- API errors are displayed correctly.
- Responsive layouts work.
- Navigation links work.
- No broken images or missing assets.
- No JavaScript or browser-console errors.
- No broken routes.
- No unintended UI regressions.

Check both desktop and mobile layouts where applicable.

9. Automated and Manual Testing

Use the testing tools already available in the project.

Where appropriate:

- Run existing automated tests.
- Add focused tests for important business logic.
- Test API endpoints.
- Test model relationships.
- Test financial calculations.
- Test payment and subscription state transitions.
- Test role-based access.
- Test important cross-panel workflows manually.

Do not install a new testing framework or package without first explaining why it is needed.

Do not report a test as passed simply because a command completed successfully. Verify the actual result.

10. Bug Fixing Rules

For every issue discovered:

1. Identify the root cause.
2. Explain the affected module.
3. Fix the issue using the existing architecture.
4. Avoid unrelated code changes.
5. Check whether the fix affects another panel or workflow.
6. Retest the original issue.
7. Retest related workflows to detect regressions.

Do not hide errors or bypass validation just to make a test pass.

If an issue requires a business decision, stop and ask me instead of changing the approved requirements.

11. Final Testing Report

After testing and fixing issues, provide a detailed report using these statuses:

- Passed: Tested successfully.
- Failed: Tested and still not working.
- Fixed and Retested: Issue was found, corrected and successfully retested.
- Pending: Requires further work or information.
- Not Tested: Could not be tested, with the reason.

Use this report structure:

Module| Test Scenario| Status| Issue Found| Fix Applied| Retest Result
Customer| Mult

### Final end-to-end audit — report (12-12-2026)

Environment: local test database `zooneone_test` (MariaDB, backup `pre-final-audit.sql` first), simulated payment gateway, mail to log. No production data, no real payments.
Automated smoke suite: **1084 passed, 0 failed** (25 new tests added during this audit and the build before it).
"Browser" = tested by driving the real pages in Chrome on desktop (1366 px) and mobile (390 px). "Automated" = smoke test with the real actions/database.

**Database and architecture audit**
- New columns checked for type, nullability and defaults; foreign keys, unique keys and indexes listed and reviewed; orphan checks (stores without account, orders without store, payments without order/booking, duplicate ledger rows, items in a category the store does not have): all 0.
- Existing records intact: store ids 1–6, orders, ledgers unchanged by migrations; 4 legacy orders (placed before COD payment rows existed) have no payment row — expected, not changed.
- Concerns found and fixed (migration `2026_12_18_100009`, rollback tested): a booking's payment / wallet / settlement rows were set to be deleted or unlinked with the booking — now RESTRICT like orders; a renewal could in theory be written twice for one gateway payment — unique key; Razorpay subscription id indexed; booking completion wrote the wallet entry outside the status transaction — moved inside.
- Transactions: order placing (all store baskets in one transaction), payment confirmation, refunds (gateway call then DB transaction), subscription assign/extend/cancel/renew, booking status + wallet. A failed gateway call writes no payment row (automated).
- No package added. No separate JSON API exists in this repository (the website uses Livewire endpoints, covered by the same authorization); no mobile app code is in this repository.

| Module | Test scenario | Status | Issue found | Fix applied | Retest result |
|---|---|---|---|---|---|
| Customer | Register (validation messages), login, wrong password, logout, protected pages redirect (browser) | Passed | — | — | — |
| Customer | Only published, eligible stores listed / searchable; unpublished store and item URLs 404 (browser) | Passed | — | — | — |
| Customer | Listing price with paise, MRP discount %, photos, store and subcategory (browser) | Passed | — | — | — |
| Customer | Cart: add from 3 stores, quantity +/−, remove line, totals (browser) | Passed | — | — | — |
| Customer | Two sellers, one online payment, two store orders with own amounts, shared gateway order (browser) | Passed | — | — | — |
| Customer | Payment fail then retry; forged signature; wrong amount; duplicate callback/webhook; late capture after cancel → refunded; gateway down → clear message, no payment row (automated + browser fail/retry) | Passed | — | — | — |
| Customer | Unpaid online orders/bookings cancelled after 30 min; paid not touched (automated + browser: orders 5, 6 cancelled on the test DB) | Passed | — | — | — |
| Customer | COD: payment row "created", collected on delivery, commission debited from that store only (browser) | Passed | — | — | — |
| Customer | Cancel one store order of a two-store payment → only that store refunded (browser) | Passed | — | — | — |
| Customer | Order history export | Fixed and Retested | XLSX/XLS buttons still shown | CSV only | Passed |
| Customer | Booking online → provider → complete → wallet credit; cash booking commission debit (browser + automated) | Passed | — | — | — |
| Customer | Booking payment method/status on booking pages | Fixed and Retested | Online-paid booking showed "Pay after service / Nothing charged" | Shows Paid online / Paid / Refunded | Passed |
| Customer | Cancel booking with reason; provider and admin see it (browser) | Passed | — | — | — |
| Customer | Support ticket, admin reply visible, other user's ticket 404 (browser + automated) | Passed | — | — | — |
| Seller | Register → KYC blocked store creation → upload → reject one paper → resubmit → approved (browser) | Passed | — | — | — |
| Seller | Store creation: Product/Food/Service show only their categories; subcategories under each chosen category (browser) | Passed | — | — | — |
| Seller | Listings with dynamic attributes, price/discount edit, photo upload, delete unordered, ordered refused (browser) | Passed | Refusal text said "Unpublish it" (per-item publish no longer exists) | Says "Mark it unavailable" | Passed |
| Seller | Publish: disabled below minimum, forced click refused by backend, published when met; minimum change shown; published store stays published (browser) | Passed | — | — | — |
| Seller | Category add/remove; removal blocked with listings; allowed after moving the listing (browser) | Fixed and Retested | Block worked but no message was shown | Result shown on the store screen | Passed |
| Seller | FSSAI optional; submit number + file; status and rejection reason visible (browser) | Passed | — | — | — |
| Seller | Revenue models (3), months, category plans, purchase, renewal consent, auto-renew, reminder, grace, unpublish (browser + automated) | Passed | — | — | — |
| Seller | Wallet per store, booking reference in ledger (browser) | Fixed and Retested | Booking rows showed "—" | Booking reference column | Passed |
| Seller | Another seller's store/order/booking/KYC document/ticket → 404; admin pages 403 (browser) | Passed | — | — | — |
| Admin | Vendor review, KYC reject with reason / verify / approve; stores of one account (browser) | Passed | — | — | — |
| Admin | Category/subcategory create; marketplace category without business type refused (browser) | Passed | — | — | — |
| Admin | FSSAI approve / reject (reason required) (browser) | Fixed and Retested | Success message not shown | Screen refreshes with the message | Passed |
| Admin | Revenue model change; assign plan with manual payment; extend (months + reference); cancel with reason (browser) | Passed | — | — | — |
| Admin | Razorpay plan made once, API error message, renewal webhook once, checkout webhook once, forged webhook 400 (automated + curl) | Passed | — | — | — |
| Admin | Order shows the whole customer transaction | Fixed and Retested | Only that order's payment was shown | Transaction card: reference, gateway order, all store orders | Passed |
| Admin | Bookings list/detail, cancel requires reason, online payment refunded (browser) | Passed | — | — | — |
| Admin | Wallet ledger per store; settlements; weekly ₹500 rule (browser + automated) | Passed | — | — | — |
| Admin | Reports: category sales, bookings, refunds, settlements; CSV export opened and checked (browser) | Passed | — | — | — |
| Admin | Support tickets reply/close (browser) | Fixed and Retested | Success message not shown | Screen refreshes with the message | Passed |
| Admin | Logo + favicon upload; JPG favicon refused; favicon on storefront, admin and seller pages; INR / IST (browser) | Fixed and Retested | Seller sign-in pages had no favicon | Added | Passed |
| All panels | Every changed screen, desktop and mobile: status, console errors, failed assets, broken images, page wider than the phone | Passed | — | — | — |
| Workflow 1 | Seller registration to published store seen by customer (browser) | Passed | — | — | — |
| Workflow 2 | Two sellers, one payment, each seller sees only own order, admin sees the transaction, both delivered, commission and held wallet credits per store (browser) | Passed | — | — | — |
| Workflow 3 | COD order, commission from that store's wallet only (browser) | Passed | — | — | — |
| Workflow 4 | Reminder, auto-renew, manual renewal, grace, unpublish (automated with time travel; manual renewal button checked in browser) | Passed | — | — | — |
| Workflow 5 | Category management (browser) | Fixed and Retested | See seller category row | — | Passed |
| Workflow 6 | FSSAI review (browser) | Passed | — | — | — |
| Workflow 7 | Booking and commission only after completion (browser + automated) | Passed | — | — | — |
| Razorpay | Real test-mode payment, refund, recurring mandate, webhook delivery | Pending | Needs RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET; webhooks also need RAZORPAY_WEBHOOK_SECRET and a public URL | — | — |
| Email | Real delivery of the 7-day reminder | Not Tested | Mail goes to the log in testing (testing rule) | — | — |
| Mobile app | Customer mobile app | Not Tested | No app code in this repository | — | — |

**Still awaiting your confirmation** (from the previous round): plan required only where a plan is offered for the store's category; CSV-only export; no online payment for quotation-only services; slot held during the 30-minute payment window.

### Retest of the fixed points (12-12-2026, 22:35–22:45 IST)

| # | Fix | Retest | Result |
|---|---|---|---|
| 1 | Category removal message | Added Bakery → listing in Cakes → remove: "This category still has 1 listing…" → listing deleted → "Category removed from this store." (browser) | Passed |
| 2 | Booking payment labels | Booking 5: Online payment / Refunded; booking 6: Online payment / Awaiting payment; booking 3: Pay after service / Nothing charged (browser). Label changed from "Paid online" to "Online payment" so an unpaid online booking is not called paid | Passed |
| 3 | Admin order shows the whole customer transaction | Order 12: reference, gateway order, both store orders with status (browser) | Passed |
| 4 | Booking money rows protected | Delete rule RESTRICT on payments / wallet / settlement booking_id; deleting booking 4 refused by the database | Passed |
| 5 | Renewal recorded once | Unique key present; a duplicate gateway payment id refused; renewal webhook test (automated) | Passed |
| 6 | Booking completion and wallet entry in one transaction | Booking, Razorpay and subscription test files: 36 passed | Passed |
| 7 | CSV-only export | Customer orders, wishlist and admin orders offer CSV only (browser) | Passed |
| 8 | Booking reference in wallets | Seller and admin wallet ledger show ZSV-261212-4BNCYN (browser) | Passed |
| 9 | Admin FSSAI / ticket messages | "FSSAI document verified." and "Reply sent." shown; seller sees Verified and the reply, ticket Answered (browser) | Passed |
| 10 | Favicon on sign-in pages; delete wording | Favicon on storefront, customer, seller and admin sign-in pages; ordered item refusal says "Mark it unavailable" (browser) | Passed |
| — | Regression | Full smoke suite 1084 passed, 0 failed | Passed |


### Points 1–100 — status check (12-12-2026, 23:45 IST)

| Points | Area | Status |
|---|---|---|
| 1–8 | Overview, development/database/upload rules, banners, homepage content, admin–seller separation | Done |
| 9–12 | Marketplace categories and subcategories (as corrected by 98) | Done |
| 13–28 | Dynamic products: attributes, specifications, simple/variable products, images, form, product management, admin monitoring, product page, cart/order, seller security, database | Done |
| 29–32 | Audit, proposal, execution, completion report (process) | Followed |
| 33–36 | Multiple categories and stores per seller, business types, store selection | Done |
| 37–43 | Product, food and service businesses; service pricing, locations, bookings; separate workflows | Done |
| 44–51 | Architecture, dynamic fields and forms, visibility, admin attributes, conditional validation | Done |
| 52–57 | Common listing cards, detail pages, pricing and discount display rules | Done |
| 58–60 | Admin rules, sidebar, dashboard | Done |
| 61–65 | Vendors, admin vendor creation, approval/status, vendor details, store management | Done |
| 66–68 | Categories, subcategories, attributes and brands (brand as an attribute) | Done |
| 69 | Listing monitoring (Vendor Details → Vendor Listings, per 99) | Done |
| 70–75 | Revenue models, conditional fields, plans, vendor subscriptions, renewal/expiry, subscription payments | Done (71 completed today: fields shown per model, backend refuses a plan for Commission-only) |
| 76–78 | Commission configuration, priority, calculation | Done |
| 79 | Commission history | Done (today: Earned / Estimated / Not earned filter and status; booking commission in the Bookings report; refunds reverse commission) |
| 80 | Order and booking monitoring | Done |
| 81–82 | Finance and settlements (weekly, ₹500, store-wise) | Done |
| 83 | Customers (booking history added today), website content, reviews, support tickets | Done; delivery management to be discussed separately, as the point says |
| 84 | Reports, settings, payment settings, GST rates | Done; one admin (answer), notifications limited to the subscription reminder email (no SMS/WhatsApp/push added) |
| 85 | Admin development and verification rules | Followed |
| 86–97 | Testing, seeder, test-file, environment and reporting rules | Followed |
| 98–100 | Corrections and complete review | Done |

Open: real Razorpay test-mode check (needs keys); the 4 decisions awaiting confirmation; delivery management discussion (point 83).

## Panel-by-panel operations test and security review (13-12-2026)

Request (as it is): "Can every test done for seller panel, each menu, each operations, same for admin panel, and customer all flow" and "Also check vulnerability code and full security".

### Page loads (every menu, desktop 1366 + mobile 390)

| Panel | Pages loaded | Result |
|---|---|---|
| Admin | 45 menu links + 14 detail pages | 118 loads OK |
| Seller (food, service, product stores) | all menus + detail pages | 178 loads OK |
| Customer (signed in) | all account, order, booking, store pages | 66 loads OK |

### Operations tested in the browser

| Panel | Menu | Operation | Result |
|---|---|---|---|
| Admin | Vendors | Add vendor | OK (pending until KYC) |
| Admin | Attributes | Create, delete | OK |
| Admin | Banners | Create (shows on home), delete, reject non-image/SVG/PHP-as-JPG | OK |
| Admin | GST rates | Create, invalid values, delete, delete of a rate in use refused | OK |
| Admin | Subscription plans | Edit | OK |
| Admin | Commission | Edit slab | OK |
| Admin | Categories | Edit | OK |
| Admin | Booking questions | Add, empty refused | OK |
| Admin | Review settings | Save | OK |
| Admin | Mail settings | Invalid host/address refused (no test email sent) | OK |
| Admin | Wallets | Credit + debit adjustment, seller sees both | OK |
| Admin | Settlements | Build, empty reference refused, mark paid (test reference only) | Fixed, then OK |
| Admin | Refunds | Approve over the limit refused, approve ₹250 (simulated gateway) | OK |
| Admin | Reviews | Hide (reason required), publish | OK |
| Admin | Customers | Block (sign-in refused), unblock | OK |
| Seller | Coupons | Invalid values refused, create, deactivate | OK |
| Seller | Wallet | Withdrawal over balance refused | OK |
| Seller | Booking rules | Save | OK |
| Seller | Store profile | Invalid phone/GSTIN/pincode refused, save | OK |
| Seller | Earnings / Statement / Wallet | Settlement and booking earnings visible | Fixed, then OK |
| Seller | Access | Another store's items, services, coupons, orders, bookings, invoices, refund photos, KYC files → 404; admin → 403 | OK |
| Customer | Returns | Nothing selected refused, refund request submitted | OK |
| Customer | Reviews | No star refused, review published | OK |
| Customer | Addresses | Empty refused, add, remove | OK |
| Customer | Checkout | Online payment (simulated) after the security changes | OK |
| Customer | Access | Seller and admin areas → login | OK |

Earlier in this session (still valid): KYC review, categories, revenue model/subscriptions, booking cancel, support tickets, logo/favicon, FSSAI, items, store categories, publish, timings, order delivery, subscription purchase/auto-renew, cart, checkout, COD, cancel, bookings, register/login/logout, report exports.

### Fixed in this round

| # | Problem | Fix |
|---|---|---|
| 1 | Manual "Build settlement" did not offer a store whose only unsettled money was completed bookings | Store list includes completed, unsettled bookings |
| 2 | Settlement message said "1 order" for a booking | Says orders and bookings separately |
| 3 | Seller Earnings summary and dashboard showed ₹0 for a service store with a completed booking | Totals include completed bookings; new Bookings column |
| 4 | Success message shown twice on some admin screens (reviews, settlements) | Flash banner rendered once per request |

### Security review

| Area | Checked | Result |
|---|---|---|
| Access control | Admin routes, seller and customer routes, every Livewire ID field re-scoped to the signed-in store/customer | OK |
| Livewire button replay | Admin and seller already gated; customer account screens were not | Fixed: blocked or signed-out customer's button press is refused |
| Password guessing | Logins and OTP throttled; current-password checks on profile/security forms were not | Fixed: 5 wrong tries lock for 1 minute |
| Browser headers | None set | Fixed: nosniff, SAMEORIGIN (clickjacking), Referrer-Policy, Permissions-Policy, HSTS on HTTPS |
| Proxy / HTTPS | Railway ends HTTPS at a proxy | Fixed: TRUSTED_PROXIES env (Docker sets *, shared hosting leaves it empty so IPs cannot be spoofed) |
| Production defaults | Docker image | APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true |
| XSS | Unescaped output reviewed; CMS HTML sanitizer tested with script/onerror/javascript:/svg payloads | OK |
| SQL injection | Raw SQL reviewed; sort columns whitelisted | OK |
| Mass assignment | Writes use explicit DTO fields | OK |
| Uploads | Content-checked type and size; random names; uploads folder blocks scripts; HTML-as-PDF and PHP-as-JPG refused | OK |
| Payments | Webhook HMAC (forged → 400), amount/signature checks, simulated gateway only | OK |
| Secrets | No .env, keys or credentials in git | OK |
| Dependencies | composer/npm audit could not run here (package site blocked, no npm lockfile) | Run `composer audit` on the server |

### Open (need your decision; nothing changed)

1. Seller registration OTP is a fixed code (123456) until an SMS provider is connected — anyone can register any mobile number.
2. ~~No "forgot password" flow.~~ Sellers: done 16-12-2026 (see the last section). Customers: no password reset, but emailed-code sign-in exists at `/login/code`. Its email and the admin test email could not render; fixed 16-12-2026 and covered by `tests/Smoke/MailRenderingSmokeTest.php`. Delivery still needs SMTP in Admin → Mail settings.
3. ~~Header search is a placeholder.~~ Done 16-12-2026, see *Header search* below.
4. Blocked customers see "credentials do not match" (no "account blocked" message) — keep or change?
5. Earlier: the 4 pending decisions, Razorpay test keys, delivery management (point 83).

Full suite: 1089 passed, 0 failed.

---

## Browser testing in Chrome (started 16-12-2026, in progress)

Environment: local only, database `zooneone_web_test` (MariaDB 10.4.32), simulated payments. Round one: code `183c368`, retests on `7e81a0e` and `35d8720`. Round two: `b1f948d`, `fb1e6a9`, `ed49850`; `db208ff` is being tested. Live server results are in "Live server testing in Chrome" below. Accounts: `seller1@gmail.com`, `customer1@gmail.com` (local test data).
"Fixed, passed" = on `main` and passed again in Chrome.

### Tested so far

| Area | Passed in Chrome |
|---|---|
| Admin: Dashboard | New vendor card (appears, leaves on approve / reject), vendor tiles, store / listing / order / sales counts, date filters |
| Admin: Vendors | Search, filters, sorting, CSV, KYC verify / reject / re-upload, approve, reject, suspend, reactivate, history, plan, revenue model; commission charged equals the configured rate; Add Vendor absent (404) |
| Admin: Marketplace | Categories and subcategories (add, import, delete), attributes |
| Admin: Orders and bookings | Move and cancel order, cancel booking with reason, stock returned |
| Admin: Finance | Full refund with earning reversed, COD commission debit, wallet adjustment, bank verify, withdrawal, settlement build and paid, plans, commission, GST |
| Admin: Other | Customer block / unblock, reviews, support reply, booking questions, banners, pages, maintenance mode, settings, all 10 reports open |
| Seller | Registration, KYC, 3 stores (product, food, service), listings, plan payment failed / paid (simulated), publish, coupon, slots |
| Customer | Registration, location, header search, product page, cart with two stores, refund request with photo |
| Images | Category, subcategory, banner (desktop, mobile), logo, favicon: upload, preview, replace, wrong type and size refused, display at 1366 and 390 px |

### Problems found

| # | Area | Problem | Status |
|---|---|---|---|
| 1 | Dashboard | Commission earned and platform revenue leave out completed bookings | Fixed, passed |
| 2 | Admin stores | Commission shown as 10% platform default while the 15% Service rate is charged | Fixed, passed |
| 3 | Seller earnings | Sales and commission leave out bookings | Fixed, passed |
| 4 | Reports | Overview, Sales, Commission, Sellers and Category sales leave out bookings | Fixed, passed |
| 5 | Bookings report | Cancelled booking still shows commission and earning | Fixed, passed |
| 6 | Stock | Variable products and food portions show "Out of stock" in the panels though customers can buy them | Fixed, passed |
| 7 | Pincodes | Only 11 sample pincodes on a fresh setup; `560001` refused as invalid | Fixed, passed; the full list must still be imported on live |
| 8 | Email | Customer sign-in code and admin test mail cannot render | Fixed, passed |
| 9 | Store status | Re-approved store still shows "Closed now" | Fixed, passed |
| 10 | Refund | Page says part refund is allowed, online orders refuse it | Fixed, passed; refunds are now product by product |
| 11 | Reviews | Review of a variation is counted in the header but missing from the Reviews tab | Fixed, passed |
| 12 | Sidebar | Entries sharing one page are highlighted together (Marketplace Categories / Subcategories, All Vendors / Pending Approvals, All / Product / Food Orders) | Fixed, passed |
| 13 | Dashboard | Tile links without their filter; suspended vendors' stores and listings counted as active; bad date in the URL gives a 500 | Fixed on `main`; retest not recorded yet |
| 14 | Images | Wrong recommended mobile banner size; tiny banner accepted; file over 12 MB gives a confusing message and Save continues | Fixed, passed |
| 15 | Forms and wording | Service store form asks for a delivery type; "Popular products" shows services; payment settings say "Live" in simulated mode; "Your store is live" before publishing; store review misses address line 2 and landmark; developer wording; settlement booking counted as "1 order" | Fixed, passed |
| 16 | Settings | No message for a bad mail host; wrong count of invalid fields; admin cannot reactivate a coupon | Fixed, passed |
| 17 | Layout | Period buttons cut off at 390 px (dashboard, reports); Store Settings buttons 53 px outside the card; Clear button 2 px off | Fixed, passed |

### Round two (16-12-2026)

| Area | Result in Chrome |
|---|---|
| Seller pincodes: new one joins the list, search, checkout | Passed |
| Points 20 (option photo), 43 (service not sold as a product), 63 (open orders during a KYC recheck), which failed in round one | Passed |
| Nearby Places shows the chosen city | Passed |
| Refund of one product, a whole order and a cash order | Passed |
| Quotation and revised price, pay after service | Passed |
| Revised price on a booking already paid online | Failed on `b1f948d`; changed in `ec8854b`, retest pending |
| Large photos reduced under 1 MB and kept upright | Passed |
| New seller: KYC, reject, approve, suspend, bank details | Passed |
| Add Store: three business types, one category, FSSAI | Passed |
| Service reviews: one per booking, approval, publish, hide | Passed |
| CSV exports safe from formulas | Passed |
| Customer pages at 1366 and 390 px: no sideways scroll | Passed |
| Customer pages at 768 px | Failed on `ed49850` (61 px); changed on `main`, retest pending |

### Round three (16-12-2026)

| Area | Code | Result |
|---|---|---|
| Search box in category and subcategory dropdowns | `db208ff` | Passed |
| Images and PDFs open in a popup | `db208ff` | Passed; Esc does not close it while the focus is inside a PDF |
| Second refund on the same order | `db208ff` | Passed: refunds add up to exactly what was paid |
| Phone and tablet layout of customer pages | `db208ff` | Passed on 34 pages at 360, 390, 768 and 1024 px, except the location box (being fixed) |
| Small faults from round two (IFSC with a space, export heading, business name, KYC Reject button, 404 page, registration messages and others) | `1e33adf` | Passed |
| Price of a booking already paid online cannot change | `db208ff` | Passed |
| Attributes of 3 subcategories: admin, seller form, customer page (separate headless Chrome, SQLite) | `1e33adf` | Passed after 11 fixes: Shirts, Mobiles, Biryani, AC Repair |

The four changes on `db208ff` were also opened in headless Chrome while being built, except the second refund, which had automated tests only. Full automated suite on `1e33adf`: 1502 passed, 10 skipped, 0 failed.

### The 100 points

| Result | Points |
|---|---|
| Passed in Chrome | 72 |
| Automated test only | 1 (74, subscription renewal and expiry) |
| Failed | 0 |
| Process rules, nothing to test on a screen | 27 (1-4, 27-32, 44, 45, 51, 85-97, 100) |

34 of the 72 were last tested on `35d8720` or older code: 12-18, 21-23, 26, 33, 36-39, 41, 48, 50, 53, 55, 56, 59, 60, 69-73, 75, 77, 79, 82, 99. Add Vendor (part of 62) is disabled at the owner's request.

### Fixed on `main` after round three (checked in headless Chrome, live recheck pending)

1. Location box cut off on phones; phone menu touches the edge.
2. Sorting has no effect on seller Completed Orders and Earnings statement.
3. A sold-out product opens as "not found" instead of "Out of stock".
4. Red error bar on admin forms is hard to read in light mode.
5. Small wording, button and refund display faults.
6. Left as it is: Esc does not close the popup while the focus is inside a PDF; the X does.

### Still to test

On the live site: the fixes above, the attribute screens, the 34 older points on the newest code, accepting a new time on a paid booking, photo reorder by hand, sorting on seller Services and Reviews, admin Support and Reviews and some report lists.

Cannot be fully tested yet: real Razorpay (keys), real email (SMTP), SMS code (provider), live server (SSH).

### Before going live

1. Real text for Terms, Privacy, Refund Policy, About Us and Seller Terms; they are placeholders now.
2. SMS provider in place of the fixed registration code `123456`.
3. India pincode list imported (`php artisan pincodes:import <official CSV>`).
4. Live PHP upload limits as listed below.

---

## Live server testing in Chrome — https://zooneone.com (16-12-2026, in progress)

Real browser, live server, live database, code `2626286`, then `454a869` after the owner's pull. Only records named TEST were added (one seller, one customer, three stores). Cash orders only: online payment (Razorpay keys), email and SMS are not set up. The test code `123456` is used for sign-up.

### Server

| Check | Result |
|---|---|
| Code, migrations | `2626286` checked on the server, no migration pending |
| Debug mode | Off; the 404 page shows no debug output |
| `.env`, `.git/config` | 403, not readable |
| Upload limits, cron | 12 MB a file; the scheduler was seen running |
| Backup | Skipped at the owner's word |

### Admin

| Menu | Result |
|---|---|
| All menus and all report pages | Open; only opened, not tested in depth. The Pending Approvals page itself was not opened |
| Vendors | 5 KYC papers verified, seller approved |
| Categories, subcategories | TEST service and food categories created, one with an image; empty-form errors shown |
| Booking questions | Required question created; shown to the customer |
| Plan coupons | 50% coupon created and used |
| Subscriptions | 3 manual plan payments confirmed and activated |
| Orders | New order listed with 10% commission (₹1,039.80 on ₹10,398) |

### Seller

| Area | Result |
|---|---|
| Sign-up, KYC | Passed; errors shown, 6.2 MB photo reduced to 950 KB, papers open in a popup |
| Stores | Product, service and food stores created, one category each |
| Publish | Locked below 5 listings; refused without a plan; works after the plan is active |
| Plan coupon | 50% off applied; wrong code and second use refused |
| Items and services | Form with photo, CSV import of products, services and dishes; food import refuses an SKU |
| Store coupon, time slots | Created |
| Order | Accepted, prepared, ready, out for delivery, delivered; wallet shows ₹1,039.80 commission due |
| Booking | Accepted; the job can start only on its own date |

### Customer

| Area | Result |
|---|---|
| Sign-up, sign-in, location 411001, address | Passed; empty-form errors shown |
| Front view | Store, product, dish and service pages show the data; veg, non-veg and egg marks right; sold-out item cannot be bought; delivery to 400001 refused |
| Search, offers, wishlist | Passed |
| Cart and coupon | `TEST10` takes ₹100 off; wrong code refused |
| Orders | Product order ₹10,398 and food order ₹400, cash |
| Booking | ₹548 with the booking question answered; refused when it is not answered |
| Return | One product of two returned with a photo; refund shown ₹494.24 (₹499 less its share of the coupon); seller decision not tested yet |
| Review | 4 stars published; shown on the product page |

### Problems found on live

| # | Problem | Status |
|---|---|---|
| 1 | Subscription "Awaiting payment check" reference white on white | Fixed, passed on live |
| 2 | Store coupon form: required amounts without `*` | Fixed, passed on live (percent type) |
| 3 | Seller support form: Subject and Details without `*` | Fixed, passed on live |
| 4 | "Under review" message shown twice on All Stores | Fixed, live recheck pending |
| 5 | Booking Questions empty text says "super category" | Fixed, live recheck pending |
| 6 | Product page says delivery is charged when it is free | Fixed, passed on live |
| 7 | Account Status stays on "Admin review" after approval | Fixed, passed on live |
| 8 | Import error hidden behind the popup; sample Excel hard to find | Fixed on `main` (`89a61bf`); live check pending |
| 9 | Food import lists SKU and stock; food form shows vegetable examples; "stay drafts" text does not match the status shown | Fixed on `main` (`89a61bf`); live check pending |
| 10 | Cash order: seller page says the full payout counts towards the next settlement, though the seller collected the cash | Open |
| 11 | Booking review and confirmation pages open part-way down | Open |
| 12 | Booking calendar shows today as open after its last slot has passed | Open |
| 13 | Customer and store address forms do not have all fields of the standard address format | Open; may need a database change |
| 14 | Import does not ask for required attributes (such as RAM) | Open |
| 15 | Admin "Pending" badge keeps the old count until the page is reloaded | Open |
| 16 | Site opens on both `zooneone.com` and `www.zooneone.com` with separate logins | Open; after testing |

### Not tested on live yet

Seller decision on the return, food order by the seller, bank details and withdrawal, settlement, variable product, completing a booking, cancel order, edit / delete / export screens, mobile view on live, online payment, email, SMS, Google Maps.

## Seller forgot password (16-12-2026)

- `/seller/login` → "Forgot password?" → `/seller/forgot-password` (guests only): registered email → emailed six-digit code → code + new password + confirmation → back to the login with a success message. No automatic sign-in.
- Active seller accounts only, whatever the store's approval status — the same accounts the seller login accepts. Unknown, customer, admin and blocked addresses see the same screen and get no mail. A reset never reactivates an account.
- Code: random, hashed, 10 minutes, single use, 5 wrong tries. Kept in the cache, apart from the sign-in codes in `email_otps`, so neither works as the other. No schema change. The standing code for test accounts does not apply.
- Limits per hour: 5 requests and 10 code entries per email; 20 and 40 per connection.
- After a reset: new password, "remember me" cancelled, and all the seller's signed-in sessions ended (database session driver).
- Needs SMTP in Admin → Mail settings to deliver. Until then no code arrives; with `MAIL_MAILER=log` the whole mail, code included, is written to the log file.
- Tests: `tests/Smoke/SellerForgotPasswordSmokeTest.php`, `tests/Smoke/SellerForgotPasswordSecuritySmokeTest.php`.

### Header search (16-12-2026)

- The header box opens `/search?q=…&in=…`: products, food, services and stores by name, category or store name (stores also by city and pincode), four of each with a paginated tab per group. Only listings whose own page a customer can open, narrowed by the chosen location. No live suggestions; nearby places are not included. No database change.

- 16-12-2026: admin vendor creation (Add Vendor, point 62) is disabled at the owner's request; its menu entry, button and route are commented out, the code is kept. Vendors register at `/seller/register`.
- 16-12-2026: the admin dashboard's "Newly registered vendors" card lists the 5 newest seller accounts waiting for approval, with or without a store; a vendor leaves it once approved or rejected. The vendor tiles now count seller accounts, so "Pending approvals" matches the Pending Approvals list.
- 16-12-2026: every Admin and Seller panel screen shares one look: summary figures use the `<x-panel.stat-card>` component; cards, tables, badges and buttons are coloured in `public/assets/css/zooneone-panel.css`. Status colours stay on the enums.
- 16-12-2026: admin Marketplace Categories has no parent category; Subcategories is its own list and form (`/admin/subcategories`) where the marketplace category is required. Each list imports and exports its own level. The sidebar highlights exactly one link, filtered links included.
- 16-12-2026: browser-test fixes. Panel stock comes from a product's variations/portions (and the stock switch moves them all); re-approving a store restores its open/closed switch; service stores are not asked for a delivery type; home "Popular products" shows products and food, not services; a product's reviews include its variations'; payment mode, plan-paid, refund and unknown-pincode messages now state the real position. An order paid online can still be refunded only in full. A pincode missing from the list is accepted only when an all-India store serves it; the full list is loaded with `php artisan pincodes:import <csv>`.
- 16-12-2026: image uploads. Banner hint corrected to the real hero frame: mobile 1080 × 810 px (4:3, was 720 × 1280), desktop unchanged. New minimum picture sizes: desktop banner 800 × 600, mobile banner 640 × 480, store cover 900 × 300, coupon image 600 × 300; maximum file sizes are unchanged. A file that fails to upload shows its field's own limit and blocks saving until it is replaced or removed. Logo and favicon errors show under their fields, and the form summary counts fields. Mail settings refuse a host that is not a server name or IP. Admin can activate a coupon that admin deactivated; it is recorded in the store's history.
- 16-12-2026: completed service bookings now count in commission and platform revenue on the admin dashboard, the Reports overview and the Commission report tiles, and in the seller's Earnings (commission had read 0). Earnings "Sales" is what customers paid, delivery and visit fees included, so sales less commission is what the store earned. Dashboard "Active stores" and "Active listings" count only what customers can open now; its tiles open the matching filtered lists, and the catalogue tiles have no link (point 99). A wrong custom period in the address shows its message. Store screens name the commission slab really charged; settlements count orders and bookings apart. Point 79 has one definition (`App\Models\Concerns\EarnsCommission`): a delivered order or completed booking is earned, an open one estimated, a cancelled, declined, rejected or refunded one not earned. Sales, Commission, Sellers, Category sales and the overview count both kinds; Products and Customers stay orders only and say so. The Bookings report shows no commission or earning on a cancelled booking.
- 16-12-2026: uploaded photos show on the product page when a variation with its own photo is chosen, on the customer order screens, favourite stores (logo, then cover) and the seller item lists. Admin and Seller panels use one spacing scale, set in `public/assets/css/zooneone-panel.css`: 28 px above the first block, 20 px between cards, tiles and alerts.
- 16-12-2026: seller KYC documents are no longer locked: the seller can add, view, edit and delete every document at any status (this replaces the earlier replace-only and verified-lock rules); an edited document returns to "Awaiting check", and every add, edit and delete is in the account history.
- 16-12-2026: public places on `/places` come from Google (Places API (New), key `GOOGLE_MAPS_API_KEY`) at the owner's request; the earlier open map source is removed. Without a key, or when Google gives no answer, the page offers Google Maps links and the free map. Google's place data is never cached.
- 16-12-2026: browser-test fixes, part 2. A cancelled or declined booking says what happened to its money on the customer, provider and admin screens (not charged, not paid, refunded, or refund still owed; a refused refund is logged and no longer breaks the page). Viewed, saved and favourite times are stored on the same IST clock as every other column; older rows are unchanged. Variation and category images use the shared upload guard. Order details has "Pay now". A quotation booking reads "Price on quotation" until a price is accepted. Admin order and booking lists show no commission on rows that earned none. The settlement preview lists completed bookings. A bad date in a list address is ignored. Service bookings cannot be reviewed yet (needs `reviews.booking_id`), so the invitation to review is removed.
- 16-12-2026: customers are no longer blocked. Owner's rule: keep the customer's history; when they returned 5 or more delivered store orders in a row, the seller of their next new order sees "This customer returned their last 5 orders" (the true number) in Incoming orders and on the order, and decides to accept or reject; nothing is rejected or delayed automatically. Counted across all stores, newest delivery first: an approved or resolved request is a return; an open request, or an order still inside the return window, is skipped; an order kept past the window, or whose request was rejected, ends the run. One definition and threshold: `App\Support\ReturnStreak`. The seller sees only the number, the customer sees nothing. Admin's customer page lists the returns and the current run; accounts blocked earlier get "Allow sign-in again". This replaces customer blocking and settles the "Blocked customer message" owner decision: no message is needed.
- 16-12-2026: wide admin and seller tables fit their card at 1366 px: related columns share one cell, every column still sorts, searches and exports, and the action buttons stay in view when a table scrolls. Panel footer, page titles, mails and invoices use the business name from Business settings, never the framework name. The product page shows the store logo in the seller box.
- 16-12-2026: uploaded photos show on the product page when a variation with its own photo is chosen, on the customer order screens, favourite stores (logo, then cover) and the seller item lists. Admin and Seller panels use one spacing scale, set in `public/assets/css/zooneone-panel.css`: 28 px above the first block, 20 px between cards, tiles and alerts.
- 16-12-2026: picture uploads accept up to 10 MB (PDF papers still 4 MB) and are reduced automatically: every stored picture is under 1 MB, upright and without camera or GPS details, at 800 to 2400 px by use (`app/Pictures`). Favicon rule unchanged. Older pictures: `php artisan pictures:reduce-stored --dry-run`, by hand only, after a backup. Live PHP needs `upload_max_filesize=12M`, `post_max_size=100M`, `memory_limit=256M` (128M works for 12 MP JPG photos), `max_execution_time=120`.
- 16-12-2026: Add Store asks for one marketplace category only; "More categories" is removed from the form and ignored if sent. Existing stores keep their further categories, and categories can still be added on the store's own page.
- 16-12-2026: refunds work product by product. Owner's rule: "refund is store wise product wise full refund, if he purchase 3 products from different stores, if one product is damage only that product is full refund". Approving a request gives back exactly what the customer paid for the requested products and quantity (GST included, less the coupon share); admin sees the amount and cannot change it. A part of a quantity is rounded down to whole paise. Paid online, that amount goes back through the gateway against the original payment, once; cash orders follow the same rule and the money is handed back outside the panel. Only those products' store earning and commission are reversed, so the dashboard, reports, earnings, settlements and wallet count what is left. The order stays Delivered and names the refunded products; it becomes Refunded only when the whole order is. The invoice lists what was refunded. This replaces "an order paid online can be refunded only in full". Service bookings keep their full refund. Defaults awaiting the owner's confirmation: the delivery fee is returned only when the whole store order is refunded; refunded products do not go back to stock by themselves; an order already settled to the store cannot be refunded here; an order still takes one refund request, so every damaged product must be in it (a later second request needs a database change).
- 16-12-2026: when a customer accepts a quotation or a revised price, the booking's commission and provider payout are worked out again on the agreed price (after the coupon, without GST and the visit fee) at the rate the booking was placed at; new bookings now leave GST out of the commission base too, as orders do. `php artisan bookings:check-money` lists, without changing them, bookings whose figures do not match.
- 16-12-2026: no screen, export, import sample, email or message shows machine text: stored keys are shown through `App\Support\FieldLabel` ("Business type", "Price (₹)", "IFSC"), fields in refused forms are named the same way, and imports accept both the readable heading and the old key. `MachineText*SmokeTest` opens every screen to keep it so.
- 16-12-2026: a valid 6-digit pincode a seller enters (store address or Sales coverage) is always accepted; a new one joins the Pincodes list with its city and state and no map location, so no distance is shown until `php artisan pincodes:import <official CSV>` supplies it. Customers find stores and their items by typing a pincode in the search bar or location box, else see "No seller is available for pincode X yet."
- 16-12-2026: browser-test fixes, part 3. An approved seller who edits or deletes a verified KYC paper keeps the panel for open work while the stores stay hidden (`app/Support/SellerPanelAccess.php`); nearby searches name the pincode, city and state; services cannot go in the cart; "Next step" follows the booking status; no commission is shown until a quoted price is accepted.
- 16-12-2026: bank details on /seller/kyc: a refused save keeps the typed account number, a corrected field loses its message, spaces and hyphens are removed, and a save stays on the page and says so; password forms say when their boxes were cleared.
- 16-12-2026: the seller KYC screen lists each document with a thumbnail or icon, its status and worded View, Edit, Delete and Add buttons, under "N of 5 required documents verified"; a store's FSSAI licence uses the same row. Shared pieces: `x-panel.document-row`, `x-panel.action-button`, `x-panel.file-drop`. Row buttons in every list are 34px with a 16px icon.
- 16-12-2026: a customer can review a service once its booking is completed: one review per booking (`reviews.booking_id`, unique), from My Bookings or Reviews & Ratings, moderated and counted like product reviews (4★ and up at once, lower ones after an admin's check). The service page shows its own reviews and average; admin review lists name the order or booking, and sellers get a read-only Reviews list of published reviews. This replaces "service bookings cannot be reviewed yet".
- 16-12-2026: Add Store always offers Product, Food and Service; a business type without an active marketplace category says so beside the category box instead of being hidden.
- 16-12-2026: a provider cannot change the price of a booking the customer has already paid for online, only propose a new time; an older price proposal on such a booking is accepted at the price already paid (`BookingPaymentPosition::priceIsFixed()`).
- 16-12-2026: every category and subcategory dropdown (Add Store, the store page, item, food and service forms, admin forms and list filters) has a search box in its open list: `Field::select(...)->searchable('category')`, `Filter::select(...)->searchable('category')` or `x-panel.search-select`. Add Store also searches a long list of subcategories. The server checks the chosen category as before.
- 16-12-2026: every customer page shares one page frame (the shell's `.wrap` margins and a 22 px breadcrumb gap, set in `public/assets/customer/chrome.css`); the service page and the other two-column pages stack on phones, side cards stick below the header (`--sticky-top`), the search box moves to its own row from 1050 px down, and buttons and fields are at least 40 px high on phones.
- 16-12-2026: an order takes several refund requests, one open at a time (owner's decision; replaces "an order still takes one refund request"). A later request covers only products and quantities not refunded, replaced or rejected before; a product whose request was rejected stays closed. Each request has its own gateway refund, Razorpay key and wallet entry, and together they never exceed what was paid; split quantities add up to the exact price. When nothing of the order is left, it becomes Refunded and the delivery fee goes back with that last refund. Rule: `App\Support\Refund\RefundableProducts`.
- 16-12-2026: pictures and documents open in one popup on the same page in both panels and the storefront (zoom, rotate, previous/next; PDFs inside it with "Open PDF"), never a new tab: give a link `data-viewer`, or use `x-viewer.thumb`. Private files stream only through `app/Support/PrivateFile.php`.
- 16-12-2026: Chrome-test fixes. The subcategory export is headed "Marketplace category slug" (import takes that and the older `parent_slug`); an IFSC is cleaned of spaces and put in capitals before it is checked (`App\Support\IfscCode`); every customer page, its browser title, the payment popup and the vendor sign-in pages take the business name from Business settings (`BusinessName::current()`, never typed into a page); Reject on the KYC cards is a button the size of Verify.
- 16-12-2026: a booking can be started and completed only from its booked day (IST), any time that day; the Actions refuse earlier and the screen says from when. Searches treat `%` and `_` as plain text (`App\Support\LikePattern`, for every list and storefront search). Checkout names the chosen option of each line. A pickup order's "Dispatched" step reads "Handed over" (`Order::statusLabel()`; the status itself is unchanged). The 404 page has the storefront look and opens without the database.
- 16-12-2026: final Chrome-test fixes. In every panel list the pressed heading decides the order and the screen's default sort applies until then (`Crud\Concerns\SortsRows`; a repository's own order is dropped); an empty list says "Nothing matched your search or filters." when one is set. A sold-out product keeps its page ("Out of stock", no buying; `findForItemPage()`) but stays out of every list; anything hidden for another reason is still 404. Refund lists show what approving gives back now, and the refunded amount once approved (`RefundRequest::refundFigure()`). An order refunded whole, cancelled or rejected shows the seller a payout of 0.00.
- 16-12-2026: dynamic attributes checked end to end. Changing the subcategory on Add item also clears the variation options chosen so far (prices and stock stay); an option of another subcategory is refused. A panel form scrolls to the first invalid field on screen, the inputs inside a view field included (`Field::errorPrefixes()`). A listing card of a variable product says "Choose Option" and opens the product page. The service page shows the filled attributes under About service. Long attribute values wrap and keep their line breaks; a variation name over 40 characters ends at a word with "…". Panel messages are shown in full.
- 16-12-2026: Plan Coupons (admin, Subscriptions menu): a discount ZooneOne gives a seller on a subscription plan; not a store coupon. Percent or flat, all or chosen plans, IST start and end days, total and per-seller limits (all stores of a seller share one). Checked when applied and again under a lock when the payment starts; one use is then held for 30 minutes (a bank transfer: until admin decides) and counted only when the plan is activated. `seller_subscriptions.price` stays what is really paid, with `coupon_code` and `coupon_discount` beside it, so revenue needs no change. Plan prices carry no GST. Full cover starts the plan without a gateway; less than ₹1.00 left becomes ₹1.00. A renewal pays the plan's own price.
