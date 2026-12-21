# Admin Product Catalog Specification

## Purpose

Define the administrative product catalog prerequisite from approved issue #120: authenticated administrators list, create, and edit non-monetary products with a name, optional plain-text description, optional uploaded image, and a required positive USD reference price. Products are not linked to raffles, draws, winners, or a public catalog in this change.

## ADDED Requirements

### Requirement: Admin-only product catalog access

The system MUST expose the admin product catalog only on the admin host for authenticated admins: `GET /products` for listing, `GET /products/create` and `POST /products` for creation, and `GET /products/{product}/edit` and `PATCH /products/{product}` for editing. Unauthenticated requests MUST follow the existing admin authentication behavior. Public users and guests MUST NOT access product management operations.

#### Scenario: Authenticated admin opens the product catalog

- GIVEN an authenticated admin session on the admin host
- WHEN the admin requests `GET /products`
- THEN the system returns the admin product list

#### Scenario: Guest or public identity is rejected from product management

- GIVEN the requester is a guest or authenticated only on the public identity boundary
- WHEN the requester targets any admin product management route
- THEN the system applies the existing admin authentication behavior
- AND no product is created, updated, or disclosed

#### Scenario: Product management routes are admin-host only

- GIVEN the request targets the public host
- WHEN the requester attempts to reach a product management route
- THEN the product management route is not exposed on the public host

### Requirement: Admin navigation exposes the product catalog

The system MUST provide an authenticated admin home entry point linking to `GET /products`. The existing raffle entry point MUST remain available and unchanged.

#### Scenario: Admin home links to products and keeps the raffle link

- GIVEN an authenticated admin opens the admin home
- WHEN the page is rendered
- THEN the page shows a product catalog entry point linking to `GET /products`
- AND the existing raffle entry point still links to `GET /raffles`

### Requirement: Admin product list

The system MUST list persisted products with each product's name, formatted USD reference price, and an edit entry point to its edit form. The list MUST show an explicit empty state when no products exist and MUST NOT expose a deletion control.

#### Scenario: Persisted products appear in the list

- GIVEN persisted products exist
- WHEN an authenticated admin opens `GET /products`
- THEN each product is listed with its persisted name and formatted USD reference price
- AND each row provides an entry point to that product's edit form
- AND no deletion control is shown

#### Scenario: Empty product list

- GIVEN no products exist
- WHEN an authenticated admin opens `GET /products`
- THEN the system shows an explicit empty state instead of an empty table

### Requirement: Admin product create and edit flows

The system MUST let authenticated admins create and edit products through server-rendered forms. A successful create or edit MUST persist only the approved fields and redirect to the product list with scoped success feedback. Invalid input MUST return to the form with validation errors and old input without persisting changes. Editing MUST NOT allow changing unapproved product attributes.

#### Scenario: Admin creates a product

- GIVEN an authenticated admin submits a valid name, optional description, and valid USD reference price without an image
- WHEN the create request is processed
- THEN the product is persisted with those approved fields
- AND the system redirects to the product list with scoped create-success feedback

#### Scenario: Admin edits a product

- GIVEN a persisted product exists
- WHEN an authenticated admin submits valid updated approved fields
- THEN only the approved product fields are updated
- AND the system redirects to the product list with scoped update-success feedback

#### Scenario: Invalid submission preserves input and changes nothing

- GIVEN an authenticated admin submits invalid product data
- WHEN the create or edit request is validated
- THEN the system returns to the form with validation errors and old input
- AND no product is created or changed

#### Scenario: Unapproved attributes are not writable

- GIVEN an authenticated admin submits extra fields such as publication, visibility, or raffle association data
- WHEN the create or edit request is processed
- THEN those unapproved attributes are not persisted or exposed as product behavior

### Requirement: Product name and optional plain-text description

The system MUST require a product name of at most 100 characters and MUST allow duplicate product names. The description MUST be optional plain text of at most 5000 characters; absent or blank input MUST be accepted as no description. Authored markup in product text MUST render as literal text rather than interpreted markup.

#### Scenario: Duplicate product names are allowed

- GIVEN an existing product has a name
- WHEN an admin creates another product with the same name
- THEN both products persist independently

#### Scenario: Name length boundary is enforced

