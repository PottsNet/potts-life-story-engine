# Potts Biography 1.0 release-candidate checklist

Record the browser, theme, login state and tested individual for each failure.

## Installation and updates

- ZIP contains one top-level folder: `potts_life_story_engine`.
- Fresh installation appears as **Potts Biography**.
- Upgrade from Potts Life Story Engine preserves activation and tab order.
- Custom Module Manager reads the complete semantic version.
- `latest-version.txt` matches the release tag.
- Rollback to the previous ZIP works without data migration.

## Core behaviour

- Potts Biography loads without PHP warnings or fatal errors.
- Facts and events remains the editing workspace.
- Family-link records do not leak into Facts and events when Families is disabled.
- Biography footer gives clear instructions to use the Facts and events tab for editing, without relying on an unreliable direct-tab link.
- A forced or malformed-record failure produces a safe message and a concise server-log entry.

## Translation readiness

- Module-specific labels use the active webtrees language where translations exist.
- Singular and plural counts are correct.
- Long translated headings wrap without overflow.
- Names, places and user-written notes are not altered by module translations.

## Privacy and permissions

Test as signed-out visitor, ordinary member and editor:

- living/private people remain protected
- hidden facts and private notes do not appear
- protected media is not exposed
- shared notes follow webtrees permissions
- historical-source links do not disclose private record data
- server logs do not contain names, GEDCOM content or note text

## Names and narrative

- Starred known-as names are used and `*` is not displayed.
- `NICK` is used when no starred given name exists.
- Possessives, plurals, dates and years read naturally.
- Ages are omitted when dates are insufficient or contradictory.

## Media

- Event-linked media inherits the correct date and age.
- Media-specific dates override unrelated event dates.
- `CHAN/DATE` is never used as a photograph date.
- Another person’s wedding or anniversary does not become the subject’s own marriage media.
- Undated unattached media appears without a fabricated date.
- Duplicate links display once with the strongest context.
- Images open through native webtrees behaviour.
- Long captions and portrait/panoramic images remain contained.

## Notes

- Short and long notes remain inside their event cards.
- Long URLs, tables and images do not widen the page.
- Shared-note links and Markdown render through webtrees.

## Historical context

- Test a migrant with a dated immigration fact and recognised countries in both the birth and immigration places.
- Confirm historical items before the immigration year use the earlier country and items from the immigration year onward use the destination country.
- Repeat while a custom Historical Facts collection is selected in the browser and confirm the Biography country timeline still takes precedence.
- Test an individual whose visible places do not identify a country and confirm visitor-selected or site-default collections are used as the fallback.

- Events stay within the person’s lifespan.
- Country changes follow dated migration or strong residence evidence.
- Northern Ireland maps to the United Kingdom collection.
- Biography still works when Potts Historical Facts is absent or disabled.
- Historical context appears only while Potts Historical Facts is enabled.
- Potts Historical Facts 1.1.1 supplies enabled/default collections, visitor choices, language-matched files and persistent custom CSV data.
- Potts Historical Facts 1.1.0 remains usable through the compatibility reader.

## Companion-module compatibility

- Potts Fact Ages 1.0.1 does not add duplicate age labels inside Biography cards.
- Potts Relationship Context 0.1.1 keeps its overall summary but does not inject fact labels inside Biography cards.
- Disabling either companion module does not change Biography generation.

## Themes and responsive layout

Test Potts Modern Theme plus at least Xenea and one other standard webtrees theme.

Widths:

- 320–375 px phone
- 768–834 px tablet
- 1280 px desktop
- wide desktop
- print preview

Confirm:

- no horizontal overflow
- header stacks correctly
- navigation, badges and summaries remain readable
- galleries use sensible columns
- touch controls are usable
- keyboard focus remains visible
- colours and links maintain readable contrast

## Performance and tolerance

Test biographies with about 50, 150 and 500 visible records, plus:

- no media
- extensive media
- duplicate media links
- missing dates and places
- invalid or partial dates
- very long notes
- external media and non-image documents

Confirm the page remains responsive and repeated media does not trigger excessive work.

## Release decision

Publish 1.0.0 only when no privacy, fatal-error, incorrect-date, incorrect-age, incorrect-media-placement or upgrade blocker remains. Record cosmetic enhancements for 1.0.1 or 1.1.0.

## Multiple-family narrative regression

Test an individual with two or more spouse families and children in each family. Confirm that:

- every visible spouse is represented in the opening summary and family chapter;
- each child count belongs to the correct family;
- the total number of unique children is stated separately;
- the chapter title uses “Marriages and family” where appropriate; and
- the narrative does not say that the first spouse had all children.


## 1.0.0-rc.15 optional AI narrative

- Confirm signed-out visitors never see the Generate AI life story control.
- Confirm a logged-in member sees the control only when Potts AI Genealogy Assistant alpha.28+ is enabled/configured and its privacy policy permits the subject.
- Confirm Biography discovers the AI Assistant when webtrees still registers it under the legacy `webtrees-ai-assistant` internal module name.
- Confirm opening/reloading Biography without pressing the button creates no AI request.
- Generate a deceased person's narrative and compare every factual statement with the supporting structured records below it.
- Confirm uncited tree facts use cautious wording rather than being silently presented as proven.
- Confirm duplicate family links with the same displayed name are described cautiously.
- Confirm the generated narrative contains no Markdown heading/link artefacts or HTML entities such as `&#x20;`/`&#xA0;`.
- Confirm a provider failure leaves the deterministic Biography intact.
- Confirm living-person generation is unavailable when cloud living-person access is disabled.
- Confirm an unapproved generated draft disappears on a fresh page load; only an administrator-approved narrative persists from rc.8 onward.


