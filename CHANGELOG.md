## 1.0.0-rc.27 — 27 December 2026

- Guarded public overrides fail closed if the guard is missing, malformed or changed; genuine unguarded rc.24 overrides retain their existing exact-story compatibility.

## 1.0.0-rc.26 — 10 September 2026

- Adds an administrator-only editor for validated manual ChatGPT Biography drafts before publication.
- Edited prose must pass the same current webtrees evidence validation again before the session draft is replaced or can be published.
- If an edit fails validation, the previously validated draft is retained and the attempted edit remains available for correction.
- Existing separately stored historical-context references are retained when editing the prose.

## 1.0.0-rc.25 — 9 September 2026

- Fixes the administrator **Public display override** not being honoured reliably for signed-out visitors.
- rc.24 attempted to rebuild an administrator-level AI evidence fingerprint during an anonymous request; webtrees display/name formatting can still follow the real anonymous session, producing a false fingerprint mismatch.
- New overrides are protected by a Biography-owned SHA-256 evidence-change guard over the underlying subject, immediate-family and directly linked source/note/media records. The raw evidence is never exposed; only the hash is stored.
- The guard is reproducible under both administrator and anonymous requests because it uses webtrees' explicit privacy-bypass access level only for hashing, not display.
- Existing rc.24 overrides are honoured for their exact already-approved story so they start working after upgrade. Administrators are told to remove and re-enable a legacy override if they want it rebound to the new evidence-change guard.
- Revalidation and story replacement continue to clear overrides so an editorial override never silently carries into a new evidence/story state.
- Automatic public-safe certification remains unchanged and preferred.

## 1.0.0-rc.24 — 9 September 2026

- Adds an administrator-only **Public display override** for an approved Biography story when automatic public certification is withheld.
- The override requires an explicit acknowledgement and applies only to the saved Biography narrative; it does not alter webtrees privacy settings or GEDCOM data.
- An override is allowed only when webtrees itself permits signed-out visitors to view the individual.
- The override is bound to the current administrator evidence fingerprint. If that evidence changes, signed-out display automatically fails closed until the story is revalidated and the administrator deliberately chooses again.
- Revalidation clears any previous override so a new evidence state never inherits an older editorial privacy decision.
- Automatic public-safe certification remains the preferred path and is unchanged.

## 1.0.0-rc.23 — 9 September 2026

- Fixes the remaining signed-out approved-story problem by adding a separately validated public-safe fingerprint rather than requiring a public visitor's evidence packet to be identical to the administrator packet.
- Publishing or **Revalidate approved story** now asks Potts AI Genealogy Assistant alpha.46+ to validate the same saved prose against signed-out webtrees evidence without making an AI call.
- When public certification succeeds, Biography stores a public evidence fingerprint alongside the administrator approval fingerprint and signed-out visitors may see the story while that public evidence remains current.
- Public certification remains fail-closed when the prose appears to use private-only relatives/facts. Manual ChatGPT stories are additionally withheld when authorised source-note/transcription excerpts differ at public visibility.
- Keeps the deterministic Biography as the fallback and does not rewrite approved prose or alter GEDCOM data.

## 1.0.0-rc.22 — 9 September 2026

- Shows the administrator-only **Revalidate approved story** action for every approved Biography story, including stories that are currently valid for the signed-in administrator.
- This fixes the diagnostic dead-end where a story could be visible to an administrator but withheld from signed-out visitors while the revalidation/public-visibility check was hidden.
- Revalidation still uses the existing deterministic validator, does not rewrite prose, does not alter the GEDCOM and preserves the v5/v6 narrative-authority fingerprint rules introduced in rc.21.

## 1.0.0-rc.21 — 9 September 2026

- Works with Potts AI Genealogy Assistant alpha.45 narrative-authority fingerprints: v5 for hosted Groq/OpenAI stories and v6 for administrator-only manual ChatGPT stories.
- Prevents citation/source-record/media visibility differences from unnecessarily hiding an otherwise evidence-current hosted story from signed-out visitors.
- Keeps manual ChatGPT source-note/transcription evidence in the privacy fingerprint, so prose that depends on non-public authorised source detail remains fail-closed.
- **Revalidate approved story** now rebinds existing approved prose to the appropriate v5/v6 profile only after the existing deterministic validator passes; it does not rewrite prose or edit the GEDCOM.
- After publish/revalidation, administrators receive an explicit signed-out visibility diagnosis showing whether the narrative-authorising evidence matches the public visitor view.

## 1.0.0-rc.20 — 9 September 2026

- Uses Potts AI Genealogy Assistant alpha.44 stable evidence fingerprint v4 for new manual ChatGPT biographies.
- Prevents approved stories being marked stale merely because Biography presentation/context state changes, while retaining strict fail-closed privacy checks for actual genealogy/source evidence differences.
- Adds an administrator-only **Revalidate approved story** action for stale/unverified saved prose. It runs the existing deterministic ChatGPT Biography validator against current webtrees evidence and, only if it passes, rebinds the same approved prose to v4. The story text and GEDCOM are not changed.
- Preserves legacy v1-v3 approved-story checking until an administrator deliberately revalidates or replaces a story.

## 1.0.0-rc.19 — 8 September 2026

