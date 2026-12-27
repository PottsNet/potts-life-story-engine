# Privacy review

Potts Biography is a read-only presentation module.

## Normal Biography rendering

- It reads records through webtrees objects and visibility rules.
- It uses native webtrees media rendering and access checks.
- It does not bypass private-person, private-fact, note or media restrictions.
- It does not create a separate copy of genealogy data.
- Opening or reading a Biography does **not** send genealogy data to an AI provider.
- It does not use telemetry, tracking pixels or analytics.
- It does not write names, notes, GEDCOM text or media details to its own error logs.

## Optional AI-written narrative

From 1.0.0-rc.14, a logged-in member can deliberately press **Generate AI life story** when Potts AI Genealogy Assistant 0.1.0-alpha.28 or later is installed, enabled and configured.

- Biography does not hold, copy or expose the Groq/OpenAI API key. Provider configuration remains inside Potts AI Genealogy Assistant.
- The AI Assistant prepares the privacy-filtered structured story packet and applies its own living-person cloud setting before any hosted request.
- Free-text NOTE contents are deliberately excluded from the hosted-AI story packet because notes may mention living people.
- The generated prose is returned to the current Biography page and is not written to GEDCOM or stored by Potts Biography in this release.
- If AI generation is unavailable or disallowed, the deterministic Biography remains visible and unchanged.
- Browser-local Ollama is not invoked by this server-side Biography integration.

The standard custom-module update check may contact the configured GitHub raw-content URL from an administrator-facing module page. That request contains no genealogy data.

Before release, test signed-out and signed-in views for living people, restricted facts, shared notes and protected media. Also verify that the AI generation control is absent when the active AI privacy policy does not permit the person.


## Approved AI narratives (1.0.0-rc.14+)

An administrator may save an AI-generated narrative as the approved Biography story. The saved record contains the prose, provider/model labels, publication timestamp and a SHA-256 fingerprint of the exact privacy-filtered evidence packet used for generation. It does not contain the provider API key and it does not alter the GEDCOM.

Before displaying that saved prose to a later visitor, Biography locally rebuilds the evidence packet under that visitor’s current webtrees visibility and compares fingerprints. The narrative is shown only when the fingerprints match exactly. If privacy rules hide any evidence that affected the generated packet, the fingerprint differs and the saved prose is withheld. Administrators can inspect mismatched/stale versions for maintenance.

### Historical context sent to the provider

From rc.17, when the installed Potts AI Genealogy Assistant supports Biography integration v2, Biography may also send a small list of historical-context items already selected by Potts Historical Facts for the person’s privacy-permitted lifetime/place profile. These are public historical facts rather than additional living-person genealogy, and they are fingerprinted with the genealogy packet for publication safety.


## Manual ChatGPT workflow (rc.19+)

The **Create with ChatGPT** workflow is visible only to a site administrator. Potts Biography prepares a copy-ready evidence package locally; it does not transmit that package to OpenAI or sign in to ChatGPT on the administrator’s behalf. The administrator deliberately copies the package into their own ChatGPT account and pastes the finished prose back into Biography. Potts Biography stores no ChatGPT password, session cookie, access token or subscription credential.

Before an imported ChatGPT story becomes a publishable draft, Potts AI Genealogy Assistant validates it against the current privacy-permitted identity anchors, authorised fact ledger and evidence fingerprint. Living-person cloud restrictions configured in Potts AI Genealogy Assistant still apply to preparation and validation of this manual external-AI workflow.


From rc.19 with Potts AI Genealogy Assistant alpha.41+, the administrator-prepared package may include excerpts from NOTE/TEXT content on cited source records that are visible to the current administrator. These excerpts are not sent automatically: the administrator sees and deliberately copies the package. Because free-text source notes can contain names or other private information not represented by webtrees links, the Biography UI reminds the administrator to review the package before copying it to ChatGPT. Ordinary Groq Biography generation continues to exclude free-text NOTE contents.

External web research is permitted only for historical setting in the manual ChatGPT workflow. The package forbids person/family genealogy searches. External historical sources returned by ChatGPT are stored separately from genealogy evidence and are presented as contextual references rather than proof of personal facts.

## Narrative-authority fingerprints and public certification (rc.21+)

With Potts AI Genealogy Assistant alpha.45+, newly approved hosted Groq/OpenAI stories use fingerprint v5 and manual ChatGPT stories use fingerprint v6. v5 covers structured personal/family facts and recorded naming evidence that can authorise hosted prose. v6 additionally covers authorised source-note/transcription excerpts because the manual ChatGPT workflow may use that text. Citation mechanics, source-record metadata, media links, navigation URLs and Historical Facts presentation context are excluded from v5/v6.

From rc.23 with Potts AI Genealogy Assistant alpha.46+, an administrator approval fingerprint is no longer required to be byte-identical to the least-privileged public packet before the prose can ever be shown publicly. Instead, publishing/revalidation may create a **second public-safe fingerprint**. The AI Assistant rebuilds the Biography evidence at signed-out webtrees access, validates the same prose deterministically against that evidence and compares administrator-only evidence with public evidence. No AI provider is contacted for this certification.

The public certification is deliberately fail-closed. If the prose appears to name or use a private-only relative or structured fact, no public fingerprint is stored. Manual ChatGPT is stricter: if authorised source-note/transcription excerpts differ between administrator and public visibility, public certification is refused because the prose may have used any of those excerpts.

On a later signed-out page view, Biography recalculates the signed-out fingerprint and shows the approved prose only while it matches the stored public-safe fingerprint. If public evidence changes or cannot be verified, the approved story is withheld and the deterministic Biography remains available.

For any approved story, an administrator may choose **Revalidate approved story**. The action rechecks the saved prose, refreshes the administrator fingerprint and attempts public certification. It does not rewrite the prose and does not edit GEDCOM data.

## Administrator public-display override (rc.24+, guarded from rc.25)

Automatic public certification remains the default and preferred privacy path. When it is withheld, a site administrator may deliberately enable **Public display override** for that one approved Biography story after reviewing the prose and acknowledging the warning.

The override does **not** modify webtrees privacy settings, fact restrictions, source/media visibility or GEDCOM data. It also cannot make an individual record visible when webtrees itself hides that individual from signed-out visitors. It only relaxes Potts Biography's own public-certification gate for the stored narrative.

From rc.25, new overrides are protected by a Biography-owned evidence-change guard rather than trying to rebuild an administrator AI fingerprint during an anonymous request. Biography hashes the raw subject record, immediate parent/spouse/child/sibling family evidence and directly linked source/note/media records using webtrees' privacy-bypass access level solely to make the hash reproducible. The raw private content is never rendered or stored in the override; only the SHA-256 digest is saved. Signed-out display through the override continues only while the current guard matches. An evidence change therefore makes a guarded override fail closed.

Revalidating the approved story clears any existing override. If automatic public certification is still withheld after revalidation, the administrator must make a fresh explicit override decision. Replacing or removing the approved story also does not carry an old override forward.
