# Potts Biography

Potts Biography is a privacy-aware individual-page tab for webtrees. It transforms the genealogy records visible to each visitor into a readable, illustrated life story with chapters, ages, historical context, research notes and intelligently placed media.

**Release candidate:** 1.0.0-rc.27  
**Compatibility:** webtrees 2.2.x  
**PHP:** the same supported PHP versions as the installed webtrees 2.2 release

The internal module folder and PHP namespace remain `potts_life_story_engine` and `PottsLifeStoryEngine` so existing installations can upgrade without creating a second module or losing their tab settings.

## Update channels

The webtrees and Custom Module Manager update feed (`latest-version.txt`) follows the most recent **regular release** on GitHub, currently `1.0.0-rc.6`. This historical release has an RC version number but is published as a regular release. The newer `1.0.0-rc.27` remains a GitHub pre-release for opt-in testing; download its installation ZIP manually from [Releases](https://github.com/PottsNet/potts-life-story-engine/releases). Existing installations of that newer candidate do not need to downgrade. Future pre-releases do not advance the regular update feed.

## Highlights

- Readable chapters generated from visible GEDCOM facts
- Preferred-name support using `NICK` or a starred known-as given name such as `Charles Henry Lyle* /Potts/`
- Age-aware event wording and media captions
- Country-aware historical context that can pivot after migration
- Research notes displayed with their supporting events
- Intelligent media placement with reliable date and age inheritance
- Curated photographs, documents and keepsakes
- Turning points, story highlights and chapter transitions
- Responsive phone, tablet, desktop and print layouts
- Read-only presentation that leaves editing in webtrees Facts and events
- Optional on-demand AI-written life story through Potts AI Genealogy Assistant; the deterministic Biography remains the fallback

## Installation

1. Download the release asset ZIP. Do not use GitHub’s automatically generated “Source code” archives.
2. Extract the ZIP and copy the included `potts_life_story_engine` folder into `webtrees/modules_v4/`.
3. Open **Control panel → Modules → Individual page tabs**.
4. Enable **Potts Biography**.
5. Move it to the first position when it should be the default reading tab.
6. Keep **Facts and events** enabled for adding and editing genealogy records.

For upgrades and rollback instructions, see `INSTALL.md`.

## Recommended tab setup

- Potts Biography first
- Facts and events second
- Specialist research tabs after these

Administrators may optionally disable Album or Potts Fact Ages when Potts Biography already provides the desired visitor-facing presentation.


## Optional AI-written narrative

Potts Biography 1.0.0-rc.17 can use **Potts AI Genealogy Assistant 0.1.0-alpha.28 or later** as an optional narrative engine. **Alpha.29 or later** enables the historical-setting enhancement and v2 evidence fingerprint. The integration is deliberately on demand: opening a Biography tab never creates an AI request. When a logged-in member presses **Generate AI life story**, Biography asks the enabled AI module to prepare a privacy-filtered structured story packet and turn it into richer prose.

The AI module remains responsible for provider selection, API keys, model settings and living-person cloud policy. Biography does not read or duplicate those settings. Free-text NOTE contents are not supplied to hosted AI in this integration. The generated prose is displayed in the current page only and is not written to the GEDCOM or persisted by Biography. If the AI module is absent, disabled, unconfigured, unavailable or blocked by privacy settings, the existing deterministic Biography continues normally.

## Optional companion modules

Potts Biography has no hard dependency on another Potts module. It continues to generate biographies when the companion modules below are absent.

- **Potts Historical Facts 1.1.1 or later** supplies the Historical context section through a public provider. Biography respects whether the module is enabled, its enabled/default collections, visitor choices, language-matched CSV files and persistent custom data. Version 1.1.0 remains supported through a conservative compatibility reader.
- **Potts Fact Ages 1.0.1 or later** is recommended when both modules are enabled because it excludes Biography cards from its title-tile age enhancer.
- **Potts Relationship Context 0.1.1 or later** is recommended because it keeps the overall relationship summary while excluding Biography cards from fact-level label injection.
- **Potts Modern Theme** is optional. Biography includes its own responsive styling and should also work with standard webtrees themes.

## Preferred names

The story uses the first available name in this order:

1. A given name ending in `*`, for example `Charles Henry Lyle* /Potts/`
2. GEDCOM `NICK`
3. First given name

The formal full name is retained for the first introduction. The asterisk is never displayed publicly.

## Media dating and placement

For the most reliable result:

- attach media to the fact it illustrates
- add a genuine media date where known
- use clear media titles
- avoid relying only on filenames for dates

Undated, unattached media remains visible in **Photographs and keepsakes** without an invented year or age.

## Privacy and security

Potts Biography uses webtrees records and native media rendering. It follows the visibility decisions already made by webtrees and does not create a separate genealogy database. Normal Biography rendering is local. The optional **Generate AI life story** action can send a privacy-filtered structured story packet to the provider configured in Potts AI Genealogy Assistant, but only after a logged-in member deliberately requests it. Hosted-AI story mode excludes free-text NOTE contents and honours the AI module's living-person cloud setting. See `PRIVACY.md` and `SECURITY.md`.

The standard custom-module version check may request `latest-version.txt` from the GitHub repository when an administrator opens module-management pages. No genealogy data is included in that request.

## Themes and devices

The module includes self-contained styling and is intended to work with Potts Modern Theme and standard webtrees themes. Before publishing 1.0.0, test at least one standard theme at phone, tablet and desktop widths using `TESTING.md`.

## Translation

All visitor-facing module text is passed through webtrees translation helpers. Translation contributors can add language files under `resources/lang/`. See `TRANSLATING.md`.

## Custom Module Manager

The module implements the webtrees custom-module version and update interfaces. For Custom Module Manager releases:

- upload the prepared release asset ZIP
- keep the top-level folder named `potts_life_story_engine`
- publish `latest-version.txt` in the repository root
- use semantic version tags such as `v1.0.0-rc.8` and `v1.0.0`

## Support

Report issues at the repository issue tracker. Include the webtrees version, module version, active theme, a privacy-safe GEDCOM extract and a screenshot where practical.

## Licence

See `LICENSE`.


### Approved AI Biography prose

From 1.0.0-rc.8, administrators can approve a generated AI life story. The approved prose is stored in Potts Biography, not in the GEDCOM. A SHA-256 administrator fingerprint binds it to the privacy-filtered evidence used for approval. From rc.23 with Potts AI Genealogy Assistant alpha.46+, the same prose may also receive a separate **public-safe fingerprint** after deterministic validation against signed-out webtrees evidence. A signed-out visitor can see the approved prose only while that public fingerprint still matches the current public evidence. The public certification does not make an AI call and does not bypass webtrees visibility rules.

From rc.24, a site administrator may explicitly choose **Public display override** when automatic public certification is withheld. The override affects only that one approved Biography story and never changes webtrees privacy settings or GEDCOM data. It requires a deliberate acknowledgement and is allowed only when the individual record itself is public to signed-out visitors. From rc.25, new overrides are protected by a Biography-owned SHA-256 evidence-change guard over the underlying subject/immediate-family/directly linked source-note-media evidence, avoiding session-dependent administrator-fingerprint reconstruction during anonymous requests. Revalidation clears the override and requires a fresh editorial decision if certification is still withheld.

### AI Biography readiness diagnostics

From 1.0.0-rc.15, administrators always see the AI story panel immediately after the opening Biography paragraph. If generation is unavailable, the panel reports whether the AI Assistant is missing, disabled, incompatible, using Local Ollama, blocked by living-person privacy, or otherwise not ready. No API key value is displayed.

### AI Biography historical setting (rc.17)

With Potts AI Genealogy Assistant alpha.29+, Biography supplies a compact selection of the historical-context items already chosen by Potts Historical Facts for the person’s visible lifetime and recorded countries/regions. The narrative may use no more than two brief items to help the reader picture the period. This context is optional: if it does not genuinely illuminate the person’s recorded life, the AI is instructed to omit it.

The AI must not infer that the person witnessed, supported or was personally affected by a historical event simply because it happened during their lifetime. Newly approved stories fingerprint the selected historical context together with the genealogy evidence. Existing approved stories remain on the original fingerprint until deliberately regenerated.


### Create with ChatGPT

From 1.0.0-rc.19, site administrators can use their own ChatGPT account without an API key. **Prepare ChatGPT evidence package** can include the privacy-permitted structured Biography evidence, selected Potts Historical Facts context and compact source-note/transcription excerpts supplied by Potts AI Genealogy Assistant alpha.41+. The administrator pastes that prompt into ChatGPT, pastes the complete returned response back into the Biography panel, and selects **Validate ChatGPT story**. ChatGPT may research historical setting on the web under strict place/period/topic rules, but must not web-search the individual or family. Any external historical claims used are returned in a `[[HISTORICAL_RESEARCH_SOURCES]]` appendix, stored separately from the prose and displayed as contextual references after publication. The evidence fingerprint is rechecked at publication time. Nothing is sent to ChatGPT automatically and Potts Biography never stores ChatGPT login credentials. From rc.21 with Potts AI Genealogy Assistant alpha.45+, approved stories use narrative-authority fingerprints. Hosted Groq/OpenAI stories use v5, limited to structured genealogy and recorded naming evidence that can authorise hosted prose. Manual ChatGPT stories use v6, which additionally includes the authorised source-note/transcription excerpts that ChatGPT may use. Citation/source-record/media mechanics and Historical Facts presentation context no longer by themselves block a signed-out story. Administrators can explicitly revalidate an older approved story and rebind the same prose to the appropriate v5/v6 profile when it still passes the current deterministic evidence checks. After publishing or revalidation, Biography reports whether the story's narrative-authorising evidence also matches the signed-out visitor view. From rc.22, **Revalidate approved story** is available for every approved story, not only stories already marked stale or unverified, so administrators can explicitly recheck signed-out/public eligibility at any time.

From rc.23 with Potts AI Genealogy Assistant alpha.46+, publishing or revalidation also performs a **second deterministic certification against signed-out evidence**. If the approved prose remains supportable without using private-only structured evidence, Biography stores a public-safe fingerprint alongside the administrator fingerprint. This allows public display even when the administrator can see additional unrelated genealogy. If the prose appears to use private-only facts/relatives, certification is withheld. Manual ChatGPT remains stricter when source-note/transcription excerpts differ at public visibility.