- Enhances the administrator-only Create with ChatGPT workflow for Potts AI Genealogy Assistant alpha.41+, including source-note/detail counts and a privacy review reminder before copying the package.
- Accepts the `[[HISTORICAL_RESEARCH_SOURCES]]` appendix returned by the richer ChatGPT prompt, stores validated external historical-context references separately from the biography prose, and shows them in the draft and approved Biography.
- Publishes manual ChatGPT drafts using evidence fingerprint v3 so supplied source-note/transcription material participates in stale-evidence checks.
- Clarifies that ChatGPT may research historical setting only; genealogy remains restricted to the supplied webtrees evidence.
- Removes a duplicated publish form tag in the AI Biography partial.

## 1.0.0-rc.18 — 8 September 2026

- Adds a site-administrator-only **Create with ChatGPT** workflow inside the Biography AI panel.
- Administrators can prepare a copy-ready evidence package locally, open their own ChatGPT account, and paste the finished biography back into Potts Biography.
- Imported ChatGPT prose is validated by Potts AI Genealogy Assistant 0.1.0-alpha.38 or later against the current webtrees evidence before it becomes the normal unpublished draft.
- Nothing is sent to ChatGPT automatically, ChatGPT credentials are never stored, and the existing approve/publish evidence-fingerprint workflow remains unchanged.

## 1.0.0-rc.17 — 7 September 2026

- Published AI stories no longer show a redundant “sign in/generate” panel to signed-out visitors.
- Added a compact administrator toolbar beneath an approved story with **Generate new draft** and **Remove approved story** actions.
- A generated replacement remains an unpublished draft until the administrator explicitly chooses **Replace approved story with this draft**.
- Added optional historical-setting integration with Potts AI Genealogy Assistant alpha.29+: up to six deterministic Historical Facts candidates are supplied, while the AI is limited to at most two brief context references in the final prose.
- New v2 evidence fingerprints include the selected historical context; legacy v1 approved stories remain valid until deliberately regenerated.
- Updated Biography guidance to avoid unsupported migration wording, decade/date contradictions and provider meta language in published prose.

## 1.0.0-rc.16 — 7 September 2026

- Fixes AI Biography action URLs for the supported webtrees 2.2.6 baseline. webtrees 2.2.6 registers custom-module actions as the named `module` route, while newer webtrees versions can use `ModuleAction::class`.
- Adds a compatibility URL helper that prefers `route('module', ...)` on webtrees 2.2.6 and falls back to `route(ModuleAction::class, ...)` on newer installations.
- Applies the compatibility helper consistently to Generate, Approve/Publish and Remove approved AI story actions.
- Retains the session-based normal POST/redirect workflow and administrator-only diagnostic isolation introduced in rc.15.

## 1.0.0-rc.15

- Isolates optional AI Biography failures from the deterministic Biography renderer.
- Adds administrator-only exception diagnostics to the AI panel and Biography fallback, including exception class, message, file and line.
- Keeps genealogy records unchanged when AI/session/publish integration fails.

# Changelog

## 1.0.0-rc.15

- Replaces the AI Biography AJAX workflow with normal webtrees POST → redirect → render actions for Safari/browser robustness.
- Keeps generated drafts in the current webtrees session instead of round-tripping narrative text and fingerprints through hidden form fields.
- Generate, approve/publish and remove-approved-story actions now all use the same session-backed workflow.
- Provider and generation errors are rendered inside the Biography panel after redirect.

## 1.0.0-rc.15 — 7 September 2026

- Changed AI Biography Generate/Publish/Remove actions to `ModuleAction::class`; this proved incompatible with the webtrees 2.2.6 named-route map and was corrected in rc.16.
- Prevents Safari from reporting “The string did not match the expected pattern.” when the embedded AI Biography request is submitted.
- Applies the same routing fix to generation, administrator approval/publication, and removal of an approved AI story.

## 1.0.0-rc.9

## 1.0.0-rc.10

- Fixes the Biography AI panel disappearing entirely when the integration readiness check returns false.
- Site administrators now always see the AI story panel with an explicit readiness diagnosis instead of a silent omission.
- Moves the AI story panel immediately below the opening Biography paragraph, before milestones, turning points and historical context.
- Splits the AI panel into its own view partial so its placement and readiness UI are easier to maintain.

- Makes AI Biography publication status explicit instead of silently hiding approval controls.
- Site administrators now see a clear note before generation explaining where the approval button will appear.
- If the installed AI Assistant cannot provide an evidence fingerprint, Biography explains that alpha.28 or later is required.
- After generation, Biography explicitly confirms when a draft is ready for approval or reports a missing-fingerprint integration problem.

## 1.0.0-rc.8

- Adds administrator approval/publishing for generated AI life stories without writing anything to the GEDCOM.
- Approved narratives are stored by Potts Biography together with the SHA-256 fingerprint of the exact privacy-filtered evidence packet used to generate them.
- On later page views, the saved narrative is shown only when the current visitor’s locally rebuilt evidence fingerprint exactly matches the published fingerprint. This prevents approved prose generated with broader administrator visibility from bypassing webtrees privacy.
- Administrators can still inspect a stale or temporarily unverifiable saved version, with a prominent warning, then regenerate and replace or remove it. Ordinary visitors fail closed and do not see mismatched saved prose.
- Regeneration creates a temporary draft and never overwrites the approved story until an administrator deliberately publishes it.
- Publication re-checks the evidence fingerprint to prevent a draft being approved after the underlying evidence has changed.