- GIVEN an admin submits a name longer than 100 characters
- WHEN the create or edit request is validated
- THEN the request is rejected with a validation error and no product change

#### Scenario: Description is optional and bounded

- GIVEN an admin omits the description or submits it blank
- WHEN the product is saved
- THEN the product persists without a description
- AND GIVEN an admin submits a description longer than 5000 characters
- THEN the request is rejected with a validation error and no product change

#### Scenario: Authored markup renders as plain text

- GIVEN a product contains HTML or script-like text in its name or description
- WHEN the product list or form renders that text
- THEN the text is displayed literally and no authored markup is interpreted

### Requirement: Required positive exact USD reference price

The system MUST require a USD reference price that is strictly greater than zero, at most 99999999.99, and has at most two decimal places. The submitted value MUST be an unsigned decimal string using a dot decimal separator; zero, negative, scientific notation, comma separators, extra decimal places, non-numeric values, and values above the maximum MUST be rejected. The price MUST be persisted exactly as an integer amount of USD cents and MUST NOT use binary floating-point storage or arithmetic. The product list and forms MUST display the price as a USD reference value with two decimal places. The price is a reference value only; it MUST NOT represent a payment, checkout amount, cash prize, or currency conversion.

#### Scenario: Valid reference prices are accepted and persisted exactly

- GIVEN an admin submits a valid decimal price such as `0.01`, `1`, `1.5`, `1234.56`, or `99999999.99`
- WHEN the product is saved
- THEN the price is stored as the exact corresponding integer amount of USD cents
- AND the displayed reference price shows USD with two decimal places

#### Scenario: Zero and negative prices are rejected

- GIVEN an admin submits `0`, `0.00`, `-1`, or `-0.01`
- WHEN the product is validated
- THEN the request is rejected with a validation error
- AND no product is created or updated

#### Scenario: Non-decimal or out-of-range price formats are rejected

- GIVEN an admin submits a scientific value such as `1e3`, a comma value such as `12,34`, an extra-decimal value such as `1.234` or `99999999.991`, a non-numeric value, or an amount above `99999999.99`
- WHEN the product is validated
- THEN the request is rejected with a validation error
- AND no product is created or updated

#### Scenario: Existing prices survive rejected edits

- GIVEN a persisted product has a valid USD reference price
- WHEN an admin submits an invalid price for that product
- THEN the product retains its stored price and other stored fields unchanged

### Requirement: Optional product image upload and replacement

The system MUST allow creating a product without an image and adding an image later through edit. Authenticated admins MUST be able to upload and replace a product image. Accepted images MUST be JPG, PNG, or WebP content, must not exceed 2 MiB, and must not exceed 4096 pixels in either width or height. Invalid file type, content, size, or dimensions MUST be rejected with validation errors without changing the product or its existing image. No image-removal or product-deletion action is required.

#### Scenario: Create without an image and add one later

- GIVEN an admin creates a product without uploading an image
- WHEN the product is saved
- THEN the product persists with no image
- AND GIVEN the admin later edits that product with a valid image upload
- THEN the image is stored and associated with that product

#### Scenario: Admin replaces a product image

- GIVEN a product already has an image
- WHEN an authenticated admin uploads a new valid image on the edit form
- THEN the product references the new image after the change commits
- AND the old image remains valid until that database commit succeeds

#### Scenario: Invalid image uploads are rejected without partial changes

- GIVEN an admin uploads an unsupported file type, a file over 2 MiB, or image dimensions over 4096×4096 pixels
- WHEN the create or edit request is validated
- THEN the request is rejected with validation errors
- AND no product is created or changed and any existing image remains unchanged

### Requirement: Product images are private and served only to admins by product identity

The system MUST store product images on a private filesystem disk with no public storage link, no public URL, and no public temporary URL. The application MUST generate opaque storage keys and MUST NOT use user-controlled paths, disk names, or original filenames for storage or retrieval. The system MUST expose an admin-authenticated image response at `GET /products/{product}/image` on the admin host, addressed only by numeric product identity, using the stored validated image content type. Requests for a product without an image MUST return not found, and guests, public identities, and callers on the public host MUST NOT retrieve product images.

#### Scenario: Admin retrieves a product image by product identity

- GIVEN a product has a stored image
- WHEN an authenticated admin requests `GET /products/{product}/image` on the admin host
- THEN the system returns that product's image with its validated content type
- AND the response does not disclose an internal storage path

