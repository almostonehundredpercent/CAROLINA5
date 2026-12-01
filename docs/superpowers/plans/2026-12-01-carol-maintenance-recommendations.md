# CAROL maintenance recommendations and repair tracking

## Goal

Implement evidence-based CAROL recommendations for repeated maintenance, then keep inspection and repair on the same work order through verified closeout and cost posting. Preserve the current dashboard layout: the pending recommendation stays a compact rectangle inside the existing Recommendation area, and repair closeout uses a modal.

## Scope and constraints

- Use local, transparent rules to group similar maintenance and repair notes across rooms over 30 days.
- Keep the existing same-room recurring-maintenance signal while adding cross-room matches.
- Persist recommendations so refreshes do not create duplicate drafts. Staff can Apply or Discard.
- Applying creates scheduled inspection work orders for every affected room atomically, honoring existing booking and room-block conflict checks.
- Keep each inspection order open through repair. Capture confirmed cause, repair performed, actual cost, and source at completion.
- Deduct the actual cost from Business Funds, Personal Funds, Donation, or Other; keep an auditable ledger tied to the work order and room. Configure opening balances in Inventory & Operations → Funds.
- Scope all UI and CSS changes to CAROL and its repair modal. Do not change surrounding cards, grid, navigation, or global styles.
- Build and show a local visual preview. Do not deploy before the user reviews it.
- Do not add or run tests unless requested; verify through code review and the requested local preview.

## Implementation tasks

### 1. Persist CAROL maintenance drafts and evidence matches

**Files:** new migration(s); new classifier/recommendation service under `app/Services`; `app/Services/OperationalDecisionSupport.php`; a new or existing admin model/controller; `routes/web.php`.

1. Add persisted recommendation records with category, stable evidence signature, status (`pending`, `applied`, `dismissed`), confidence, cause/inspection copy, and affected source work-order IDs. Add a relation/pivot only if needed to preserve evidence snapshots.
2. Implement deterministic text normalization and a small supported symptom catalog (starting with water/leak/damp, plus only categories supported by current notes). Include source dates, room IDs, and evidence snippets; never label an inference as confirmed.
3. Scan maintenance/repair work orders from the previous 30 days. Generate a cross-room draft when the same supported category is present in at least two active rooms. Avoid duplicate drafts by stable signature; update a pending draft when its evidence set changes. Keep the existing same-room threshold and signal behavior intact.
4. Return pending CAROL drafts to the dashboard recommendation presenter without changing its other signal types.

**Review:** inspect matching queries, status transitions, and duplicate prevention against the design spec. No new automated tests in this pass.

### 2. Apply or discard a draft and schedule inspections

**Files:** CAROL decision-support controller/service; `routes/web.php`; existing room-work-order creation logic in `app/Http/Controllers/InventoryOperationsController.php`; relevant request validation and views.

1. Add authorized Apply and Discard actions for persisted CAROL drafts. Discard changes only the draft status.
2. Provide one schedule input per affected room in the in-card review flow, retaining the current dashboard page and surrounding layout.
3. Recheck booking and room-block conflicts for every room at submit time. If any conflict exists, return the conflict details and create no work orders.
4. If all schedules are clear, create all inspection work orders and their room blocks in one database transaction, link them to the CAROL draft, then mark it applied.
5. Keep generated work orders as maintenance orders and store the matched issue/evidence summary in their notes. Do not deduct or estimate costs on Apply.

**Review:** trace authorization and transactional rollback paths; ensure a failed schedule leaves neither partial orders nor an applied draft.

### 3. Add same-order inspection and repair closeout with fund ledger posting

**Files:** migration(s); `RoomWorkOrder` model; `app/Http/Controllers/InventoryOperationsController.php`; work-order views/partials; fund transaction model/service.

1. Add optional verified-cause, repair-performed, completed-at, and cost/source references to work orders where suitable; add fund-account/opening-balance and append-only transaction storage for the four source labels.
2. Let staff update the same inspection order with findings and repair details; do not make a second repair order for the same CAROL path.
3. Add a focused modal closeout form for maintenance and repair orders. Require cause, work performed, actual nonnegative cost, and one of the four sources. Allow supplier/receipt details when available. Keep historical completed work valid with unknown fields.
4. In one DB transaction, save the closeout, create at most one repair expense transaction per order, and update the selected source balance. Make repeat submission idempotent; show a negative resulting balance if the real cost exceeds available funds.
5. Restrict any time-based auto-completion to cleaning orders so maintenance and repair remain open until closeout is recorded.

**Review:** follow the completion path from modal submission through ledger posting; inspect duplicate submission and rollback handling. No balance deduction occurs before completed repair data is submitted.