# 1.0.0-rc.7 — Optional AI Narrative Integration

- Adds an on-demand **Generate AI life story** panel inside Potts Biography for logged-in members.
- Integrates with **Potts AI Genealogy Assistant 0.1.0-alpha.27 or later** through a small public narrative-service method; Biography never reads or stores provider API keys.
- Keeps the existing deterministic introduction, chapters, media, historical context, notes and supporting records as the permanent fallback and evidence presentation.
- Sends no AI request merely by opening a Biography tab; generation occurs only after the member presses the button.
- Does not save generated prose to the GEDCOM or a Biography database/cache in this first integration.
- Hosted-AI narrative generation honours the AI Assistant living-person cloud setting and deliberately excludes free-text NOTE contents from its story packet.
- Adds plain-prose rendering so AI headings, Markdown links and HTML entities do not leak into the Biography presentation.
- Updates privacy, security, installation and testing guidance for the optional AI integration.

# 1.0.0-rc.6 — Migration Country Timeline Fix

- Restores country-aware historical context as the primary selection rule whenever dated places identify a person's countries of residence.
- Changes historical collections at the dated immigration, emigration or residence pivot instead of applying one visitor-selected collection across the entire lifetime.
- Uses visitor-selected or site-default Historical Facts collections only when no country can be inferred from visible genealogy records.
- Retains the optional Potts Historical Facts provider, translation loading and companion-module compatibility introduced in rc.5.

# 1.0.0-rc.5 — Optional Integration and Compatibility

- Uses Potts Historical Facts only when that module is installed and enabled.
- Adds a public-provider integration for Potts Historical Facts 1.1.1 while retaining compatibility with 1.1.0.
- Reads visitor/site collection choices, language-matched CSV files and persistent custom historical data through the companion module.
- Keeps country-aware historical context and migration pivots without making Historical Facts a hard dependency.
- Adds working PHP translation-file loading from `resources/lang/`.
- Documents compatible companion releases for Potts Fact Ages and Potts Relationship Context.
- Retains all multiple-family narrative fixes from rc.4.

# 1.0.0-rc.4 — Multiple-Family Narrative Intelligence

- Rebuilds the opening life summary from every visible spouse family instead of only the first marriage.
- Reports the number of children belonging to each relationship rather than assigning the total child count to the first spouse.
- Adds a separate total-parenthood sentence when more than one family is recorded.
- Uses factual wording such as “were the parents of” instead of assuming that both partners raised every child.
- Changes the chapter heading to “Marriages and family” when multiple family relationships are represented.
- Keeps the opening summary and the family chapter consistent by using the same family relationship model.
- Handles spouse families without a recorded marriage using neutral relationship wording.
- Orders recorded marriages chronologically for a clearer life-story sequence.

# 1.0.0-rc.3 — Multiple Marriage and Family Narrative Fix

- Builds the Marriage and family introduction from every visible spouse family rather than only the first marriage.
- Reports the number of children belonging to each relationship separately.
- Prevents the total number of children across multiple spouses from being attributed to the first spouse.
- Retains a total unique-child count for the At a glance summary.
- Handles spouse families without a recorded marriage fact using neutral family wording.

# 1.0.0-rc.2 — Editing Guidance Fix

- Removes the unreliable footer button that attempted to activate the Facts and events tab directly.
- Replaces it with clear, translation-ready guidance telling editors to select the Facts and events tab near the top of the individual page.
- Retains the read-only Biography presentation and all release-candidate compatibility, privacy and stabilisation work.

# 1.0.0-rc.1 — Potts Biography Release Candidate

- Renamed the public module title from Potts Life Story Engine to Potts Biography while retaining the internal folder, namespace and module identity for upgrade compatibility.
- Completed translation-readiness review and added contributor guidance.
- Added privacy and security documentation.
- Added safe biography-generation error handling with privacy-conscious server logging.
- Added cross-theme, responsive and print CSS safeguards.
- Expanded phone, tablet, desktop, theme, permission, performance and malformed-data regression checks.
- Reworked README and installation, upgrade, rollback and Custom Module Manager instructions.
- Removed alpha-era public wording and aligned version metadata for the 1.0 release candidate.

# 0.9.7-rc.1 — Release Candidate Preparation

- Prepared release-ready README, installation and upgrade guidance.
- Added a structured regression-test checklist for names, media, notes, privacy, historical context and responsive layouts.
- Documented compatibility with webtrees 2.2.x and rollback procedures.
- Clarified privacy behaviour and confirmed that no genealogy data is sent to external services.
- Retained the stable 0.9.6 feature set with no new story-generation behaviour.

# 0.9.6-alpha.2 — Research Note Containment Fix

- Prevents long note text, links and native webtrees note fields from escaping an event card.
- Adds safe wrapping for long words, URLs and unbroken text.
- Constrains images, tables, code blocks and embedded content to the available note width.
- Neutralises negative Bootstrap row gutters inside native note output.
- Retains the stabilisation, media placement and narrative improvements from 0.9.6-alpha.1.

