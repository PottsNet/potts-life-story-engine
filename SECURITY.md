# Security and error handling

## Supported release

Security fixes are intended for the latest stable release and the current release candidate.

## Reporting

Report suspected vulnerabilities privately to the maintainer before opening a public issue. Do not include private GEDCOM records, credentials or protected media in public reports.

## Design safeguards

- Output is escaped unless it comes from webtrees native rendering helpers.
- External historical-source links use `noopener noreferrer`.
- The module performs no write actions against genealogy data.
- Optional AI generation is members-only, uses webtrees-visible records through Potts AI Genealogy Assistant, and does not expose provider credentials to Biography.
- AI narrative responses are inserted into the page as text, not trusted HTML.
- A biography-generation failure displays a generic visitor-safe message.
- Server logging records only the operation, exception class, source filename and line number. It does not intentionally record names, GEDCOM content, notes or media details.

## Approved Biography public override

From rc.24, the administrator-only public-display override affects only Potts Biography's saved narrative gate. It cannot change core webtrees record privacy and is accepted only for an individual that webtrees permits signed-out visitors to view. From rc.25, new overrides are bound to a Biography-owned SHA-256 guard of the underlying subject/immediate-family/directly linked source-note-media evidence. The raw evidence is not exposed by the guard. A guarded override becomes ineffective when that evidence changes. Revalidation clears the override so a changed evidence state requires a new explicit administrator decision.
