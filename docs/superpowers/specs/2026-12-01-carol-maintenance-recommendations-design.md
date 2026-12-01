# CAROL cross-room maintenance recommendations and cost tracking

**Status:** Draft for approval
**Date:** 2026-12-01
**Target:** `CAROLINA5-promo-deploy`

## Intent

Help Carolina staff spot a recurring maintenance issue across rooms, review the evidence, open inspections, and record the resulting repair cost against the selected fund. CAROL prepares the recommendation; an administrator decides whether to apply or discard it.

## Current behavior and constraints

- `OperationalDecisionSupport::dashboardSignals()` currently counts maintenance `RoomBlock` rows created in the last 30 days and raises a signal at three or more blocks for one room. Confirming that signal only displays recent records.
- `room_work_orders` already stores a room, kind, status, free-text problem and notes, priority, and schedule. Creating scheduled work also creates a maintenance `RoomBlock` and checks for booking and room-block conflicts.
- CAROL’s recommendation deck supports confirmation and dismissal. Promo drafts are persisted as pending records until an administrator approves or dismisses them.
- Inventory movements store a total cost and one of four purchase sources: Business Funds, Personal Funds, Donation, and Other. The current code records purchase sources, but it has no per-source opening balances or general fund transaction ledger. Its inventory expense summary currently totals Business Funds restocks.

## Goals

- Compare repair and maintenance problem descriptions and notes across rooms, including the example of related water leak reports in Rooms 4 and 5.
- Create one persistent pending CAROL recommendation that shows the affected rooms, matched notes and dates, a likely issue or cause, confidence, and the next inspection step.
- Let an administrator apply or discard the draft, following the existing promo-draft review pattern.
- On apply, create one scheduled inspection work order per affected room. Collect each schedule in the review flow and enforce existing booking and room-block conflict checks before creating any work orders.
- Apply cause, resolution, and actual-cost capture to all maintenance and repair work orders, whether CAROL generated or staff created them. Do not require invented information for already-completed historical work.
- Keep the same inspection work order open through any repair it leads to; staff record inspection findings and repair outcome on that order and complete it once the repair is done.
- Deduct recorded costs from the selected source and retain an auditable transaction linked to the room and work order.
- Add a Funds section to Admin → Inventory & Operations where an administrator can enter opening balances for all four sources and review current balances and transactions.
- Place the CAROL recommendation inside the existing Recommendation section on the Today dashboard. Keep its compact rectangular card and scope styles to the CAROL component; preserve the surrounding dashboard, grid, and every other card.

## Non-goals

- CAROL will not claim a certain diagnosis from free-text notes. It will label inferred causes as likely and show the notes behind each inference.
- CAROL will not invent a monetary repair estimate from notes. Staff enter the actual amount when work is recorded complete. Later, recorded history may support an evidence-based typical-cost range, but that is outside this first version.
- CAROL will not automatically order parts, hire a contractor, or schedule work before the administrator applies the draft.
- No external AI service or API is added in this version.
- Do not restyle, reorder, or replace any dashboard area outside the CAROL maintenance recommendation. The completion form appears in a modal opened from the applied work order.

## Approaches

1. **Local evidence-based pattern rules — selected.** Normalize problem descriptions and notes, classify known symptom groups such as leaks, electrical issues, or appliance failures, and link matching work orders across rooms. Show the matching records and a curated likely cause/inspection step. This fits CAROL’s existing rules-based code, costs nothing to call, and lets staff inspect the evidence. The rule set is limited to patterns we encode.
2. **External AI text analysis.** More flexible with varied notes, but adds service cost, credential and privacy requirements, and less predictable diagnoses. This is deferred.
3. **Staff-only categorization.** Staff choose issue categories manually. This is reliable but does not meet the requested automatic note comparison. It may be useful later to improve the training data.

The user selected the local evidence-based approach, all maintenance and repair work orders for cause/cost tracking, one work order kept open from inspection through repair, and the four existing purchase-source labels.

## Proposed behavior

### CAROL detection and draft