# 0.9.6-alpha.1 — Stabilisation and Polish

- Added deterministic media-date candidate ranking.
- Deprioritised inferred dates that fall outside the person’s recorded lifetime.
- Added request-level media-context caching to avoid repeated resolution work.
- Prevented standalone NOTE records from appearing as timeline events while preserving event-note integration.
- Clarified administration guidance for reliable media dates and undated keepsakes.
- Retained all 0.9.5 media placement, age-caption and family-event safeguards.

# 0.9.5-alpha.11 — Event Media Age Caption Fallback

- Restores a media item's linked fact year when the resolved media year is missing at render time.
- Calculates the subject's age from the linked fact date as a final safety net.
- Preserves authoritative resolver dates and ages whenever they are available.

# 0.9.5-alpha.10 — StoryEvent Constructor Hotfix

- Fixes the fatal type error introduced in alpha.9 when ordinary facts were classified.
- Supplies the new media date source and confidence fields in the correct constructor positions.
- Preserves research notes as the final StoryEvent argument.
- Keeps the media context handoff and de-duplication improvements from alpha.9.

# 0.9.5-alpha.9 — Media Context Handoff Fix

- Preserves the resolved media date, age, date source and confidence through chapter placement and rendering.
- Fixes duplicated media links where an undated individual-level copy could replace the same media attached to a dated event.
- De-duplication now prefers explicit media dates and linked-event dates before general placement confidence.
- Restores captions such as `December 1989 · Age about 23` after media is moved to its most suitable biography chapter.
- Keeps all existing media placement safeguards and no-duplication behaviour.

# 0.9.5-alpha.8 — Media Context Resolver

- Added a dedicated `MediaContextResolver` and immutable `MediaContext` result.
- Media date selection is now performed once and shared by placement and age captions.
- Date priority is: media DATE, linked event DATE, media title, file title, filename, media note.
- A filename year can no longer override a reliable dated event.
- Administrative `CHAN/DATE` values remain excluded.
- Resolver reasons and confidence are retained for future diagnostics.
- Undated unattached media receives no invented date or age.

# 0.9.5-alpha.7 — Other People's Wedding Safeguard

- Stops filename-only words such as `wedding` from being treated as evidence of the subject's own marriage.
- Compares a photograph's reliable date with the subject's recorded marriage dates.
- Moves photographs from another person's wedding to Photographs and keepsakes when the dates do not match.
- Uses media-only wording for contextual checks so the linked fact cannot contaminate the decision.

# 0.9.5-alpha.6 — Media Date Provenance Fix

- Fixed a regression where a media record's `CHAN/DATE` edit timestamp could be interpreted as the photograph date.
- Removed raw media GEDCOM from inferred-year scanning.
- Preserved explicit media dates, title/filename/note years and linked-event dates in the intended priority order.
- Restored correct age captions for undated media attached to dated events.

# 0.9.5-alpha.5 — Childhood Family Photo Override

- Applies age-based contextual correction to all media links, including generic `EVEN Family Photo` facts.
- Recognises parents’ silver, golden and diamond wedding anniversaries even when the media is not linked to a marriage fact.
- Prevents photographs taken before age 16 from entering the subject’s own Marriage and family chapter solely because titles contain wedding, anniversary or family wording.
- Places childhood family-group photographs in Early years while preserving the original GEDCOM link as evidence.

# 0.9.5-alpha.5 — Reliable Media Dates and Age Priority

- Prioritises media-owned dates and years over the date of an incorrectly linked event.
- Uses age contradictions as a hard placement safeguard.
- Stops scanning linked fact GEDCOM when extracting a year from media metadata.
- Keeps undated, unattached media in Photographs and keepsakes without a fabricated year or age.
- Retains dated standalone media events as valid timeline evidence.

# 0.9.5-alpha.3 — Contextual Media Correction

- Prefer media DATE and years in media metadata over the linked fact date.
- Make strong contextual contradictions authoritative for narrative placement.
- Correct childhood photographs from parents' anniversaries that were attached to the subject's own marriage fact.
- Preserve the original GEDCOM association as supporting evidence without allowing it to force the wrong chapter.

# 0.9.5-alpha.2 — Narrative Placement Intelligence

- Added conservative contextual overrides for media attached to the wrong life event.
- Recognises parents’ silver, golden, diamond and general wedding-anniversary photographs.
- Prevents childhood photographs from being presented as the subject’s own marriage evidence.
- Adds contextual age captions to family, group, school, reunion and anniversary photographs.
- Adds relative-time chapter bridges for closely spaced life stages.
- Retains explicit GEDCOM links as supporting evidence while allowing strong contradictory context to choose the correct story chapter.

# 0.9.5-alpha.1 — Age-aware Storytelling

- Added age-at-event captions to dated biography event cards.
- Added age context to marriage, education, migration and career chapter narratives.
- Added age context to turning-point summaries where reliable dates exist.
- Uses webtrees’ `Age` calculation and suppresses invalid or implausible ages.
- Retained the responsive Biography layout, intelligent media placement and Facts and events separation.

# 0.9.4-alpha.3 — Turning Point Link Contrast

