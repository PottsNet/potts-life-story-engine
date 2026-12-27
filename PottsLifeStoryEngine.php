<?php

declare(strict_types=1);

namespace PottsLifeStoryEngine;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Enums\HttpStatusCode;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Module\AbstractModule;
use Fisharebest\Webtrees\Module\ModuleConfigInterface;
use Fisharebest\Webtrees\Module\ModuleConfigTrait;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Module\ModuleCustomTrait;
use Fisharebest\Webtrees\Module\ModuleTabInterface;
use Fisharebest\Webtrees\Module\ModuleTabTrait;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Session;
use Fisharebest\Webtrees\Services\ModuleService;
use Fisharebest\Webtrees\Validator;
use Fisharebest\Webtrees\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Illuminate\Support\Collection;
use Throwable;

use function is_array;
use function is_object;
use function json_decode;
use function json_encode;
use function method_exists;
use function redirect;
use function response;
use function trim;
use function view;

use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class PottsLifeStoryEngine extends AbstractModule implements ModuleTabInterface, ModuleCustomInterface, ModuleConfigInterface
{
    use ModuleTabTrait;
    use ModuleCustomTrait;
    use ModuleConfigTrait;

    private const VERSION = '1.0.0-rc.27';

    private MediaClassifier $mediaClassifier;
    private EventClassifier $classifier;
    private LifeStoryBuilder $builder;
    private NarrativeBuilder $narrativeBuilder;
    private NameResolver $nameResolver;
    private HistoricalContextBuilder $historicalContextBuilder;
    private MediaPlacementEngine $mediaPlacementEngine;
    private MediaContextResolver $mediaContextResolver;
    private TimelineFactFilter $timelineFactFilter;
    private NoteExtractor $noteExtractor;

    public function __construct()
    {
        $this->timelineFactFilter = new TimelineFactFilter();
        $this->mediaClassifier = new MediaClassifier();
        $this->noteExtractor = new NoteExtractor();
        $this->classifier = new EventClassifier($this->mediaClassifier, $this->noteExtractor);
        $this->nameResolver = new NameResolver();
        $this->narrativeBuilder = new NarrativeBuilder($this->nameResolver);
        $this->historicalContextBuilder = new HistoricalContextBuilder(new HistoricalFactsProvider());
        $this->mediaContextResolver = new MediaContextResolver();
        $this->mediaPlacementEngine = new MediaPlacementEngine($this->timelineFactFilter, $this->mediaContextResolver);
        $this->builder = new LifeStoryBuilder($this->classifier, $this->narrativeBuilder, $this->historicalContextBuilder, $this->mediaPlacementEngine, $this->timelineFactFilter);
    }

    public function title(): string
    {
        return I18N::translate('Potts Biography');
    }

    public function description(): string
    {
        return I18N::translate('Creates an intelligent, illustrated biography from the genealogy records visible to each visitor.');
    }

    public function isEnabledByDefault(): bool
    {
        return false;
    }

    public function defaultTabOrder(): int
    {
        return 2;
    }

    /**
     * Family-link records are presented by the Biography and family navigator.
     * Declare them as supported so the core Facts and events tab does not expose
     * structural GEDCOM links when the standard Families tab is disabled.
     *
     * @return Collection<int,string>
     */
    public function supportedFacts(): Collection
    {
        return new Collection([
            'INDI:FAMC',
            'INDI:FAMS',
            'FAM:HUSB',
            'FAM:WIFE',
            'FAM:CHIL',
        ]);
    }

    public function hasTabContent(Individual $individual): bool
    {
        try {
            return $this->builder->build($individual)->eventCount() > 0;
        } catch (Throwable $exception) {
            $this->logFailure('hasTabContent', $exception);

            // Keep the tab available so getTabContent() can show a safe,
            // translated error message instead of silently hiding it.
            return true;
        }
    }

    public function isGrayedOut(Individual $individual): bool
    {
        return false;
    }

    public function canLoadAjax(): bool
    {
        return false;
    }

    public function getTabContent(Individual $individual): string
    {
        // Build the deterministic Biography independently from the optional AI
        // layer. An AI integration failure must never take down the Biography.
        try {
            $story = $this->builder->build($individual);
        } catch (Throwable $exception) {
            $this->logFailure('getTabContent.story', $exception);

            return '<div class="alert alert-warning" role="alert">'
                . e(I18N::translate('This biography could not be generated. The underlying genealogy records remain unchanged. Please ask the site administrator to review the server log.'))
                . ($this->adminExceptionDiagnostic($exception))
                . '</div>';
        }

        $aiNarrativeAdmin = Auth::isAdmin();
        $aiPublicationSupported = false;
        $aiNarrativeState = [
            'available' => false,
            'panel_visible' => $aiNarrativeAdmin,
            'status' => 'unavailable',
            'message' => I18N::translate('The optional AI Biography layer is not available. The normal Biography remains unchanged.'),
        ];
        $publishedAiState = ['record' => null, 'visible' => false, 'status' => 'none'];
        $aiDraft = null;
        $aiNotice = '';
        $aiIntegrationError = '';
        $chatGptWorkflowAvailable = false;
        $chatGptPackage = null;

        try {
            $publishedAiState = $this->publishedAiNarrativeState($individual, $story);
            $aiDraft = $this->loadAiDraft($individual);
            $notice = Session::pull($this->aiNoticeKey($individual));
            $aiNotice = is_string($notice) ? $notice : '';
            $aiPublicationSupported = $this->aiPublicationSupported();
            $aiNarrativeState = $this->aiNarrativeState($individual);
            $chatGptWorkflowAvailable = $aiNarrativeAdmin && $this->chatGptWorkflowSupported();
            $chatGptPackage = $aiNarrativeAdmin ? $this->loadChatGptPackage($individual) : null;
        } catch (Throwable $exception) {
            $this->logFailure('getTabContent.ai', $exception);
            $aiIntegrationError = $this->exceptionDiagnosticText($exception);
            $aiNarrativeState = [
                'available' => false,
                'panel_visible' => true,
                'status' => 'error',
                'message' => I18N::translate('The AI Biography layer encountered an error. The normal Biography remains available below.'),
            ];
        }

        try {
            return view('potts-life-story::tab', [
                'classifier'                   => $this->classifier,
                'individual'                   => $individual,
                'story'                        => $story,
                'nameResolver'                 => $this->nameResolver,
                'moduleName'                   => $this->name(),
                'aiNarrativeAvailable'         => (bool) $aiNarrativeState['available'],
                'aiNarrativePanelVisible'      => (bool) $aiNarrativeState['panel_visible'],
                'aiNarrativeReadiness'         => (string) $aiNarrativeState['status'],
                'aiNarrativeReadinessMessage'  => (string) $aiNarrativeState['message'],
                'aiNarrativeAdmin'             => $aiNarrativeAdmin,
                'aiPublicationSupported'       => $aiPublicationSupported,
                'aiPublishedNarrative'         => $publishedAiState['visible'] ? $publishedAiState['record'] : null,
                'aiPublishedStatus'            => $publishedAiState['status'],
                'aiDraft'                      => $aiDraft,
                'aiNotice'                     => $aiNotice,
                'aiIntegrationError'           => $aiIntegrationError,
                'chatGptWorkflowAvailable'     => $chatGptWorkflowAvailable,
                'chatGptPackage'               => $chatGptPackage,
            ]);
        } catch (Throwable $exception) {
            $this->logFailure('getTabContent.view', $exception);

            return '<div class="alert alert-warning" role="alert">'
                . e(I18N::translate('This biography could not be displayed. The underlying genealogy records remain unchanged.'))
                . ($this->adminExceptionDiagnostic($exception))
                . '</div>';
        }
    }

    /**
     * Generate an AI-written narrative on demand for a logged-in member.
     * The genealogy remains read-only and the returned prose is not persisted.
     */
    public function postAiNarrativeAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }

        if (!Auth::isMember($tree)) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('Please sign in to generate an AI-written biography.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $assistant = $this->findAiAssistant(false);
        if (!is_object($assistant) || !method_exists($assistant, 'generateBiographyNarrative')) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('Potts AI Genealogy Assistant is not enabled or does not support Biography integration.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        try {
            $historicalContext = $this->aiHistoricalContextPayload($this->builder->build($individual));
            $integrationVersion = method_exists($assistant, 'biographyIntegrationVersion')
                ? (int) $assistant->biographyIntegrationVersion()
                : 1;
            $result = $integrationVersion >= 2
                ? $assistant->generateBiographyNarrative($individual, $historicalContext)
                : $assistant->generateBiographyNarrative($individual);
        } catch (Throwable $exception) {
            $this->logFailure('postAiNarrativeAction', $exception);
            $result = [
                'ok' => false,
                'error' => I18N::translate('The AI-written biography could not be generated. The existing Biography remains available.'),
            ];
        }

        if (!is_array($result) || !(bool) ($result['ok'] ?? false)) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => trim((string) ($result['error'] ?? I18N::translate('The AI-written biography could not be generated.'))),
            ]);
            return $this->redirectToBiography($individual);
        }

        $this->storeAiDraft($individual, [
            'ok' => true,
            'narrative' => trim((string) ($result['narrative'] ?? '')),
            'provider' => trim((string) ($result['provider'] ?? '')),
            'model' => trim((string) ($result['model'] ?? '')),
            'evidence_fingerprint' => trim((string) ($result['evidence_fingerprint'] ?? '')),
            'evidence_fingerprint_version' => max(1, (int) ($result['evidence_fingerprint_version'] ?? 1)),
        ]);

        return $this->redirectToBiography($individual);
    }

    /**
     * Prepare a copy-ready evidence package for the administrator's own ChatGPT
     * account. This action makes no external request; it only packages the
     * privacy-permitted Biography evidence already available on this page.
     */
    public function postChatGptBiographyPackageAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }
        if (!Auth::isAdmin()) {
            return $this->redirectToBiography($individual);
        }

        $assistant = $this->findAiAssistant(false);
        if (!is_object($assistant) || !method_exists($assistant, 'prepareChatGptBiographyPackage')) {
            $this->storeChatGptPackage($individual, [
                'ok' => false,
                'error' => I18N::translate('Potts AI Genealogy Assistant 0.1.0-alpha.38 or later is required for the ChatGPT Biography workflow.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        try {
            $historicalContext = $this->aiHistoricalContextPayload($this->builder->build($individual));
            $result = $assistant->prepareChatGptBiographyPackage($individual, $historicalContext);
        } catch (Throwable $exception) {
            $this->logFailure('postChatGptBiographyPackageAction', $exception);
            $result = ['ok' => false, 'error' => I18N::translate('The ChatGPT evidence package could not be prepared.')];
        }

        $this->storeChatGptPackage($individual, is_array($result) ? $result : [
            'ok' => false,
            'error' => I18N::translate('The ChatGPT evidence package service returned an invalid response.'),
        ]);
        if ((bool) ($result['ok'] ?? false)) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The ChatGPT evidence package is ready to copy.'));
        }

        return $this->redirectToBiography($individual);
    }

    /**
     * Validate prose pasted back from the administrator's own ChatGPT account.
     * A successful import becomes the ordinary session draft and therefore must
     * still pass the existing fingerprint check before it can be published.
     */
    public function postChatGptBiographyImportAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $narrative = trim(Validator::parsedBody($request)->string('chatgpt_narrative', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }
        if (!Auth::isAdmin()) {
            return $this->redirectToBiography($individual);
        }

        $assistant = $this->findAiAssistant(false);
        if (!is_object($assistant) || !method_exists($assistant, 'validateChatGptBiographyNarrative')) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('Potts AI Genealogy Assistant 0.1.0-alpha.38 or later is required to validate a ChatGPT Biography.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        try {
            $historicalContext = $this->aiHistoricalContextPayload($this->builder->build($individual));
            $result = $assistant->validateChatGptBiographyNarrative($individual, $narrative, $historicalContext);
        } catch (Throwable $exception) {
            $this->logFailure('postChatGptBiographyImportAction', $exception);
            $result = ['ok' => false, 'error' => I18N::translate('The pasted ChatGPT biography could not be validated.')];
        }

        if (!is_array($result) || !(bool) ($result['ok'] ?? false)) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => trim((string) ($result['error'] ?? I18N::translate('The pasted ChatGPT biography did not pass validation.'))),
            ]);
            return $this->redirectToBiography($individual);
        }

        $this->storeAiDraft($individual, [
            'ok' => true,
            'narrative' => trim((string) ($result['narrative'] ?? '')),
            'provider' => trim((string) ($result['provider'] ?? 'ChatGPT (manual administrator import)')),
            'model' => trim((string) ($result['model'] ?? 'ChatGPT account')),
            'historical_sources' => is_array($result['historical_sources'] ?? null) ? $result['historical_sources'] : [],
            'evidence_fingerprint' => trim((string) ($result['evidence_fingerprint'] ?? '')),
            'evidence_fingerprint_version' => max(1, (int) ($result['evidence_fingerprint_version'] ?? 4)),
        ]);
        Session::put($this->aiNoticeKey($individual), I18N::translate('The pasted ChatGPT story passed the webtrees evidence checks and is ready for your review.'));

        return $this->redirectToBiography($individual);
    }

    /**
     * Let an administrator revise a validated manual-ChatGPT session draft.
     * The edited prose is never trusted directly: it must pass the same current
     * webtrees evidence validation before the session draft is replaced.
     * Existing historical-context references are retained because this editor
     * changes the prose only, not the separately stored research appendix.
     */
    public function postAiNarrativeDraftEditAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $editedNarrative = trim(Validator::parsedBody($request)->string('edited_narrative', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }
        if (!Auth::isAdmin()) {
            return $this->redirectToBiography($individual);
        }

        $draft = $this->loadAiDraft($individual);
        if (!is_array($draft) || !(bool) ($draft['ok'] ?? false)) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('There is no validated draft in this session to edit.'));
            return $this->redirectToBiography($individual);
        }
        $provider = mb_strtolower(trim((string) ($draft['provider'] ?? '')));
        if (!str_contains($provider, 'chatgpt')) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The draft editor is currently available for the manual ChatGPT workflow only.'));
            return $this->redirectToBiography($individual);
        }
        if ($editedNarrative === '' || mb_strlen($editedNarrative) > 30000) {
            $draft['edit_error'] = I18N::translate('The edited biography is empty or too long.');
            $draft['edit_text'] = mb_substr($editedNarrative, 0, 30000);
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }

        $assistant = $this->findAiAssistant(false);
        if (!is_object($assistant) || !method_exists($assistant, 'validateChatGptBiographyNarrative')) {
            $draft['edit_error'] = I18N::translate('Potts AI Genealogy Assistant is not available to revalidate the edited ChatGPT biography.');
            $draft['edit_text'] = $editedNarrative;
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }

        try {
            $historicalContext = $this->aiHistoricalContextPayload($this->builder->build($individual));
            $result = $assistant->validateChatGptBiographyNarrative($individual, $editedNarrative, $historicalContext);
        } catch (Throwable $exception) {
            $this->logFailure('postAiNarrativeDraftEditAction', $exception);
            $result = ['ok' => false, 'error' => I18N::translate('The edited ChatGPT biography could not be validated.')];
        }

        if (!is_array($result) || !(bool) ($result['ok'] ?? false)) {
            $draft['edit_error'] = trim((string) ($result['error'] ?? I18N::translate('The edited ChatGPT biography did not pass validation.')));
            $draft['edit_text'] = $editedNarrative;
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }

        $draft['narrative'] = trim((string) ($result['narrative'] ?? $editedNarrative));
        $draft['evidence_fingerprint'] = trim((string) ($result['evidence_fingerprint'] ?? ''));
        $draft['evidence_fingerprint_version'] = max(1, (int) ($result['evidence_fingerprint_version'] ?? ($draft['evidence_fingerprint_version'] ?? 6)));
        $draft['edit_error'] = '';
        $draft['edit_text'] = '';
        $this->storeAiDraft($individual, $draft);
        Session::put($this->aiNoticeKey($individual), I18N::translate('Your edited ChatGPT draft passed the current webtrees evidence checks and is ready to publish.'));

        return $this->redirectToBiography($individual);
    }

    /**
     * Revalidate the already-approved prose against the current visible webtrees
     * evidence and, only when it passes, rebind that same prose to the latest
     * stable evidence fingerprint. The narrative itself is not replaced.
     */
    public function postAiNarrativeRevalidateAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }
        if (!Auth::isAdmin()) {
            return $this->redirectToBiography($individual);
        }

        $record = $this->loadAiPublication($individual);
        if ($record === null) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('There is no approved Biography story to revalidate.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $assistant = $this->findAiAssistant(false);
        $integrationVersion = is_object($assistant) && method_exists($assistant, 'biographyIntegrationVersion')
            ? (int) $assistant->biographyIntegrationVersion()
            : 0;
        if (!is_object($assistant)
            || !method_exists($assistant, 'validateChatGptBiographyNarrative')
            || !method_exists($assistant, 'biographyEvidenceFingerprintAtAccessLevel')
            || !method_exists($assistant, 'validateBiographyNarrativeAtAccessLevel')
            || $integrationVersion < 6
        ) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('Potts AI Genealogy Assistant 0.1.0-alpha.46 or later is required to revalidate an approved Biography story.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $validationText = $this->approvedNarrativeValidationText($record);

        try {
            $historicalContext = $this->aiHistoricalContextPayload($this->builder->build($individual));
            $result = $assistant->validateChatGptBiographyNarrative($individual, $validationText, $historicalContext);
        } catch (Throwable $exception) {
            $this->logFailure('postAiNarrativeRevalidateAction', $exception);
            $result = ['ok' => false, 'error' => I18N::translate('The approved Biography story could not be revalidated.')];
        }

        if (!is_array($result) || !(bool) ($result['ok'] ?? false)) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('Approved story revalidation failed: %s', trim((string) ($result['error'] ?? I18N::translate('the current evidence did not pass validation.')))),
            ]);
            return $this->redirectToBiography($individual);
        }

        $provider = mb_strtolower(trim((string) ($record['provider'] ?? '')));
        $fingerprintVersion = str_contains($provider, 'chatgpt') ? 6 : 5;
        $currentFingerprintResult = $this->currentAiEvidenceFingerprint($individual, $historicalContext, $fingerprintVersion);
        $fingerprint = strtolower(trim((string) ($currentFingerprintResult['fingerprint'] ?? '')));
        if (!(bool) ($currentFingerprintResult['ok'] ?? false) || preg_match('/^[a-f0-9]{64}$/', $fingerprint) !== 1) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('The approved story passed validation, but the narrative-authority evidence fingerprint was not available. Nothing was changed.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $record['version'] = $fingerprintVersion;
        $record['evidence_fingerprint'] = $fingerprint;
        $record['evidence_fingerprint_version'] = $fingerprintVersion;
        $record['revalidated_at'] = date(DATE_ATOM);

        // Revalidation establishes a new editorial/evidence state. A previous
        // administrator override must never silently carry across that state;
        // if public certification is still withheld, the administrator can
        // make a fresh explicit override decision afterwards.
        unset(
            $record['public_display_override'],
            $record['public_display_override_evidence_fingerprint'],
            $record['public_display_override_evidence_fingerprint_version'],
            $record['public_display_override_at'],
            $record['public_display_override_guard'],
            $record['public_display_override_guard_version']
        );

        $publicCertification = $this->certifyAiNarrativeForPublic($individual, $record, $historicalContext, $fingerprintVersion);
        if ((bool) ($publicCertification['ok'] ?? false)) {
            $publicFingerprint = strtolower(trim((string) ($publicCertification['fingerprint'] ?? '')));
            if (preg_match('/^[a-f0-9]{64}$/', $publicFingerprint) === 1) {
                $record['public_evidence_fingerprint'] = $publicFingerprint;
                $record['public_evidence_fingerprint_version'] = $fingerprintVersion;
                $record['public_certified_at'] = date(DATE_ATOM);
            }
        } else {
            unset($record['public_evidence_fingerprint'], $record['public_evidence_fingerprint_version'], $record['public_certified_at']);
        }

        $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('The revalidated Biography story could not be saved. Nothing was changed.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $this->setPreference($this->aiPublicationKey($individual), $json);
        Session::forget($this->aiDraftKey($individual));
        Session::put($this->aiNoticeKey($individual), $this->publicationVisibilityNotice($publicCertification, true));

        return $this->redirectToBiography($individual);
    }

    /**
     * Allow a site administrator to make an explicit editorial decision to
     * display one approved Biography story publicly even when automatic public
     * certification is withheld. The override never changes webtrees privacy
     * settings or GEDCOM data. It is bound to the current administrator
     * evidence fingerprint and therefore expires automatically when that
     * evidence changes.
     */
    public function postAiNarrativePublicOverrideAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $mode = trim(Validator::parsedBody($request)->string('mode', 'enable'));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }
        if (!Auth::isAdmin()) {
            return $this->redirectToBiography($individual);
        }

        $record = $this->loadAiPublication($individual);
        if ($record === null) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('There is no approved Biography story to change.'));
            return $this->redirectToBiography($individual);
        }

        if ($mode === 'disable') {
            unset(
                $record['public_display_override'],
                $record['public_display_override_evidence_fingerprint'],
                $record['public_display_override_evidence_fingerprint_version'],
                $record['public_display_override_at']
            );

            $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (is_string($json)) {
                $this->setPreference($this->aiPublicationKey($individual), $json);
                Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override has been removed. Automatic Biography privacy certification is in control again.'));
            }

            return $this->redirectToBiography($individual);
        }

        $acknowledged = Validator::parsedBody($request)->string('privacy_override_ack', '') === '1';
        if (!$acknowledged) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override was not enabled because the administrator acknowledgement was not supplied.'));
            return $this->redirectToBiography($individual);
        }

        // This override can relax only Biography's own public-certification
        // gate. It cannot make a webtrees-private individual record public.
        if (!$individual->canShow(Auth::PRIV_PRIVATE)) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override cannot be enabled because webtrees does not allow signed-out visitors to view this individual.'));
            return $this->redirectToBiography($individual);
        }

        $fingerprintVersion = max(1, (int) ($record['evidence_fingerprint_version'] ?? ($record['version'] ?? 1)));
        if ($fingerprintVersion < 5) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override requires the current narrative-authority fingerprint format. Revalidate the approved story first.'));
            return $this->redirectToBiography($individual);
        }

        $historicalContext = $fingerprintVersion >= 2
            ? $this->aiHistoricalContextPayload($this->builder->build($individual))
            : [];
        $current = $this->currentAiEvidenceFingerprint($individual, $historicalContext, $fingerprintVersion);
        $currentFingerprint = strtolower(trim((string) ($current['fingerprint'] ?? '')));
        $approvedFingerprint = strtolower(trim((string) ($record['evidence_fingerprint'] ?? '')));

        if (!(bool) ($current['ok'] ?? false)
            || preg_match('/^[a-f0-9]{64}$/', $currentFingerprint) !== 1
            || preg_match('/^[a-f0-9]{64}$/', $approvedFingerprint) !== 1
            || !hash_equals($approvedFingerprint, $currentFingerprint)
        ) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override was not enabled because the approved story is not bound to the current administrator evidence. Revalidate the approved story first.'));
            return $this->redirectToBiography($individual);
        }

        $overrideGuard = $this->publicOverrideEvidenceGuard($individual);
        if (preg_match('/^[a-f0-9]{64}$/', $overrideGuard) !== 1) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override could not be enabled because Biography could not create its evidence-change guard. Nothing was changed.'));
            return $this->redirectToBiography($individual);
        }

        $record['public_display_override'] = true;
        // Keep the administrator fingerprint fields for audit/backward compatibility,
        // but rc.25+ uses Biography's raw evidence guard at visitor render time.
        $record['public_display_override_evidence_fingerprint'] = $currentFingerprint;
        $record['public_display_override_evidence_fingerprint_version'] = $fingerprintVersion;
        $record['public_display_override_guard'] = $overrideGuard;
        $record['public_display_override_guard_version'] = 1;
        $record['public_display_override_at'] = date(DATE_ATOM);

        $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            Session::put($this->aiNoticeKey($individual), I18N::translate('The public display override could not be saved. Nothing was changed.'));
            return $this->redirectToBiography($individual);
        }

        $this->setPreference($this->aiPublicationKey($individual), $json);
        Session::put($this->aiNoticeKey($individual), I18N::translate('Public display override enabled for this approved story. It is protected by Biography\'s evidence-change guard and will stop applying if the underlying subject/family/source evidence changes.'));

        return $this->redirectToBiography($individual);
    }

    /**
     * Save the administrator-approved session draft. Publication never trusts
     * prose or fingerprints posted back by the browser.
     */
    public function postAiNarrativePublishAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual || !$individual->canShow()) {
            return response(I18N::translate('This individual could not be found or is not visible.'), HttpStatusCode::NotFound);
        }

        if (!Auth::isAdmin()) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('Only a site administrator can approve an AI-written biography.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $draft = $this->loadAiDraft($individual);
        if (!is_array($draft) || !(bool) ($draft['ok'] ?? false)) {
            $this->storeAiDraft($individual, [
                'ok' => false,
                'error' => I18N::translate('There is no generated AI draft in this session to publish. Generate the life story again first.'),
            ]);
            return $this->redirectToBiography($individual);
        }

        $narrative = trim(strip_tags((string) ($draft['narrative'] ?? '')));
        $fingerprint = strtolower(trim((string) ($draft['evidence_fingerprint'] ?? '')));
        $provider = trim((string) ($draft['provider'] ?? ''));
        $model = trim((string) ($draft['model'] ?? ''));
        $historicalSources = [];
        foreach ((array) ($draft['historical_sources'] ?? []) as $historicalSource) {
            if (!is_array($historicalSource)) {
                continue;
            }
            $claim = trim((string) ($historicalSource['claim'] ?? ''));
            $sourceTitle = trim((string) ($historicalSource['source'] ?? ''));
            $url = trim((string) ($historicalSource['url'] ?? ''));
            if ($claim === '' || $sourceTitle === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }
            $historicalSources[] = [
                'claim' => mb_substr($claim, 0, 520),
                'source' => mb_substr($sourceTitle, 0, 240),
                'url' => mb_substr($url, 0, 1000),
            ];
            if (count($historicalSources) >= 12) {
                break;
            }
        }

        if ($narrative === '' || strlen($narrative) > 30000) {
            $draft['error'] = I18N::translate('The AI narrative is empty or too long to save.');
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }
        if (preg_match('/^[a-f0-9]{64}$/', $fingerprint) !== 1) {
            $draft['error'] = I18N::translate('The AI narrative does not contain a valid evidence fingerprint.');
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }

        $fingerprintVersion = max(1, (int) ($draft['evidence_fingerprint_version'] ?? 1));
        $historicalContext = $fingerprintVersion >= 2
            ? $this->aiHistoricalContextPayload($this->builder->build($individual))
            : [];
        $current = $this->currentAiEvidenceFingerprint($individual, $historicalContext, $fingerprintVersion);
        $currentFingerprint = trim((string) ($current['fingerprint'] ?? ''));
        if (!(bool) ($current['ok'] ?? false) || $currentFingerprint === '') {
            $draft['error'] = I18N::translate('The current Biography evidence could not be verified. Nothing was published.');
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }
        if (!hash_equals($currentFingerprint, $fingerprint)) {
            $draft['error'] = I18N::translate('The tree evidence changed after this draft was generated. Regenerate the life story before publishing it.');
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }

        $record = [
            'version' => $fingerprintVersion >= 6 ? 6 : ($fingerprintVersion >= 5 ? 5 : ($fingerprintVersion >= 4 ? 4 : ($fingerprintVersion >= 3 ? 3 : ($fingerprintVersion >= 2 ? 2 : 1)))),
            'tree_id' => $tree->id(),
            'xref' => $individual->xref(),
            'narrative' => $narrative,
            'evidence_fingerprint' => $fingerprint,
            'evidence_fingerprint_version' => $fingerprintVersion,
            'historical_context_included' => $fingerprintVersion >= 2 && $historicalContext !== [],
            'external_historical_sources' => $historicalSources,
            'provider' => substr($provider, 0, 80),
            'model' => substr($model, 0, 120),
            'published_at' => date(DATE_ATOM),
        ];
        $publicCertification = $this->certifyAiNarrativeForPublic($individual, $record, $historicalContext, $fingerprintVersion);
        if ((bool) ($publicCertification['ok'] ?? false)) {
            $publicFingerprint = strtolower(trim((string) ($publicCertification['fingerprint'] ?? '')));
            if (preg_match('/^[a-f0-9]{64}$/', $publicFingerprint) === 1) {
                $record['public_evidence_fingerprint'] = $publicFingerprint;
                $record['public_evidence_fingerprint_version'] = $fingerprintVersion;
                $record['public_certified_at'] = date(DATE_ATOM);
            }
        }
        $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            $draft['error'] = I18N::translate('The approved AI biography could not be saved.');
            $this->storeAiDraft($individual, $draft);
            return $this->redirectToBiography($individual);
        }

        $this->setPreference($this->aiPublicationKey($individual), $json);
        Session::forget($this->aiDraftKey($individual));
        Session::put($this->aiNoticeKey($individual), $this->publicationVisibilityNotice($publicCertification, false));

        return $this->redirectToBiography($individual);
    }

    /** Remove an administrator-approved AI narrative without changing GEDCOM data. */
    public function postAiNarrativeUnpublishAction(ServerRequestInterface $request): ResponseInterface
    {
        $tree = Validator::attributes($request)->tree();
        $xref = trim(Validator::parsedBody($request)->string('xref', ''));
        $individual = $xref === '' ? null : Registry::individualFactory()->make($xref, $tree);

        if (!$individual instanceof Individual) {
            return response(I18N::translate('This individual could not be found.'), HttpStatusCode::NotFound);
        }

        if (!Auth::isAdmin()) {
            return $this->redirectToBiography($individual);
        }

        $this->setPreference($this->aiPublicationKey($individual), '');
        Session::put($this->aiNoticeKey($individual), I18N::translate('The approved AI biography has been removed. The genealogy record was not changed.'));

        return $this->redirectToBiography($individual);
    }

    /** @param array<string,mixed> $draft */
    private function storeAiDraft(Individual $individual, array $draft): void
    {
        $draft['tree_id'] = $individual->tree()->id();
        $draft['xref'] = $individual->xref();
        Session::put($this->aiDraftKey($individual), $draft);
    }

    /** @return array<string,mixed>|null */
    private function loadAiDraft(Individual $individual): array|null
    {
        $draft = Session::get($this->aiDraftKey($individual));
        if (!is_array($draft)
            || (int) ($draft['tree_id'] ?? 0) !== $individual->tree()->id()
            || (string) ($draft['xref'] ?? '') !== $individual->xref()
        ) {
            return null;
        }

        return $draft;
    }

    /** @param array<string,mixed> $package */
    private function storeChatGptPackage(Individual $individual, array $package): void
    {
        $package['tree_id'] = $individual->tree()->id();
        $package['xref'] = $individual->xref();
        Session::put($this->chatGptPackageKey($individual), $package);
    }

    /** @return array<string,mixed>|null */
    private function loadChatGptPackage(Individual $individual): array|null
    {
        $package = Session::get($this->chatGptPackageKey($individual));
        if (!is_array($package)
            || (int) ($package['tree_id'] ?? 0) !== $individual->tree()->id()
            || (string) ($package['xref'] ?? '') !== $individual->xref()
        ) {
            return null;
        }

        return $package;
    }

    private function chatGptPackageKey(Individual $individual): string
    {
        return 'potts-biography-chatgpt-' . $individual->tree()->id() . '-' . $individual->xref();
    }

    private function aiDraftKey(Individual $individual): string
    {
        return 'potts-biography-ai-draft-' . $individual->tree()->id() . '-' . $individual->xref();
    }

    private function aiNoticeKey(Individual $individual): string
    {
        return 'potts-biography-ai-notice-' . $individual->tree()->id() . '-' . $individual->xref();
    }

    private function redirectToBiography(Individual $individual): ResponseInterface
    {
        return redirect($individual->url() . '#potts-ai-biography-title');
    }

    /** @param array<int,array<string,mixed>> $historicalContext
     *  @return array{ok:bool,fingerprint?:string,error?:string}
     */
    private function currentAiEvidenceFingerprint(Individual $individual, array $historicalContext = [], int $fingerprintVersion = 1): array
    {
        try {
            $assistant = $this->findAiAssistant(true);
            if (!is_object($assistant) || !method_exists($assistant, 'biographyEvidenceFingerprint')) {
                return ['ok' => false, 'error' => 'Potts AI Genealogy Assistant does not support Biography evidence fingerprints.'];
            }

            $integrationVersion = method_exists($assistant, 'biographyIntegrationVersion')
                ? (int) $assistant->biographyIntegrationVersion()
                : 1;
            $result = $integrationVersion >= 2
                ? $assistant->biographyEvidenceFingerprint($individual, $historicalContext, $fingerprintVersion)
                : $assistant->biographyEvidenceFingerprint($individual);
            if (!is_array($result)) {
                return ['ok' => false, 'error' => 'The Biography evidence fingerprint service returned an invalid response.'];
            }

            return $result;
        } catch (Throwable $exception) {
            $this->logFailure('currentAiEvidenceFingerprint', $exception);
            return ['ok' => false, 'error' => 'The Biography evidence fingerprint could not be calculated.'];
        }
    }

    /**
     * Calculate a Biography fingerprint at a specific webtrees 2.2 access level.
     * This is used only for administrator visibility diagnostics; ordinary page
     * rendering still calculates the fingerprint under the actual visitor.
     *
     * @param array<int,array<string,mixed>> $historicalContext
     * @return array{ok:bool,fingerprint?:string,error?:string}
     */
    private function aiEvidenceFingerprintAtAccessLevel(Individual $individual, int $accessLevel, array $historicalContext, int $fingerprintVersion): array
    {
        try {
            $assistant = $this->findAiAssistant(true);
            if (!is_object($assistant) || !method_exists($assistant, 'biographyEvidenceFingerprintAtAccessLevel')) {
                return ['ok' => false, 'error' => 'Potts AI Genealogy Assistant does not support explicit-access Biography fingerprints.'];
            }

            $result = $assistant->biographyEvidenceFingerprintAtAccessLevel($individual, $accessLevel, $historicalContext, $fingerprintVersion);
            if (!is_array($result)) {
                return ['ok' => false, 'error' => 'The explicit-access Biography fingerprint service returned an invalid response.'];
            }

            return $result;
        } catch (Throwable $exception) {
            $this->logFailure('aiEvidenceFingerprintAtAccessLevel', $exception);
            return ['ok' => false, 'error' => 'The signed-out Biography evidence fingerprint could not be calculated.'];
        }
    }

    /** @param array<string,mixed> $record */
    private function approvedNarrativeValidationText(array $record): string
    {
        $validationText = trim((string) ($record['narrative'] ?? ''));
        $historicalSources = is_array($record['external_historical_sources'] ?? null)
            ? $record['external_historical_sources']
            : [];
        if ($historicalSources === []) {
            return $validationText;
        }

        $appendix = [];
        foreach ($historicalSources as $source) {
            if (!is_array($source)) {
                continue;
            }
            $claim = str_replace('|', '-', trim((string) ($source['claim'] ?? '')));
            $title = str_replace('|', '-', trim((string) ($source['source'] ?? '')));
            $url = trim((string) ($source['url'] ?? ''));
            if ($claim === '' || $title === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }
            $appendix[] = '- Claim: ' . $claim . ' | Source: ' . $title . ' | URL: ' . $url;
        }
        if ($appendix !== []) {
            $validationText .= "\n\n[[HISTORICAL_RESEARCH_SOURCES]]\n" . implode("\n", $appendix);
        }

        return $validationText;
    }

    /**
     * Certify the already-approved prose against the evidence available to a
     * signed-out webtrees visitor. A successful result is a second fingerprint,
     * not a replacement for the administrator approval fingerprint.
     *
     * @param array<string,mixed> $record
     * @param array<int,array<string,mixed>> $historicalContext
     * @return array{ok:bool,fingerprint?:string,error?:string}
     */
    private function certifyAiNarrativeForPublic(Individual $individual, array $record, array $historicalContext, int $fingerprintVersion): array
    {
        try {
            $assistant = $this->findAiAssistant(false);
            if (!is_object($assistant) || !method_exists($assistant, 'validateBiographyNarrativeAtAccessLevel')) {
                return ['ok' => false, 'error' => I18N::translate('Potts AI Genealogy Assistant 0.1.0-alpha.46 or later is required for public Biography certification.')];
            }

            $result = $assistant->validateBiographyNarrativeAtAccessLevel(
                $individual,
                $this->approvedNarrativeValidationText($record),
                Auth::PRIV_PRIVATE,
                $historicalContext,
                $fingerprintVersion,
            );
            if (!is_array($result)) {
                return ['ok' => false, 'error' => I18N::translate('The public Biography certification service returned an invalid response.')];
            }

            return $result;
        } catch (Throwable $exception) {
            $this->logFailure('certifyAiNarrativeForPublic', $exception);
            return ['ok' => false, 'error' => I18N::translate('The signed-out Biography certification could not be completed.')];
        }
    }

    /** @param array<string,mixed> $publicCertification */
    private function publicationVisibilityNotice(array $publicCertification, bool $revalidated): string
    {
        $base = $revalidated
            ? I18N::translate('The approved story passed current webtrees evidence checks and has been rebound to the narrative-authority evidence fingerprint. The story text and GEDCOM were not changed.')
            : I18N::translate('This AI life story is now the approved Biography narrative.');

        if ((bool) ($publicCertification['ok'] ?? false)) {
            return $base . ' ' . I18N::translate('The same prose also passed deterministic validation against signed-out webtrees evidence and now has a separate public-safe fingerprint. It is eligible to be shown to signed-out visitors while that public evidence remains current.');
        }

        $reason = trim((string) ($publicCertification['error'] ?? ''));
        if ($reason !== '') {
            return $base . ' ' . I18N::translate('Public certification was withheld: %s', $reason);
        }

        return $base . ' ' . I18N::translate('Public certification could not be completed, so signed-out display remains fail-closed.');
    }

    /**
     * Convert Potts Biography's already-selected Historical Facts items into a
     * compact provider-safe context packet. The AI Assistant may use at most two
     * of these as scene-setting context and fingerprints them with the genealogy
     * evidence in Biography integration v2.
     *
     * @return list<array{date:string,text:string,category:string,country_name:string,age:int|null}>
     */
    private function aiHistoricalContextPayload(LifeStory $story): array
    {
        $context = [];
        foreach (array_slice($story->historicalContext, 0, 6) as $item) {
            if (!$item instanceof HistoricalContextItem) {
                continue;
            }

            $text = trim($item->text);
            if ($text === '') {
                continue;
            }

            $context[] = [
                'date' => trim($item->date),
                'text' => mb_substr($text, 0, 420),
                'category' => mb_substr(trim($item->category), 0, 80),
                'country_name' => mb_substr(trim($item->countryName), 0, 80),
                'age' => $item->age,
            ];
        }

        return $context;
    }

    private function aiPublicationKey(Individual $individual): string
    {
        // module_setting.setting_name is limited to 32 characters in webtrees.
        return 'aibio_' . substr(hash('sha256', $individual->tree()->id() . '|' . $individual->xref()), 0, 26);
    }

    /** @return array<string,mixed>|null */
    private function loadAiPublication(Individual $individual): array|null
    {
        $raw = trim($this->getPreference($this->aiPublicationKey($individual), ''));
        if ($raw === '') {
            return null;
        }

        $record = json_decode($raw, true);
        if (!is_array($record)
            || (int) ($record['tree_id'] ?? 0) !== $individual->tree()->id()
            || (string) ($record['xref'] ?? '') !== $individual->xref()
            || trim((string) ($record['narrative'] ?? '')) === ''
            || preg_match('/^[a-f0-9]{64}$/', (string) ($record['evidence_fingerprint'] ?? '')) !== 1
        ) {
            return null;
        }

        return $record;
    }

    /**
     * Build a privacy-neutral change guard for an administrator public-display
     * override. The raw evidence is never returned or rendered; only its SHA-256
     * digest is stored. PRIV_HIDE is webtrees' documented bypass level and is used
     * here only so the same guard is reproducible for administrator and anonymous
     * requests without depending on session-specific display formatting.
     *
     * The guard intentionally errs on the side of including more evidence. It
     * covers the subject, immediate parent/spouse/child/sibling family records and
     * individuals, plus directly linked source/note/media records (and one further
     * source/note/media pointer layer). An unrelated change may therefore require
     * the administrator to renew the override, which is safer than missing a change
     * to evidence used by approved prose.
     */
    private function publicOverrideEvidenceGuard(Individual $individual): string
    {
        try {
            /** @var array<string,GedcomRecord> $records */
            $records = [];
            $addRecord = static function (GedcomRecord $record) use (&$records): void {
                $key = $record->tag() . ':' . $record->xref();
                $records[$key] = $record;
            };

            $addRecord($individual);

            $families = $individual->childFamilies(Auth::PRIV_HIDE)
                ->merge($individual->spouseFamilies(Auth::PRIV_HIDE));
            foreach ($families as $family) {
                if (!$family instanceof GedcomRecord) {
                    continue;
                }
                $addRecord($family);
                if (method_exists($family, 'spouses')) {
                    foreach ($family->spouses(Auth::PRIV_HIDE) as $relative) {
                        if ($relative instanceof GedcomRecord) {
                            $addRecord($relative);
                        }
                    }
                }
                if (method_exists($family, 'children')) {
                    foreach ($family->children(Auth::PRIV_HIDE) as $relative) {
                        if ($relative instanceof GedcomRecord) {
                            $addRecord($relative);
                        }
                    }
                }
            }

            // Follow source/note/media pointers from the core evidence and then one
            // additional layer so shared notes attached to sources are also guarded.
            for ($depth = 0; $depth < 2; ++$depth) {
                $snapshot = array_values($records);
                foreach ($snapshot as $record) {
                    $gedcom = $record->privatizeGedcom(Auth::PRIV_HIDE);
                    if ($gedcom === '') {
                        continue;
                    }
                    $pointerCount = preg_match_all('/@([^@\s]+)@/', $gedcom, $matches);
                    if ($pointerCount === false || $pointerCount === 0) {
                        continue;
                    }
                    foreach ((array) ($matches[1] ?? []) as $xref) {
                        $linked = Registry::gedcomRecordFactory()->make((string) $xref, $individual->tree());
                        if (!$linked instanceof GedcomRecord || !in_array($linked->tag(), ['SOUR', 'NOTE', 'OBJE'], true)) {
                            continue;
                        }
                        $addRecord($linked);
                    }
                }
            }

            ksort($records, SORT_STRING);
            $parts = [];
            foreach ($records as $key => $record) {
                $parts[] = $key . "\n" . $record->privatizeGedcom(Auth::PRIV_HIDE);
            }

            return hash('sha256', implode("\n\x1e\n", $parts));
        } catch (Throwable $exception) {
            $this->logFailure('publicOverrideEvidenceGuard', $exception);
            return '';
        }
    }

    /**
     * @return array{record:array<string,mixed>|null,visible:bool,status:string}
     */
    private function publishedAiNarrativeState(Individual $individual, LifeStory $story): array
    {
        $record = $this->loadAiPublication($individual);
        if ($record === null) {
            return ['record' => null, 'visible' => false, 'status' => 'none'];
        }

        $fingerprintVersion = max(1, (int) ($record['evidence_fingerprint_version'] ?? ($record['version'] ?? 1)));
        $historicalContext = $fingerprintVersion >= 2 ? $this->aiHistoricalContextPayload($story) : [];
        $current = $this->currentAiEvidenceFingerprint($individual, $historicalContext, $fingerprintVersion);
        $currentFingerprint = trim((string) ($current['fingerprint'] ?? ''));
        $publishedFingerprint = (string) $record['evidence_fingerprint'];

        if ((bool) ($current['ok'] ?? false)
            && $currentFingerprint !== ''
            && hash_equals($publishedFingerprint, $currentFingerprint)
        ) {
            return ['record' => $record, 'visible' => true, 'status' => 'current'];
        }

        // A story may have been separately certified against the least-privileged
        // signed-out evidence view. If so, compare that public fingerprint against
        // the current public evidence rather than requiring the visitor's packet to
        // be byte-identical to the administrator packet used for approval.
        if (!Auth::isAdmin()) {
            $publicFingerprint = strtolower(trim((string) ($record['public_evidence_fingerprint'] ?? '')));
            $publicVersion = max(1, (int) ($record['public_evidence_fingerprint_version'] ?? 0));
            if ($publicVersion === $fingerprintVersion && preg_match('/^[a-f0-9]{64}$/', $publicFingerprint) === 1) {
                $publicCurrent = $this->aiEvidenceFingerprintAtAccessLevel(
                    $individual,
                    Auth::PRIV_PRIVATE,
                    $historicalContext,
                    $fingerprintVersion,
                );
                $currentPublicFingerprint = strtolower(trim((string) ($publicCurrent['fingerprint'] ?? '')));
                if ((bool) ($publicCurrent['ok'] ?? false)
                    && preg_match('/^[a-f0-9]{64}$/', $currentPublicFingerprint) === 1
                    && hash_equals($publicFingerprint, $currentPublicFingerprint)
                ) {
                    return ['record' => $record, 'visible' => true, 'status' => 'public-current'];
                }
            }
        }

        // An administrator may explicitly override Biography's public-certification
        // gate for this one approved story. The override does not change webtrees
        // privacy and cannot expose an individual that webtrees itself hides.
        //
        // rc.24 attempted to re-create an administrator AI fingerprint while the
        // current request was anonymous. Some webtrees formatting/name methods still
        // honour the real session, so that could produce a false mismatch. rc.25+
        // therefore uses a Biography-owned SHA-256 guard over the underlying raw
        // subject/immediate-family/source evidence. Only the hash is stored/exposed.
        if (!Auth::isAdmin()
            && $fingerprintVersion >= 5
            && (bool) ($record['public_display_override'] ?? false)
            && $individual->canShow(Auth::PRIV_PRIVATE)
        ) {
            $guard = strtolower(trim((string) ($record['public_display_override_guard'] ?? '')));
            $guardVersion = (int) ($record['public_display_override_guard_version'] ?? 0);
            $currentGuard = $guardVersion >= 1 && preg_match('/^[a-f0-9]{64}$/', $guard) === 1
                ? $this->publicOverrideEvidenceGuard($individual)
                : '';
            $overrideStatus = $this->publicOverrideGuardStatus($record, $currentGuard);
            if ($overrideStatus !== null) {
                return ['record' => $record, 'visible' => true, 'status' => $overrideStatus];
            }
        }

        // Fail closed for ordinary visitors. An administrator may still inspect
        // the saved version in order to regenerate, replace or remove it.
        if (Auth::isAdmin()) {
            return [
                'record' => $record,
                'visible' => true,
                'status' => (bool) ($current['ok'] ?? false) ? 'stale' : 'unverified',
            ];
        }

        return ['record' => $record, 'visible' => false, 'status' => 'hidden'];
    }

    /**
     * Match a guarded override without falling back to legacy approval for a
     * malformed or missing guard on a record that already has a guard version.
     */
    private function publicOverrideGuardStatus(array $record, string $currentGuard): ?string
    {
        $guard = strtolower(trim((string) ($record['public_display_override_guard'] ?? '')));
        $guardVersion = (int) ($record['public_display_override_guard_version'] ?? 0);
        if ($guardVersion >= 1) {
            return preg_match('/^[a-f0-9]{64}$/', $guard) === 1
                && preg_match('/^[a-f0-9]{64}$/', $currentGuard) === 1
                && hash_equals($guard, $currentGuard)
                    ? 'public-override'
                    : null;
        }
        // Only a genuine pre-guard record is eligible for rc.24 compatibility.
        if ($guardVersion !== 0 || $guard !== '') {
            return null;
        }
        $legacy = strtolower(trim((string) ($record['public_display_override_evidence_fingerprint'] ?? '')));
        $approved = strtolower(trim((string) ($record['evidence_fingerprint'] ?? '')));
        return preg_match('/^[a-f0-9]{64}$/', $legacy) === 1
            && preg_match('/^[a-f0-9]{64}$/', $approved) === 1
            && hash_equals($approved, $legacy)
                ? 'public-override-legacy'
                : null;
    }

    /**
     * Is the installed AI Assistant new enough to support evidence-fingerprinted
     * publication? This is deliberately separate from generation availability so
     * the Biography UI can explain why an approval button is unavailable instead
     * of silently hiding it.
     */
    private function chatGptWorkflowSupported(): bool
    {
        try {
            $assistant = $this->findAiAssistant(true);

            return is_object($assistant)
                && method_exists($assistant, 'prepareChatGptBiographyPackage')
                && method_exists($assistant, 'validateChatGptBiographyNarrative')
                && method_exists($assistant, 'biographyEvidenceFingerprint');
        } catch (Throwable) {
            return false;
        }
    }

    private function aiPublicationSupported(): bool
    {
        try {
            $assistant = $this->findAiAssistant(true);

            return is_object($assistant)
                && method_exists($assistant, 'biographyEvidenceFingerprint')
                && method_exists($assistant, 'generateBiographyNarrative');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Find Potts AI Genealogy Assistant without relying on one historical
     * installation-folder name. webtrees uses the folder name as the module's
     * internal name, so the 2026 rename from webtrees-ai-assistant to
     * potts_ai_genealogy_assistant can otherwise make an installed module look
     * missing to another module.
     *
     * Prefer the current name, then the legacy name, then discover by the small
     * public Biography capability. This keeps the integration resilient to a
     * future folder rename without coupling Biography to the AI module's class.
     */
    private function findAiAssistant(bool $includeDisabled = false): object|null
    {
        $moduleService = Registry::container()->get(ModuleService::class);

        foreach (['potts_ai_genealogy_assistant', 'webtrees-ai-assistant'] as $moduleName) {
            $module = $moduleService->findByName($moduleName, $includeDisabled);
            if (is_object($module)
                && method_exists($module, 'canGenerateBiographyNarrative')
                && method_exists($module, 'generateBiographyNarrative')
            ) {
                return $module;
            }
        }

        foreach ($moduleService->all($includeDisabled) as $module) {
            if (is_object($module)
                && method_exists($module, 'canGenerateBiographyNarrative')
                && method_exists($module, 'generateBiographyNarrative')
            ) {
                return $module;
            }
        }

        return null;
    }

    /**
     * Describe the Biography/AI integration state without exposing any secret.
     * Administrators always get a visible panel so a failed readiness check can
     * never make the feature disappear without explanation.
     *
     * @return array{available:bool,panel_visible:bool,status:string,message:string}
     */
    private function aiNarrativeState(Individual $individual): array
    {
        $isAdmin = Auth::isAdmin();
        $isMember = Auth::isMember($individual->tree());

        if (!$isMember) {
            return [
                'available' => false,
                'panel_visible' => $isAdmin,
                'status' => 'signed-out',
                'message' => I18N::translate('Sign in as a member of this tree to generate an AI life story.'),
            ];
        }

        try {
            $installed = $this->findAiAssistant(true);
            $active = $this->findAiAssistant(false);

            if (!is_object($installed)) {
                return [
                    'available' => false,
                    'panel_visible' => true,
                    'status' => 'missing',
                    'message' => I18N::translate('Potts AI Genealogy Assistant was not found by its current name, legacy name, or Biography capability. Confirm that the AI module is installed and enabled in the webtrees control panel.'),
                ];
            }

            if (!is_object($active)) {
                return [
                    'available' => false,
                    'panel_visible' => true,
                    'status' => 'disabled',
                    'message' => I18N::translate('Potts AI Genealogy Assistant is installed but is not enabled. Enable it in the webtrees control panel.'),
                ];
            }

            if (!method_exists($active, 'canGenerateBiographyNarrative') || !method_exists($active, 'generateBiographyNarrative')) {
                return [
                    'available' => false,
                    'panel_visible' => true,
                    'status' => 'incompatible',
                    'message' => I18N::translate('The installed Potts AI Genealogy Assistant is too old for Biography integration. Install version 0.1.0-alpha.28 or later.'),
                ];
            }

            if ((bool) $active->canGenerateBiographyNarrative($individual)) {
                return [
                    'available' => true,
                    'panel_visible' => true,
                    'status' => 'ready',
                    'message' => I18N::translate('Potts AI Genealogy Assistant is ready to generate this life story.'),
                ];
            }

            // Give administrators a useful diagnosis without exposing the key.
            $provider = method_exists($active, 'getPreference')
                ? trim((string) $active->getPreference('provider', 'groq'))
                : '';
            $providerLabel = match ($provider) {
                'groq' => 'Groq Free',
                'ollama-browser' => 'Local Ollama',
                'openai' => 'OpenAI',
                default => $provider !== '' ? $provider : I18N::translate('the selected provider'),
            };

            if ($provider === 'ollama-browser') {
                $message = I18N::translate('Local Ollama is selected in Potts AI Genealogy Assistant. Biography generation runs on the web server, so choose Groq Free or OpenAI for this feature.');
            } elseif (!$individual->isDead()) {
                $message = I18N::translate('AI Biography generation is not available for this living person under the current cloud-privacy setting.');
            } else {
                $message = I18N::translate('%s is selected, but Potts AI Genealogy Assistant reports that server-side Biography generation is not ready. Check that its API key is configured and saved.', $providerLabel);
            }

            return [
                'available' => false,
                'panel_visible' => true,
                'status' => 'not-ready',
                'message' => $message,
            ];
        } catch (Throwable $exception) {
            $this->logFailure('aiNarrativeState', $exception);

            return [
                'available' => false,
                'panel_visible' => true,
                'status' => 'error',
                'message' => I18N::translate('Biography could not check the Potts AI Genealogy Assistant readiness. The normal Biography remains available.'),
            ];
        }
    }

    /** @param array<string,mixed> $data */
    private function jsonResponse(array $data, HttpStatusCode $status = HttpStatusCode::OK): ResponseInterface
    {
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            $json = '{"ok":false,"error":"Could not encode JSON response."}';
            $status = HttpStatusCode::InternalServerError;
        }

        return response($json, $status, [
            'content-type' => 'application/json; charset=UTF-8',
            'cache-control' => 'no-store',
        ]);
    }

    /** @return array<string,string> */
    public function customTranslations(string $language): array
    {
        $language = preg_replace('/[^A-Za-z0-9_-]/', '', trim($language)) ?? '';
        $language = str_replace('_', '-', $language);

        if ($language === '') {
            return [];
        }

        $base = strtolower(strtok($language, '-') ?: $language);
        $candidates = array_values(array_unique(array_filter([
            $base,
            $language,
            strtolower($language),
            str_replace('-', '_', $language),
        ])));

        $translations = [];

        foreach ($candidates as $candidate) {
            if (preg_match('/^[A-Za-z0-9_-]+$/', $candidate) !== 1) {
                continue;
            }

            $file = $this->resourcesFolder() . 'lang/' . $candidate . '.php';
            if (!is_file($file)) {
                continue;
            }

            $loaded = include $file;
            if (!is_array($loaded)) {
                continue;
            }

            foreach ($loaded as $source => $translation) {
                if (is_string($source) && is_string($translation)) {
                    $translations[$source] = $translation;
                }
            }
        }

        return $translations;
    }

    public function boot(): void
    {
        View::registerNamespace('potts-life-story', $this->resourcesFolder() . 'views/');

        // Module booting happens before a PSR-7 request is available in webtrees.
        // assetUrl() needs the current request to build a route, so calling it here
        // causes the container to try to instantiate ServerRequestInterface.
        // Inline the small stylesheet instead; this is safe during module boot and
        // keeps the tab available on normal and AJAX page loads.
        $css_file = $this->resourcesFolder() . 'css/life-story.css';
        $css = is_file($css_file) ? file_get_contents($css_file) : false;

        if (is_string($css) && $css !== '') {
            View::pushunique('styles');
            echo '<style data-potts-life-story-engine>' . $css . '</style>';
            View::endpushunique();
        }
    }

    public function getAdminAction(ServerRequestInterface $request): ResponseInterface
    {
        $this->layout = 'layouts/administration';

        return $this->viewResponse('potts-life-story::admin', [
            'title'   => $this->title(),
            'version' => self::VERSION,
        ]);
    }

    private function exceptionDiagnosticText(Throwable $exception): string
    {
        return $exception::class
            . ': ' . trim($exception->getMessage())
            . ' [' . basename($exception->getFile()) . ':' . $exception->getLine() . ']';
    }

    private function adminExceptionDiagnostic(Throwable $exception): string
    {
        if (!Auth::isAdmin()) {
            return '';
        }

        return '<div class="mt-2"><strong>'
            . e(I18N::translate('Administrator diagnostic:'))
            . '</strong> <code>'
            . e($this->exceptionDiagnosticText($exception))
            . '</code></div>';
    }

    private function logFailure(string $operation, Throwable $exception): void
    {
        // Avoid writing names, GEDCOM content, notes or media details to the log.
        error_log(sprintf(
            '[Potts Biography %s] %s failed with %s at %s:%d',
            self::VERSION,
            $operation,
            $exception::class,
            basename($exception->getFile()),
            $exception->getLine()
        ));
    }

    public function resourcesFolder(): string
    {
        return __DIR__ . '/resources/';
    }

    public function customModuleVersion(): string
    {
        return self::VERSION;
    }

    public function customModuleAuthorName(): string
    {
        return 'Jason Potts';
    }

    public function customModuleSupportUrl(): string
    {
        return 'https://github.com/PottsNet/potts-life-story-engine/issues';
    }

    public function customModuleLatestVersionUrl(): string
    {
        return 'https://raw.githubusercontent.com/PottsNet/potts-life-story-engine/main/latest-version.txt';
    }
}