## rc.8 approved AI narrative

- As an administrator, generate a draft and confirm **Approve and publish this story** appears only after a successful generation with an evidence fingerprint.
- Publish the draft and reload; confirm the approved narrative appears with **Evidence current**.
- Generate another draft and confirm the approved narrative remains unchanged until **Replace approved story with this draft** is pressed.
- Change a structured fact/source that is part of the AI story packet; as administrator confirm the old narrative shows **Tree evidence changed**.
- With a lower-privilege visitor whose visible packet differs, confirm the mismatched saved narrative is not shown.
- Confirm publication is refused if the evidence changes between generation and approval.
- Confirm **Remove approved AI story** removes only the saved narrative and does not alter GEDCOM data.

## rc.20 approved-story fingerprint checks

- A newly validated manual ChatGPT story reports evidence fingerprint version 4 and can be approved.
- Reloading the Biography without genealogy/source changes keeps the approved story current.
- Changing Historical Facts visitor selection/language or other Biography presentation state does not by itself stale a v4 story.
- Changing privacy-visible personal/family/source-note evidence changes the v4 fingerprint and continues to fail closed for visitors.
- An older stale v1-v3 approved story can be rebound only through the administrator-only **Revalidate approved story** action and only when the deterministic validator succeeds.
- Revalidation does not modify the approved narrative text or the GEDCOM.
## rc.21 signed-out approved-story checks

- Install Potts AI Genealogy Assistant alpha.45 before Potts Biography rc.21.
- Revalidate an existing hosted Groq/OpenAI story and confirm it is rebound to fingerprint v5 only after the deterministic validator passes.
- Revalidate an existing manual ChatGPT story and confirm it is rebound to fingerprint v6 only after the deterministic validator passes.
- After publish/revalidation, confirm the administrator notice explicitly says whether the narrative-authorising evidence matches the signed-out visitor view.
- With identical public structured genealogy, confirm citation/source-record/media visibility differences alone do not hide a v5 hosted story.
- For a manual ChatGPT story, make an authorised source-note detail non-public and confirm the v6 story remains withheld from signed-out visitors.
- Make a personal/family fact used by either story non-public and confirm the approved story remains fail-closed for signed-out visitors.
- Confirm revalidation changes neither the approved prose nor GEDCOM data.


## rc.22 revalidation visibility check

- With an approved story that is current for the signed-in administrator, confirm **Revalidate approved story** is still displayed.
- Run revalidation and confirm the existing prose is unchanged and the result reports whether the narrative-authorising evidence matches the signed-out visitor view.
- Confirm stale/unverified approved stories still show the same action.
- Confirm non-administrators never see the revalidation action.


## rc.23 public-safe certification

- Install Potts AI Genealogy Assistant alpha.46 before Potts Biography rc.23.
- With Beryl Mayo Watson or another deceased public individual whose approved story is visible to an administrator but hidden signed out, run **Revalidate approved story**.
- Confirm the administrator notice says the same prose passed signed-out validation and received a public-safe fingerprint.
- Sign out, reload the individual and confirm the approved AI/ChatGPT narrative appears instead of only the deterministic fallback.
- Sign back in and confirm the approved prose is unchanged.
- Make an unrelated administrator-only relative/fact invisible to the public and confirm a hosted v5 story that does not mention it can remain public-certified.
- Make a private-only relative/fact that the prose actually mentions and confirm public certification is withheld.
- For manual ChatGPT v6, make an authorised source-note/transcription excerpt non-public and confirm public certification remains fail-closed.
- Change public evidence used by the story and confirm the stored public fingerprint no longer matches and signed-out visitors fall back to the deterministic Biography.
- Confirm no AI provider request occurs during revalidation, public certification or ordinary book/page rendering.

## rc.24 administrator public-display override

- Use an approved story for a deceased individual who is visible to signed-out visitors but whose automatic public certification is withheld.
- Confirm administrators see **Public display override** and non-administrators never see the control.
- Confirm the enable form requires the explicit acknowledgement checkbox.
- Enable the override and confirm the administrator sees **Public display override active**.
- Sign out and confirm the approved story is displayed even though no public-safe fingerprint exists.
- Confirm the individual's normal webtrees privacy still applies; an individual hidden from signed-out visitors cannot be made public by the override.
- Change evidence that participates in the administrator fingerprint without revalidating and confirm the override no longer exposes the approved story to signed-out visitors.
- Revalidate the story and confirm the previous override is cleared. If public certification is still withheld, confirm a fresh acknowledgement is required before enabling the override again.
- Remove the override and confirm signed-out display returns to the automatic certification/fallback behaviour.
- Replace the approved story and confirm the previous story's override is not inherited.
- Confirm no GEDCOM record, fact privacy setting, source/media restriction or AI provider configuration is changed by enabling or removing the override.

## rc.25 public-override signed-out guard

- Enable an override for an approved story that automatic public certification withheld, then sign out and confirm the approved narrative is rendered when the individual itself is public.
- Confirm the signed-out request does not need to reproduce an administrator AI fingerprint.
- After enabling a new rc.25 override, change guarded subject/family/source evidence and confirm the override fails closed until the administrator revalidates/re-enables it.
- Upgrade a stored rc.24 override and confirm it is honoured for the exact approved story; confirm the administrator UI labels it as legacy and recommends remove/re-enable to gain the rc.25 guard.
- Confirm revalidation and replacement clear both the override flag and its guard fields.
- Confirm no private GEDCOM/source text from the guard is rendered or stored in the override record beyond the SHA-256 digest.