- Darkens the linked chapter headings inside the **Turning points** cards for clearer readability.
- Keeps visited links the same dark biography heading colour instead of allowing browser or theme link styles to fade them.
- Adds a clear accent-colour hover and keyboard-focus state with an underline.
- Retains the existing year, descriptive text and chapter accent colours.

# 0.9.4-alpha.2 — Key Moments and Story Emphasis

- Gives major life events a discreet **Key moment** label.
- Adds stronger visual emphasis to birth, migration, marriage, military service, divorce, wills and death without changing chronology.
- Renames grouped **Featured record** labels to **Story highlight** so supporting evidence reads more naturally in the biography.
- Keeps standard and minor records visually quieter, helping readers distinguish the shape of the life from the underlying evidence.
- Includes responsive badge sizing for phones and tablets.

# 0.9.4-alpha.1 — Turning Points and Story Highlights

- Adds a selective **Turning points** panel near the opening of the Biography.
- Identifies major changes such as migration, marriage, military or public service, defining career work, retirement and death.
- Uses the person’s preferred narrative name in turning-point summaries.
- Links each turning point directly to its relevant biography chapter.
- Keeps the feature intentionally concise so it does not duplicate the full milestone strip or chapter navigation.
- Provides a swipeable, touch-friendly presentation on phones.

# 0.9.3-alpha.3 — Possessive Wording and Facts Tab Link Fix

- Corrects preferred-name chapter wording, for example “The beginnings of Lyle’s recorded story.”
- Corrects fallback early-years wording to use the possessive form of the preferred narrative name.
- Updates the Biography footer link to use webtrees’ required `#tab-personal_facts` fragment so the Facts and events tab is activated rather than merely scrolling the page.

# 0.9.3-alpha.2 — Biography Intelligence and Name Guidance

- Renames the opening insight panel to **At a glance** and retains the strongest automatically generated life highlights.
- Adds a preferred-name assistant to the administration page.
- Documents the supported name priority: starred given name, `NICK`, then first given name.
- Uses the cleaned formal name in the Biography heading and the preferred narrative name in story text and historical context.
- Builds the Facts and events footer link from the individual URL and appends `#personal_facts` reliably.

# 0.9.3-alpha.1 — Identity & Names

- Detects the preferred “known as” given name when a token ends in `*` in the primary GEDCOM `NAME` record.
- Falls back to `NICK`, then the first given name.
- Uses the formal name for the first introduction and the preferred narrative name afterwards.
- Removes the private asterisk marker from all public biography text.
- Uses cleaned formal names for spouses.

## 0.9.2-alpha.2

- Removes standalone source-citation pseudo-events such as `Source citation @S2@` from the Biography timeline.
- Keeps source references attached to genuine facts and events available through their normal supporting records.
- Corrects the footer link so **View or edit the Facts and events** opens the core `personal_facts` tab.

# Changelog

## 1.0.0-rc.11

- Fix Biography/AI discovery after the Potts AI Genealogy Assistant folder rename.
- Accept both `potts_ai_genealogy_assistant` and legacy `webtrees-ai-assistant` internal module names.
- Fall back to capability discovery so future folder renames do not silently break Biography integration.

## 0.9.2-alpha.1 — Research Notes Integration

- Reads visible inline and shared notes attached to individual and family events.
- Shows short notes directly with the event they explain.
- Places longer notes in an expandable Research notes section to keep biographies readable.
- Uses webtrees’ native note renderer so links, Markdown, privacy and shared-note behaviour remain consistent with core webtrees.
- Keeps Biography read-only; notes continue to be added and edited in Facts and events.
- Adds administration guidance explaining how event notes appear in Biography.

## 0.9.1-alpha.3 — Refined transitions and chapter stages

- Removed locale thousands separators from all years used in narrative transitions.
- Added varied transition openings based on chapter, date and story profile.
- Added book-like life-stage labels above chapter titles.
- Replaced prominent raw event counts with quieter supporting-event metadata.
- Avoided unnecessary generic transitions where they do not improve the story flow.

## 0.9.1-alpha.2 — Story transitions

- Adds short narrative bridges between consecutive biography chapters.
- Uses the next chapter’s earliest usable year where available.
- Adapts transition wording for teaching, military, farming and general life stories.
- Improves reading flow without changing facts, media placement or the Facts and events tab.
- Keeps transitions compact and mobile friendly.

# 0.9.0-alpha.4 — Timeline fact filter

## 0.9.1-alpha.2 — Rich chapter openings

- Adds short, profile-aware chapter subtitles that read like book section introductions.
- Gives each chapter narrative a clearer, publication-style opening panel.
- Adds career-specific subtitle language for teachers, military service, farming, mining, faith and public service profiles.
- Improves reading rhythm and visual separation between narrative, media and supporting evidence.
- Keeps the responsive phone layout and existing media-placement engine unchanged.


## 0.9.0-alpha.5 — Family-link suppression fix

- Declares `INDI:FAMC`, `INDI:FAMS`, `FAM:HUSB`, `FAM:WIFE` and `FAM:CHIL` as handled by Biography.
- Prevents structural family-link records such as “Family as a spouse”, “Family as a child”, “Husband”, “Wife” and “Child” from appearing in the core Facts and events tab when the standard Families tab is disabled.
- Keeps the Biography family navigator and narrative family information unchanged.

