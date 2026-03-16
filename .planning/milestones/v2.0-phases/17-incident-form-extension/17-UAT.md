---
status: complete
phase: 17-incident-form-extension
source: [17-01-SUMMARY.md, 17-02-SUMMARY.md]
started: 2026-03-16T10:00:00Z
updated: 2026-03-16T10:45:00Z
---

## Current Test

[testing complete]

## Tests

### 1. Reporter Fields Visible in Step 2
expected: Navigate to /incidents/create. In Step 2 (Shared Fields), below Notes, a "Reporter Information (Optional)" section appears with Source Type dropdown, Reporter Name text field, and Reporter Phone text field.
result: pass

### 2. Source Type Dropdown Options
expected: Click the Source Type dropdown. Four options appear: "CCTV Monitoring", "Public Report", "Responder Report", "Barangay Report".
result: pass

### 3. Reporter Fields Hidden from Enforcers
expected: Log in as an enforcer user. Navigate to /incidents/create. In Step 2, the Reporter Information section is NOT visible — only the standard shared fields (date, time, location, barangay, operator, notes).
result: pass

### 4. Review Step Shows Reporter Info
expected: Fill in Source Type (e.g., "Public Report"), Reporter Name, and Reporter Phone. Advance to Step 5 (Review). A "Reporter & Ticket" card shows the selected source type label and the filled name/phone.
result: pass

### 5. Review Step Shows No-Reporter Message
expected: Leave all reporter fields empty. Advance to Step 5 (Review). The Reporter & Ticket card shows "No reporter — no ticket will be created".
result: pass

### 6. Submit With Reporter Info Creates Ticket
expected: Fill in all required incident fields plus Source Type and optionally reporter name/phone. Submit. Flash message reads "Incident logged successfully. Ticket NVT-XXXXXX created." (with a real tracking number).
result: pass

### 7. Submit Without Reporter Info — No Ticket
expected: Fill in required incident fields but leave all reporter fields empty. Submit. Flash message reads "Incident logged successfully." with no mention of a ticket or tracking number.
result: pass

### 8. Validation: Source Type Required When Name/Phone Filled
expected: Fill in Reporter Name or Reporter Phone but leave Source Type empty. Submit the form. A validation error appears on Source Type indicating it is required when reporter info is provided.
result: pass

### 9. Reporter Fields Clear on Type Switch
expected: In Step 2, select a source type and fill reporter name. Go back to Step 1 and switch to a different incident type. Return to Step 2 — reporter fields should be cleared/reset.
result: pass

## Summary

total: 9
passed: 9
issues: 0
pending: 0
skipped: 0

## Gaps

[none]