- Scan work orders of kind maintenance or repair from the prior 30 days. Use the repair `problem` field plus `notes`; use notes for maintenance orders.
- Generate a cross-room suggestion when the same supported symptom group appears in at least two active rooms. Preserve the existing same-room repeated-maintenance signal where its threshold is met.
- Use a small explicit classifier and templates. For example, water/leak/damp wording can group into a possible plumbing leak, list every matching room and note, and recommend an inspection. The copy must call the cause possible, not confirmed.
- Persist a stable generation signature based on the category and matched work orders so dashboard refreshes do not duplicate the draft. When evidence changes, generate or refresh the corresponding pending draft.
- The pending card shows issue, affected rooms, evidence snippets and dates, possible cause, confidence, and a suggested inspection step. Its actions are Apply and Discard. It does not show repair-result or cost-entry fields.
- Preserve the first-stage rectangular CAROL card shown in the reference image. Scope CSS and markup changes to the CAROL recommendation component; do not change global card styles or surrounding dashboard cards. After Apply, show the resulting work order. When staff are ready to complete the repair, open a focused modal pop-up for the repair result and cost details.
- Keep the recommendation card in its existing rectangle on Today. Clicking Apply opens a focused modal to review and schedule each affected room; the schedule form must not expand the card or navigate away. After applying, keep Today open and show the active work orders in the same card. Staff can start an inspection and open a second modal to record its verified cause, repair, cost, and source from that card. Successful actions update Today in place or reload the same Today route; they never send staff to another page.

### Apply and work orders

- Applying opens a review form with a schedule for each affected room. Apply creates all inspection work orders atomically; if any room conflicts with a booking or existing room block, show the conflicts and create none until the administrator adjusts the schedule.
- Each work order uses the existing maintenance kind, records the CAROL issue summary in its notes, and creates the room block through the existing conflict rules. A scheduled end time must not auto-complete maintenance or repair orders; staff complete them after entering verified cause, repair notes, actual cost, and source. Cleaning may keep its current time-based completion behavior.
- The inspection work order stays open if a repair is needed. Staff update the same order with the confirmed cause and repair notes; no separate follow-up repair order is created. The order is completed after the repair.
- After Apply, show the created work orders. When staff finish the repair, open a modal pop-up from that work order to record cause, repair performed, actual cost, and source. Applying the draft alone does not collect or deduct a cost.
- Discard marks the draft dismissed. A materially changed set of source records may produce a new recommendation.

### Repair result and cost

- When any maintenance or repair work order is completed, staff record the verified cause and work performed, the actual total cost, and one purchase source. Supplier and receipt details are optional.
- One actual expense transaction is recorded per work order. If a multi-room issue has different costs, each room’s work order receives its own transaction.
- Posting the transaction updates the selected source balance in the same database transaction as the work-order update. An actual cost is recorded even if it makes the balance negative; the page shows the resulting balance for follow-up rather than hiding an incurred cost.
- Historical completed work orders remain valid with unknown cost/cause. Staff may edit them to add verified details, but the system will not invent or backfill values.

### Fund balances and history

- Store a configured opening balance and opening date for each of the four sources. Do not invent initial amounts; an administrator enters them in the Funds section.
- Use an append-only fund transaction ledger for repair expenses, with source, amount, date, room, work order, CAROL recommendation where applicable, staff member, and optional supplier/receipt reference. Integrate existing inventory purchase movements into the same balance and history view without duplicating their costs.
- Current balance is opening balance minus recorded inventory purchases and repair expenses after the opening date. Historic inventory purchases before that date are treated as part of the entered opening balance.
- After the opening date, inventory purchases with a recorded total cost and selected purchase source must also reduce the corresponding balance. Purchases without a known cost remain marked unrecorded and do not change a balance.
- Balance configuration and financial reporting use the existing inventory permission (Organization Admin). Work-order scheduling and completion continue using room-operations permissions.

## Assumptions for review

- “Apply” means creating scheduled inspections; staff choose a date and duration for each affected room. No availability block exists until a schedule is applied.
- The cost entered is the actual cost, posted when staff complete the work order. A quote or estimate is not deducted.
- Fund opening balances are entered at feature rollout with an effective date. Existing older inventory purchases are represented by those opening balances, while new inventory purchases and repair costs are tracked as transactions.
- Work orders are the source for symptom matching; free-text room-block notes remain supplemental evidence only.
- The first classifier is intentionally small and transparent. Its supported categories and thresholds can be adjusted after reviewing real maintenance notes.





## Preview and deployment

- Before deployment, run the implemented feature locally and show the user a visual preview of the rectangular pending CAROL card and the modal work-order closeout state.
- Do not deploy the feature until the user has reviewed the local preview.