#### Scenario: Missing image returns not found

- GIVEN a product has no stored image
- WHEN an authenticated admin requests its image endpoint
- THEN the system returns not found

#### Scenario: Guest, public identity, or path-based request is denied

- GIVEN the caller is unauthenticated, authenticated only on the public boundary, or attempts to supply a file path or storage disk instead of the product route identity
- WHEN the caller targets product image retrieval
- THEN the system denies access using the existing admin authentication behavior or rejects the request
- AND the image is not served from public storage

### Requirement: Image storage and replacement are safe

Image writes MUST be atomic with the database change from the caller's perspective: a storage failure MUST NOT create or update a product, MUST NOT report success, and MUST preserve any existing image. On replacement, the old image MUST remain referenced and available until the database commit succeeds, and the old file MUST NOT be deleted before that commit. If the database change fails after a new file is written, the previous product and image MUST remain unchanged and any unreferenced new file MUST be cleaned up on a best-effort basis. A text-only edit MUST preserve the existing product image without storage changes.

#### Scenario: Storage failure on create persists nothing

- GIVEN an admin submits a valid product create request with an image
- WHEN writing the image to private storage fails
- THEN the system returns a failure response without success feedback
- AND no product row or partial image association is persisted

#### Scenario: Storage failure on replacement preserves the old image and fields

- GIVEN a product has an existing image and stored fields
- WHEN an admin submits valid field changes with a new image and writing the new image fails
- THEN the system returns a failure response without success feedback
- AND the product fields and existing image remain unchanged

#### Scenario: Failed database commit preserves the committed image

- GIVEN a valid replacement image was written under a new key
- WHEN the database update or commit fails
- THEN the previous product image reference and fields remain committed and available
- AND the new file is not referenced by the product

#### Scenario: Old image is removed only after a successful commit

- GIVEN a product image replacement is prepared
- WHEN the database commit has not yet succeeded
- THEN the old image file remains present and referenced
- AND WHEN the commit succeeds
- THEN the product references the new image before the old file is cleaned up

#### Scenario: Text-only edit preserves the existing image

- GIVEN a product has an existing image
- WHEN an admin edits only its name, description, or reference price without uploading a replacement
- THEN the stored image reference and file remain unchanged

### Requirement: Server-rendered accessible admin interface

The admin product catalog MUST use server-rendered Blade views following the existing admin layout and Tailwind utility conventions with Spanish application copy. Form controls MUST have associated labels and accessible validation error output, and product list/create/edit behavior MUST work without JavaScript or styling-dependent logic. This change MUST NOT introduce a dedicated visual redesign.

#### Scenario: Admin completes the catalog flow with server-rendered forms

- GIVEN an authenticated admin uses the product list, create, and edit pages without JavaScript
- WHEN the admin submits valid and invalid forms
- THEN the flows behave through server-rendered requests
- AND form labels and validation errors are available to assistive technology
- AND the interface inherits existing admin presentation without a redesign

### Requirement: Deferred product scope and unchanged boundaries

This change MUST NOT add product deletion, public product routes, raffle associations, prize bundles or sets, stock, fulfillment, payments, checkout, cash redemption, or currency conversion. It MUST NOT change raffle lifecycle, registration, draw, or winner behavior, or the existing admin/public host, guard, session, or route boundaries. Existing admin raffle routes and public routes MUST remain registered and behave as before after product routes are added to shared admin route registration.

#### Scenario: Public product exposure is not introduced

- GIVEN the public host or a public identity
- WHEN the system is inspected after this change
- THEN no public product catalog, detail, or image route exists
- AND no product data is exposed publicly

#### Scenario: Raffle and winner behavior remains unchanged

- GIVEN persisted raffles, registrations, or draw results exist
- WHEN an admin lists, creates, or edits products
- THEN raffle lifecycle, registration, draw, and winner data and behavior remain unchanged
- AND no raffle-product association is created

#### Scenario: Existing admin routes remain intact after shared registration changes

- GIVEN product routes have been added to the admin route registration
- WHEN existing admin routes such as home, raffle list, raffle create, raffle edit, registration, or draw pages are exercised
- THEN they remain registered and behave as before
- AND guest requests to existing admin routes retain the existing admin authentication behavior
