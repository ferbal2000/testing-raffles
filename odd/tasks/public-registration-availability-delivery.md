# Public registration availability — delivery
Deliver issue #134 and activate the verified preview without changing its branch, data or services.
Base `da2918f`; branch `feat/public-registration-availability`; strategy `feature-branch-chain`; isolated Docker/Pest verification, RDD OFF; forecast ~560 authored lines including delivery tracking, sliced by behavior.

## Specs
S1. Original scope: "Perfecto, hagamos esa mejora chica. El resto documentalo para analizar y mejorar mas adelante. Luego de esta tarea vamos a pasar al panel de usuario, login, registro y participacion en un sorteo, comunicaciones, etc". Check: deliver three-state public availability and date clarification, retain deferred documentation; do not implement the next product area.
S2. Closure request: "Avancemos hasta cerrar esta tarea". Selected "Entrega completa y activar preview (recomendado)": "Activar solo los archivos verificados y completar GitHub, preservando datos, servicios, ramas y cambios locales ajenos." Check: baseline-safe scoped activation, verified GitHub CI/merge and issue closure; no cleanup of unrelated state.
S3. Selected "Cadena sobre rama integradora (recomendado)": "PRs chicos hacia una rama de la mejora y un PR integrador final hacia main; pruebas y documentación acompañan su comportamiento." Check: draft tracker/no merge until children integrated; sequential children with bounded diffs and exact-head CI.
S4. Authorized target and session: "github.com/ferbal2000/testing-raffles, usando la cuenta actual sin cambiarla". Check: target-bound GitHub operations with existing account; preserve credentials and identity.

## Tasks
T1 | S1-S2 | parent | done | Three verified public files activated; baseline/hash/HTTP checks passed; source commit: pending T2.
T2 | S1,S3-S4 | parent | in_progress | Prepare work-unit commits with tests/docs, draft tracker and child PRs; commit: pending.
T3 | S1-S4 | parent | pending | Verify child/final CI, integrate chain, merge tracker, verify main tree and issue closure; commit: pending.

## Log
L1 (2026-12-22): User request verbatim: "Avancemos hasta cerrar esta tarea".
L2: User selected S2 and S3 options in the questionnaire that explicitly included commit, push, PR, CI, merge, issue134 closure, current-account target and optional preview activation. Full delivery and activation are now authorized; earlier no-publish/no-activation boundary is superseded for this feature only.
L3: Implementation evidence: Engram #2202 and openspec/changes/archive/2026-12-22-public-registration-availability/verification.md. Full isolated PHP suite exit0:536 tests/3596 assertions13.95s (496 missing-scratch-env warnings); focused33/259 exit0, parent repeat1.03s. Change validation/archive pass. Stable detail/catalog strict each retain identical base-only >500-character paragraph warnings, reproduced against HEAD. No JS/CSS changes or frontend build/browser run. Risk:none (both helper consumers are requested public surfaces); RDD globallyOFF, facade assessment unavailable/untracked scope and inconsistent on-state, no review started.
L4: Fresh remote main=local base da2918f, issue134 OPEN/approved enhancement/type:feature, no open PRs. Preview d0772be deliberately retains nine modified admin views/three navigation files and unrelated untracked note. No data/service changes. Own test database/network from implementation already removed. One honest slicing pass will keep each behavior with its tests/docs; ~400 lines is advisory, no size-exception policy inferred.
L5: Activation copied only app/Http/Controllers/Public/RaffleController.php, resources/views/public/raffles/show.blade.php and lang/es/public-raffles.php after all three preview originals matched main baseline. SHA256 source=preview3/3; backup /tmp/raffles-availability-preview-backup-9jqu610j preserves originals/status. Public catalog HTTP200 (seven detail links); one existing detail HTTP200 with date note, exactly one of three availability messages and matching form visibility. No POST/submission, service restart, DB writes or branch switch. Preview branch/HEAD and unrelated files preserved.