- Added a central `TimelineFactFilter` as the single authority for excluding structural GEDCOM records from biography processing.
- Explicitly excludes `FAMC`, `FAMS`, `HUSB`, `WIFE`, `CHIL`, housekeeping identifiers and change records.
- Applied the filter to biography fact collection and timeline-based media matching.
- Prevents family relationship structures from being interpreted as life events by the Biography engine.
- Retains genuine spouse-family events such as marriage, engagement, divorce and annulment.

## 0.9.0-alpha.3 — Curated story layout

- Places chapter media immediately after the chapter narrative.
- Selects the strongest event-related photograph as the chapter hero image.
- Shows up to three supporting photographs in a compact gallery.
- Separates documentary records from photographs.
- Adds a clear visual transition into key events and supporting records.
- Preserves age/year captions, native webtrees media rendering and click-to-enlarge behaviour.
- Retains the responsive phone layout and no-duplication rules.

## 0.9.0-alpha.2 — Timeline intelligence

- Compares effective media dates with nearby dated life events.
- Gives stronger placement weight to exact and near-year matches for marriage, education, career, migration, service and final-years events.
- Avoids ambiguous timeline matches when two different chapters are equally plausible.
- Calculates age at the effective media year.
- Adds year and age captions beneath biography media where dates are available.
- Retains the adult christening/baptism safeguard and the Photographs and keepsakes fallback.

## 0.9.0-alpha.1 — Placement engine foundation

- Replaced hard-coded media chapter assignment with a weighted scoring engine.
- Added effective media-year extraction from linked facts, media dates, titles, filenames and notes.
- Explicit GEDCOM event links now receive the highest placement priority.
- Added timeline sanity checks so adult christening or baptism photographs are not treated as early-years material unless explicitly linked to that event.
- Added a safe Photographs and keepsakes fallback for weak or ambiguous matches.
- Retained single-placement and no-duplication behaviour.
- Stored chapter scores, confidence, effective year and placement reasons internally for future administrator diagnostics.

## 0.8.2-alpha.2 — Intelligent media placement

- Adds a formal confidence-based media placement hierarchy.
- Media explicitly linked to a recognised life event remains with that event.
- Strongly labelled standalone media, such as wedding, baptism, school, military or funeral material, is assigned to the matching chapter.
- Generic timeline photographs, portraits, letters and keepsakes now move to Photographs and keepsakes instead of being forced into the nearest chapter.
- Removes broad family-keyword matching that could incorrectly move ordinary family photographs into Marriage and family.
- Keeps each media object in one best location to prevent duplication.
- Retains native webtrees rendering, privacy controls, curated galleries and responsive layouts.

## 0.8.2-alpha.1 — Story-first chapter layout

- Places chapter photographs and documents immediately after the chapter narrative and before supporting facts.
- Keeps media linked directly to an event with that event's chapter unless a stronger explicit match exists.
- Improves handling of photographs attached to marriage, baptism, education, occupation and other associated event records.
- Retains curated featured media, separate photographs and documents and no-duplication rules.
- Removes redundant “Photograph” labels beneath image captions.
- Adds visual hierarchy refinements for featured images, documentary records and supporting evidence.

# Changelog

## 0.8.1-alpha.2 — Northern Ireland migration pivot

- Recognises `Northern Ireland` and `N Ireland` in GEDCOM place names.
- Uses the United Kingdom historical collection for the Northern Irish period.
- Pivots to the destination country from the dated immigration or first strong residence record.
- For year-only migration dates, the destination country begins in the migration year.


## 0.8.1-alpha.1 — Country-aware historical context

- Builds a dated country-of-residence timeline from visible birth, immigration, residence, census, marriage, occupation, education, retirement, death and burial facts.
- Uses the matching Potts Historical Facts country collection for each period of the person’s life.
- Pivots historical context when the recorded country changes, such as Ireland to Australia after immigration.
- Keeps world-history events available across every country period.
- Reserves historical context from each recorded country where suitable events exist.
- Labels historical events with the country collection that supplied them.
- Falls back to the visitor’s selected historical collection when no country can be inferred.

## 0.8.0-alpha.1 — Responsive Biography

- Rebuilt the biography header as a true single-column phone layout.
- Prevented later desktop theme rules from restoring a squeezed two-column header on narrow screens.
- Centred the portrait, name, lifespan and life badges on phones.
- Made occupation badges wrap naturally instead of collapsing into narrow vertical pills.
- Added horizontally scrollable life statistics, milestones and chapter navigation.
- Stacked the biography and sidebar areas cleanly on phones.
- Improved mobile event cards, grouped records, media galleries and touch targets.
- Added two-column phone galleries with a one-column layout on very narrow screens.
- Added reduced-motion support and stronger overflow protection.

## 0.7.0-alpha.15

- Added a curated chapter-media layout with one featured photograph and up to three supporting photographs shown initially.
- Separated photographs from documents and records inside each chapter.
- Collapsed additional photographs and documents behind clear “View more” controls.
- Kept title-only media references in a separate related-records section.
- Improved media classification so baby, birth, christening and baptism material is assigned to Early years before broad family matching is considered.
- Preserved native webtrees media rendering, privacy and click-to-enlarge behaviour.

