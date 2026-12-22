# Raffle product prize

## Why

The admin catalog is ready; the next slice associates one catalog product as a raffle prize and preserves what participants were offered when the raffle was published.

## What Changes

- Allow admins to choose or clear one product while a raffle is a draft.
- Require a prize on publication for raffles created after this feature; preserve pre-existing rows.
- Atomically freeze product name, description, reference price and optional image on publication.
- Show frozen name, description and image on the existing published-only public detail; price stays admin-only.
- Document the separate future maximum of ten product images without implementing it.

## Impact

Raffle create/edit/publication, private prize snapshots, admin forms, public detail/image, and associated feature tests. No change to draws, participation, winners or catalog-management access. No rollout or data migration on the running development instance is authorized.
