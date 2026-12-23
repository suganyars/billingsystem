
The exact wording of what I typed is in prompts.md. This file only shows
the same prompts in corrected English.

1. This is a mini task for the beginning of an interview. Please check it
   and explain how to build it, and the concept.(attached document)

2. Create migration files for all the tables.

3. Build a POST /usage endpoint to record a usage event. It should be safe
   to call at high throughput and idempotent (a retried request must not
   double-count). Please give step-by-step instructions. I will write my
   own files, so there is no need for you to create files.

4. Build a queued, chunked job that aggregates a customer's daily usage
   and, at cycle end, generates the invoice with correct proration and
   overage calculations.

5. Cache plan and pricing lookups (Redis or the array cache is fine for
   the exercise) and document the invalidation strategy.

6. Customers can change their plan at any point during a billing cycle.

7. Give all the tinker commands in one block.

8. At cycle end, the system generates an invoice: base price plus overage
   beyond the included allowance, with proration if the subscription
   started mid-cycle.

9. Generate the invoice as a PDF. We are already using a queue, so create
   the PDF based on that.

10. Build GET /merchants/{id}/dashboard, returning the top 5 customers by
    usage this month, projected overage revenue for the current cycle, and
    customers whose usage dropped by more than 50% month over month (churn
    risk).

11. Use Blade to display the dashboard, following the design I already
    provided.