### 4. Add fund balances and transaction history under Inventory & Operations

**Files:** `app/Http/Controllers/InventoryOperationsController.php`; inventory operations views/partials; fund account and transaction models/services; `routes/web.php` if a separate endpoint is required.

1. Add a Funds section within the existing Inventory & Operations workspace, gated by the existing inventory permission.
2. Let Organization Admin configure opening balance and effective date for Business Funds, Personal Funds, Donation, and Other; do not seed invented amounts.
3. Show current balances and a transaction history with date, amount, source, room, work order, CAROL draft (when applicable), staff member, supplier, and receipt reference.
4. Include inventory purchases with recorded cost/source after the opening date in balances and history without duplicating repair transactions. Treat older purchases as represented by the opening balance; purchases without known cost do not change a balance.

**Review:** reconcile displayed balances against opening amounts, post-opening inventory costs, and repair expenses using hand-calculated examples.

### 5. Update CAROL presentation in the existing Recommendation area only

**Files:** `resources/views/admin/admin_dashboard.blade.php`; `resources/views/admin/partials/carol-recommendation-deck.blade.php`; `public/js/carol-recommendations.js`; CAROL-scoped stylesheet(s) and modal partials.

1. Replace the old “confirm to review recent entries” maintenance prompt with a compact rectangular evidence card in the existing Today → Recommendation section.
2. Display affected rooms, likely issue/cause, confidence, dated note evidence, suggested inspection, and Apply/Discard controls. Keep the card’s border, width, and placement consistent with the reference; do not modify sibling cards or dashboard grid styles.
3. Show per-room schedule review inline or in the existing card area without redirecting to another page.
4. After Apply, show work-order progress in place. Open the repair-result/cost form as a modal from the order when staff close it out.
5. Keep all selectors/styles namespaced to CAROL; preserve existing non-maintenance CAROL recommendations.

**Review:** compare the rendered Today page before/after and confirm only the CAROL area changes. Check narrow viewport behavior and keyboard operation for the modal as part of visual review.

### 6. Run local visual review and prepare handoff

1. Run the application locally with representative Rooms 4 and 5 leak notes and existing dashboard data; do not alter production or deploy.
2. Capture the pending rectangular card, inline schedule review, applied work-order state, and closeout modal. Confirm the rest of the dashboard matches the current UI.
3. Walk through Apply, conflict rejection, Discard, closeout, and fund-history screens using the local app. Verify the cost appears once under the selected fund and links back to its work order.
4. Present the preview to the user for review. Deploy only after their explicit review/approval of that local preview.

### 7. Keep CAROL inspection and repair actions in Today dialogs

**Files:** `resources/views/admin/partials/carol-recommendation-deck.blade.php`; `public/js/carol-recommendations.js`; `public/css/frontdesk.css`; `app/Http/Controllers/InventoryOperationsController.php`.

1. Preserve the existing rectangular CAROL recommendation card on Today. Replace the expanding inline inspection schedule with a native dialog opened by Apply suggestion.
2. After applying, keep the Today route open and render each active work order inside the same CAROL card. Add an in-place Start inspection action for pending orders.
3. Add a Record repair action for in-progress orders. Open a focused dialog with verified cause, repair performed, actual cost, source (Business Funds, Personal Funds, Donation, or Other), and optional supplier/receipt fields.
4. Submit schedule, start, and closeout actions asynchronously. On success, refresh the same Today route so the card reflects saved work-order and fund-ledger state. On validation or conflict, show the error inside the open dialog or card without navigation.
5. Scope styling to the Today CAROL card/dialog. Verify both dialogs visually and confirm the card and neighboring dashboard cards retain their current geometry. Do not add or run automated tests unless requested.

## Open implementation choices

- Classifier categories beyond plumbing should be added only where existing note vocabulary provides clear, reviewable patterns.
- The exact existing dashboard route/controller presenter must be confirmed before wiring the persisted drafts; preserve its current ordering for unrelated recommendation types.
- If the current inventory movement model stores all required purchase dates/cost/source data, calculate balances from it rather than writing duplicate purchase ledger rows.

## Completion criteria

- Repeated, supported maintenance notes from two or more rooms produce one persistent CAROL draft with traceable evidence.
- Apply schedules inspection orders for every room without partial creation on conflict; Discard suppresses that draft.
- Same work order remains open through repair, then records verified cause, work performed, cost, and selected funding source.
- Fund balance and history reflect each actual expense once and link it to its room and work order.
- Existing dashboard layout remains unchanged outside the CAROL Recommendation component; repair closeout is a modal.
- A local preview is shown and reviewed before any deployment.