## 0.7.0-alpha.14

- Resolves nested `OBJE` links inside events before classifying and rendering media.
- Converts descriptive media facts such as “Family Photo” into their actual linked Media objects.
- Prevents duplicate title-only media cards when a usable linked media object exists.
- Uses webtrees’ native `Media::displayImage()` selection so the first genuinely displayable file is chosen.
- Keeps media privacy, click-to-enlarge behaviour and chapter placement intact.

# Changelog

## 0.7.0-alpha.13

- Prioritises media records with attached displayable files in chapter galleries.
- Moves title-only PHOTO, LETTER and similar facts into a compact related-media-records section.
- Prevents generic record tiles from appearing ahead of real photographs.
- Refines single-image sizing while retaining natural aspect ratios and native webtrees rendering.

## 0.7.0-alpha.12

- Removed the fixed 4:3 frame from biography media cards.
- Media now follows its natural aspect ratio, including panoramic photographs and tall documents.
- Increased the native webtrees preview request to 360 × 270 while retaining a single preview source.
- Single illustrations can use a wider card while multi-item galleries remain compact and responsive.
- Preserved webtrees click-to-enlarge behaviour and mobile layouts.

## 0.7.0-alpha.11

- Increased native Album-style previews from 100 × 100 to 180 × 135 pixels.
- Replaced full-width single-image frames with compact media cards.
- Kept chapter galleries responsive with two columns on phones and one column on very narrow screens.
- Preserved webtrees click-to-enlarge behaviour and native media handling.

## 0.7.0-alpha.10

- Replaced custom biography preview logic with webtrees core `MediaFile::displayImage()`, matching the Album tab.
- Preserved webtrees gallery links, MIME handling, privacy and external-media behaviour.
- Limited each media file to one compact 100 × 100 core thumbnail request by suppressing 2×, 3× and 4× `srcset` variants.
- Removed the custom JavaScript image-fallback handler.
- Added layout support for media objects containing multiple files.

## 0.7.0-alpha.9

- Stopped using the server-side `media-thumbnail` route in Biography chapters.
- Streams protected original media files directly and scales them in the browser.
- Added lazy loading and asynchronous decoding to reduce initial page load.
- Avoids HTTP 508 resource-limit failures caused by bursts of thumbnail generation.
- Keeps click-to-enlarge gallery behaviour and clear fallbacks for unsupported formats.

## 0.7.0-alpha.8

- Replaced direct original-image previews with webtrees' native thumbnail renderer for standard images.
- Disabled high-density `srcset` variants to avoid inconsistent 2x/3x/4x thumbnail failures.
- Added support for legacy media records whose `FILE` value has no extension but whose `FORM` or `TYPE` identifies an image.
- Falls back once from the thumbnail to the protected original image before showing a clear unavailable tile.
- Keeps all previews compact and click-to-enlarge.

## 0.7.0-alpha.7

- Added a dedicated central media renderer.
- Tries the protected original image first and the signed webtrees thumbnail second.
- Replaces failed previews with an informative file tile instead of a blank holder.
- Recognises common image formats, including HEIC/HEIF/TIFF candidates, while preserving click-to-open behaviour.
- Keeps all media rendering logic out of the biography template for easier maintenance.

## 0.7.0-alpha.6

## 0.7.0-alpha.6

- Added resilient thumbnail previews with an original-image fallback.
- Prevented the same media object from appearing in multiple chapters.
- Renamed chapter media groups according to their contents: Photographs, Illustrations and records, or Photographs and records.


- Fixed the Biography administration page by using the registered webtrees control-panel route.
- Replaced generated thumbnail URLs with the protected original-media download route for reliable image loading.
- Retained compact thumbnail presentation, click-to-enlarge gallery behaviour and external-media support.

## 0.7.0-alpha.4

- Fixed biography thumbnails for externally hosted media and mixed media storage.
- Switched thumbnail rendering to webtrees' native `MediaFile::displayImage()` method.
- Retained the standard webtrees gallery viewer when a thumbnail is selected.
- Preserved compact thumbnail sizing and responsive phone layouts.

## 0.7.0-alpha.3

- Replaced responsive `srcset` thumbnail generation with a single reliable signed thumbnail URL.
- Kept thumbnails clickable through the standard webtrees full-image gallery viewer.
- Added a module administration guidance page with recommended individual-tab setup.
- Recommended placing Biography first while retaining Facts and events for editing and research.
- Documented optional removal of duplicate Potts Fact Ages and Album tabs.

# 0.7.0-alpha.2

- Reworked biography media as compact thumbnails.
- Uses webtrees' built-in gallery link so thumbnails open the full media viewer.
- Removed invalid nested links around generated image markup.
- Reduced thumbnail requests from 720 × 480 to 240 × 180 for faster and more reliable loading.
- Removed lazy-loading from visible biography thumbnails so full-page captures and long-page views do not leave blank placeholders.
- Constrained generated gallery links and images so media cannot expand beyond its card.
- Retained a document placeholder linked to the media record for non-image files.
- Improved two-column phone layout with a single-column fallback on very narrow screens.

# 0.7.0-alpha.1

