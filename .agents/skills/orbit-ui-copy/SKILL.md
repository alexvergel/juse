---
name: orbit-ui-copy
description: Use when writing or reviewing visible interface text in JUNOVA, including labels, help text, validation, notifications, empty states, and import guidance.
---

# JUNOVA interface copy

Write for the employee using the product, not for the person who requested the change. Interface text describes the product's task and state; it never narrates the conversation, implementation request, or development process.

## Core rule

Do not copy a user's request, pasted text, file name, or implementation note into the interface. Translate the underlying need into concise, general language that makes sense to any employee doing the same task.

For example:

- Avoid naming a one-off workbook such as `02_BD_CLIENTES.xlsx` in a permanent helper message.
- Avoid phrases such as “como pediste”, “según lo solicitado”, “se agregó”, or “después de este cambio”.
- Prefer a stable description such as “Archivo Excel (.xlsx) con encabezados de cliente.” Use a specific template name only when the application itself manages that named template and the employee must select it.

## Writing rules

1. **Start from the employee's job.** Identify what they need to understand or do next. Do not start from the implementation decision or the request history.
2. **Generalize examples.** Convert a one-off request into a reusable product rule. Mention filenames, sample values, and special cases only when they are part of the actual product contract and necessary at the point of use.
3. **Keep help purposeful.** Add helper text only when it clarifies a format, eligibility rule, consequence, or recovery step that is not already clear from the label or control. Remove redundant explanations.
4. **Say each idea once.** A heading should name the state; supporting text should add a consequence or next step, not repeat the heading.
5. **Use plain, consistent Spanish.** Prefer short, neutral, professional wording. Use the same product terms for the same entities and actions across screens.
6. **Keep facts accurate.** Do not invent prerequisites, data, statuses, guarantees, or behaviors. If a constraint is real and relevant, explain it without attributing it to a user's request.
7. **Separate global and company-specific data.** Explain an assignment boundary only where it affects the employee's next action. Do not put unrelated workflow details into every field or form.
8. **Make errors actionable.** State what failed and how to recover. List missing Excel headings only when the uploaded file actually lacks them; use employee-readable column names instead of internal normalized keys.
9. **Make empty states truthful.** Distinguish no records from records awaiting assignment, no search matches, and access restrictions. Offer the next action when one is available.
10. **Keep success brief.** Confirm the completed operation. Include a next step only when the user needs it to finish their task.
11. **Do not expose implementation terminology.** Avoid model names, table names, internal IDs, code identifiers, or development details. Explain generated identifiers only if employees might otherwise try to enter them.
12. **Use realistic examples only when needed.** Do not include real customer information, production values, or copied workbook data in placeholders, examples, or notifications.

## Review checklist

Before shipping interface text, verify:

- Would it make sense to an employee who has not seen the request or the change history?
- Does it describe a real product behavior rather than the implementation?
- Is every requirement and instruction necessary at this point in the flow?
- Is it short, clear, and consistent with labels and messages elsewhere?
- Does it tell the employee what to do when something fails or when no records are shown?
- Could a generic description replace a one-off filename or user-specific wording?

Delete text that fails these checks instead of adding more explanation.
