# Prize snapshots

## State and compatibility

Add nullable raffle product selection and an internal prize-required flag. Existing rows receive false; the database default for future rows is true. Requests cannot set this flag. Existing fixtures explicitly model legacy rows; new behavior is tested via HTTP creation and raw default inserts. New drafts may omit or clear their selection; publication requires a product. Omitted edit fields preserve selection for previous clients. Non-draft submissions carrying prize selection fail atomically while title/date-only edits retain prior behavior.

## Atomic publication

Lock raffle, recheck draft status, then lock selected product. Create one unique raffle-owned snapshot and change status in one transaction. Snapshot values are not request-writable. Preserve transition error behavior. Missing/invalid source image prevents publication; no partial snapshot/status change. Product replacement implicitly locks its row, so publication sees a coherent committed product. Concurrent draft edits acquire the same raffle lock.

## Images

Store an optional bounded image as base64 text in the database snapshot. This consciously trades database/backup size (~2.8 MiB maximum encoded per prize) for atomic rollback and independence from mutable product file cleanup. Recheck content MIME, 2 MiB and 4096px bounds before freezing. No filesystem write/cleanup or additional serving disk is needed. Do not eager-load image bytes on list/detail pages. A public raffle-scoped numeric route loads only the snapshot belonging to a currently published raffle, revalidates safe content type, and returns nosniff/no-store bytes. No product path, price, identity data or private catalog route is made public. Closed/draft/missing snapshots return 404.

## Deferred work

Product galleries up to ten total images remain a separate refactor. Image order/cover/removal and preservation of existing images need later definition. No bundles, stock, multiple winners, catalog deletion, public product pages or visual redesign.