- Introduced the first read-only illustrated Biography presentation.
- Display linked media objects inside the chapters they support.
- Added responsive chapter galleries for photographs, newspapers, letters, certificates and documents.
- Added a discreet link back to the standard Facts and events tab for research and editing.
- Added phone-first layouts, horizontal milestone navigation and larger touch targets.
- Preserved webtrees privacy controls and the original GEDCOM records.

## 0.6.4-alpha.1

- Added a dedicated media-classification layer for photographs, newspaper items, letters, certificates, documents and keepsakes.
- Automatically associates media-like records with the most relevant biography chapter, including family, education, career, service, homes, migration, early years and final years.
- Added chapter-level “Illustrations and records” groups when multiple related media items are available.
- Prevented recognised media records from falling into “Other parts of the story” unnecessarily.
- Added internal media kind, target chapter and confidence metadata to prepare for illustrated chapter layouts in a later release.
- Preserved generic or uncertain media in the Photographs and keepsakes chapter.

## 0.6.3-alpha.1

- Added richer, human-readable summaries for grouped career, residence, education, service and keepsake records.
- Improved date-range calculation so grouped periods use the earliest and latest recorded years.
- Improved featured-record selection using event detail, place, date and chapter-specific relevance.
- Added clearer wording for short and long careers, mixed roles, multiple residences and educational stages.
- Preserved all supporting records inside expandable groups.

## 0.6.2-alpha.3

### Fixed
- Removed sticky positioning from the chapter navigation so it no longer overlaps chapter headings or event cards.
- Kept chapter links within the biography content column.
- Improved wrapping and spacing for tablet and mobile layouts.
- Preserved adaptive story profiles, chapter ordering and anchor navigation.

# Changelog

## 0.6.2-alpha.2

- Fixed an undefined StoryProfile variable when creating grouped chapter titles.
- Passed the detected adaptive story profile through the grouping pipeline.
- Preserved adaptive career naming and chapter ordering without changing visible GEDCOM facts.

## 0.6.2-alpha.1

- Added adaptive story profiles for educators, military service, farming, mining, faith, migration and public life.
- Added dynamic chapter ordering so the biography emphasises the most important themes in each person’s life.
- Added profile-aware career and community narratives.
- Added a subtle Story focus label to the biography introduction.
- Added profile-specific “Did you know?” insights while preserving all visible GEDCOM facts.


## 0.6.1-alpha.1

- Added event importance scores for major, supporting and minor records.
- Added featured records to grouped career, residence, education, service and keepsake cards.
- Added an optional cover quotation drawn from suitable visible notes.
- Improved story hierarchy without changing GEDCOM data or privacy behaviour.


## 0.6.0-alpha.2

- Improved historical-context ranking using the individual’s visible places and occupations.
- Reduced the initial historical display to three events with an expandable remainder.
- Added broader topic de-duplication so overlapping descriptions of the same war or social change are not repeated.
- Replaced technical age labels with person-centred wording.
- Added internal chapter associations to historical events for future in-story placement.
- Refined the historical-context heading and explanatory text.

## 0.6.0-alpha.1

- Added historical context integration with the installed Potts Historical Facts module.
- Reads the visitor’s selected historical collection where available.
- Filters historical events to the individual’s recorded lifetime.
- Selects a concise set of significant events and displays the person’s approximate age.
- Includes source links and gracefully hides the panel when Potts Historical Facts is unavailable.

## 0.5.0-alpha.1

- Added a richer rule-based Narrative Composer with more natural biography prose.
- Added gender-aware pronouns and reduced repeated use of the person’s full name.
- Reworked opening biographies to connect birth, career, marriage, family and final years more naturally.
- Improved chapter introductions for early years, education, careers, residences and family life.
- Replaced technical milestone labels with human-readable life stages such as Born, Married, Career, Retired and Died.
- Improved “Did you know?” insights and grouped-record summaries.
- Removed preview wording from the Biography presentation.
- Prepared the narrative structure for future chapter-based media placement.

## 0.4.0-alpha.1

- Added a key life milestones strip linking to relevant biography chapters.
- Added sticky chapter navigation for long biographies.
- Added deterministic “Did you know?” highlights based on visible career, residence, family, migration and service records.
- Improved the opening biography and chapter prose so it reads more naturally.
- Added a dedicated Photographs and keepsakes chapter for media-like custom events.
- Added expandable keepsake grouping and clearer “Show details” prompts.
- Improved marriage and family narrative text.

## 0.3.0-alpha.1

- Added a deterministic narrative engine that creates a readable biographical introduction from visible GEDCOM facts.
- Replaced technical chapter titles with more natural headings such as Early years, Marriage and family, Teaching career and Places called home.
- Added smarter career chapter naming based on recorded occupations.
- Rewrote chapter introductions in more natural language.
- Improved grouped career, residence, education and service summaries.
- Renamed the individual tab from Life story to Biography.

## 0.2.0-alpha.2

- Fixed class loading for grouped story objects.
- Added smart grouping for repeated occupations, residences, education and military records.
- Added chapter introductions and expandable grouped event cards.

## 0.1.0-alpha.2

- Fixed module booting before a PSR-7 request is available.
- Added the first chapter-based life story view.
