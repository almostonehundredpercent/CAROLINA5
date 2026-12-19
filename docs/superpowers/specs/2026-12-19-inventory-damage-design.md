# CAROLINA: damage, disposal and replacement

## Intent and approach
Keep equipment counts trustworthy from purchase through breakage and replacement. Extend Property Damage Report and Restock as approved. A generic stock adjustment loses traceability; a parallel damage ledger would duplicate approval and reporting. Keep the existing room workflow and historical records. No guest changes, automatic purchasing, or rewriting prior financial periods.

## Staff workflow
Inventory, Today cleaning materials, Work Queue, Room Checkup and Property Damage Report open the same report with item and source preselected where possible. Distinguish stockroom, permanent room assignment, and active cleaning assignment by ID, not item name. Include quantity, room/work context, severity, description, requested action, estimate, optional photo, reporter and time. Keep non-inventory damage reports possible. Show eligible quantities before confirmation.

Room operations staff may report damage. Filing a major or destroyed report immediately isolates affected units pending review; only inventory-authorized staff may finalize disposal, replacement, repair or release. Minor damage remains usable and is tracked as a subset, never extra stock. Dismissal restores isolated units once. A repaired or released temporary tool goes back to stockroom, not to automatic return. Permanent room equipment returns to that assignment. No automatic completion of repair jobs.

## Accounting and quantities
Use additive migrations for damage source, linked IDs, quantity, isolation, outcomes, actors, timestamps and cost snapshots. Preserve existing reports as single units without replaying them. Use transactions, row locks, positive quantities, reservation limits, and unique operation IDs for retries. Remove isolated units from the exact source: reduce temporary assignment only (delete if zero), available room assignment or stockroom, exactly once. A simultaneous cleaning return must either return only intact units or reject a stale report with a prompt to reselect stockroom. Never infer a different source. Track unavailable units outside usable counts; disposal finalizes isolation without another deduction. Log source and stock deltas separately.

Link Restock receipts to open replacement needs by item and report, allowing partial fulfillment up to outstanding quantity. Existing stock may replace permanent room items; newly purchased room replacements are first received then transferred. For stockroom and cleaning losses, leave replacements in stock. Record price, quantity, supplier, receipt and funding source through existing purchasing. Only receipt expenses affect purchasing totals; exclude linked purchase costs from additional damage charges. Write-offs are informational, not cash expenses.

Use moving weighted average per item across owned units including assignments and isolated units, with decimal arithmetic. Transfers do not reprice. Freeze cost at disposal. Show unknown for incomplete opening cost history until a verified opening value is supplied or old units are exhausted. Never assume zero or use replacement price for old stock.

## Decision rules
Track outcomes by quantity within a report. For example, repair two of three isolated units and leave one pending. Approval to replace disposes those units and opens an equal replacement need atomically. Disposal alone opens no need. Only disposed units can receive replacements, never repair or release; fulfilling a need never disposes again.

Track minor damage by source and report. Transfer intact units first unless staff explicitly choose damaged ones; carry minor flags on transfers and returns. Escalating a minor report moves those units from minor to isolated, never both. For unknown opening costs, keep aggregate valuation unknown until verified or total owned quantity reaches zero. Do not guess which physical units left a mixed pool.

## Visibility and checks
Show quantities by condition, outstanding needs, last price, usable value, purchases, loss and linked replacement totals in inventory and reports. Use the admin staff inbox, bell and popups with permission filtering for damage, stock adjustments, low-stock threshold crossings, replacement needed and fulfilled. CAROL surfaces open needs with available stock, scheduled work demand, prior damage and known costs; advice only. Reuse existing staff controls, responsive layout and audit trail.

Verify five brooms at ₱150, one issued and destroyed, four remaining after cleaning, one replacement at ₱175: five usable, ₱775 usable value, ₱150 loss, ₱925 historical purchases. Also check partial repair, duplicate submission, concurrent return, forbidden roles, unknown prices, low stock and unchanged legacy reports. Exact schema, indexes and presentation are implementation decisions.
