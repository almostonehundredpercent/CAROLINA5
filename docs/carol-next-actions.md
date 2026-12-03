# CAROL · What to do next

Carolina has one person handling daily operations and separate cleaners. This feature gives the front desk three recommended actions on Today. Each item names the situation, shows the recorded reason, and opens the workflow where staff can review it.

## Research behind the choices

- Oracle OPERA's arrival queue connects room readiness with the arrival's priority. It exposes wait time when reception has actually placed a guest in that queue. Carolina records scheduled arrivals, so CAROL uses the scheduled time and avoids assuming a guest is physically waiting. [OPERA reservation queue](https://docs.oracle.com/en/industries/hospitality/opera-cloud/24.3/ocsuh/t_arrivals_in-house_adding_reservation_to_queue.htm)
- Li and Slaugh model how arrivals, departures, and room turnaround affect guest waiting, using one large hotel to illustrate the model. For Carolina, a room that may miss a confirmed arrival is an actionable reason to review readiness. The two-hour lookahead comes from Carolina's existing cleaning window. [Hotel turnaround study](https://pubsonline.informs.org/doi/10.1287/msom.2025.0395)
- Oracle's service-order workflow keeps priority, timing, and work status separate. CAROL uses the urgency staff recorded on a repair, while reading a guest message leaves it in the queue until staff replies. Message age is available evidence, so the guest reply uses the recorded time. [OPERA service orders](https://docs.oracle.com/en/industries/hospitality/opera-cloud/26.4/ocsuh/t_service_order_management.htm)
- Microsoft Research's interaction guidelines recommend showing contextually relevant information and helping people understand why the system acted. GOV.UK's task-list component pairs a short task description with a direct action. Carolina uses those ideas in a three-item display so the admin can scan it while the existing Today controls remain available. [Microsoft Research guidelines](https://www.microsoft.com/en-us/research/publication/guidelines-for-human-ai-interaction/) · [GOV.UK task list](https://design-system.service.gov.uk/components/task-list/)

## Ranking on Today

1. Staff-marked urgent repairs that can be acted on now.
2. Confirmed arrivals whose scheduled check-in is due and whose room is already reported at risk.
3. Unanswered messages from checked-in guests, scheduled arrivals and departures that are due, and at-risk arrivals within the cleaning window.
4. Current pending bookings with no deposit requirement or with payment, deposit, or proof to review.

Within a group, CAROL uses the earliest recorded deadline or the oldest relevant event. An at-risk arrival appears once. If the previous guest's checkout is overdue, the same card leads to that checkout. The list refreshes alongside room readiness while Today is visible. Actions open the existing booking, room, or chat workflow and leave operational decisions to staff.
