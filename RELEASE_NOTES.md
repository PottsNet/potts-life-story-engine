# Potts Biography 1.0.0-rc.27

Privacy maintenance candidate: a malformed or missing guard on an already guarded public override can no longer fall back to the legacy override. Also includes the rc.26 validated-draft editor and earlier fixes below. Requires a separate functional test with Potts AI Genealogy Assistant before a stable release.

# Potts Biography 1.0.0-rc.26

## Validated draft editing

Manual ChatGPT biographies that pass validation can now be edited in Biography before publication. Any revised prose must pass the current webtrees evidence checks again; the previous validated draft is retained if an edit fails.

Released 9 September 2026.

This release fixes the signed-out rendering path for the administrator **Public display override** introduced in rc.24.

## What changed

- The override no longer tries to reconstruct an administrator AI fingerprint while the active request is anonymous.
- New overrides store a Biography-owned SHA-256 evidence-change guard built from the underlying subject, immediate-family and directly linked source/note/media records.
- Only the hash is stored; the guard does not publish or expose private GEDCOM/source content.
- The guard is checked on signed-out views and the override fails closed if the guarded evidence changes.
- Existing rc.24 overrides are honoured for the exact approved story they were granted to, so an existing override can begin working immediately after upgrade.
- The administrator UI identifies a legacy rc.24 override and recommends removing/re-enabling it to gain the new evidence-change guard.
- Revalidation/replacement still clears an override.

## Compatibility

- Designed for webtrees 2.2.6.
- Keeps the webtrees 2.2.6 `route('module', ...)` module-action path with the existing forward-compatible fallback.
- No AI Assistant update is required specifically for this override fix; continue using the current compatible Potts AI Genealogy Assistant.
- Automatic public certification remains the preferred path.
