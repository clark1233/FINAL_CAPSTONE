<?php
require_once __DIR__ . '/config.php';

if (!isLoggedIn()) {
    redirect('/signin.php?error=Please+sign+in+to+report+a+user');
}

function reportContextForUser($data, $source, $sourceId, $reporterEmail) {
    $targetEmail = '';
    $listingId = '';
    $requestId = '';
    $itemTitle = '';

    if ($source === 'listing') {
        foreach ($data['items'] ?? [] as $item) {
            if ((string)($item['id'] ?? '') === $sourceId) {
                $targetEmail = strtolower(trim((string)($item['owner'] ?? '')));
                $listingId = (string)($item['id'] ?? '');
                $itemTitle = (string)($item['title'] ?? 'Listing');
                break;
            }
        }
    } elseif ($source === 'request') {
        foreach ($data['requests'] ?? [] as $request) {
            if ((string)($request['id'] ?? '') !== $sourceId) continue;
            $ownerEmail = strtolower(trim((string)($request['owner_email'] ?? '')));
            $requesterEmail = strtolower(trim((string)($request['requester_email'] ?? '')));
            if ($reporterEmail === $ownerEmail) {
                $targetEmail = $requesterEmail;
            } elseif ($reporterEmail === $requesterEmail) {
                $targetEmail = $ownerEmail;
            }
            $requestId = (string)($request['id'] ?? '');
            $listingId = (string)($request['item_id'] ?? '');
            $itemTitle = (string)($request['item_title'] ?? 'Listing');
            break;
        }
    }

    if ($targetEmail === '' || $targetEmail === strtolower($reporterEmail)) return null;

    $target = null;
    foreach ($data['users'] ?? [] as $user) {
        if (strtolower(trim((string)($user['email'] ?? ''))) === $targetEmail) {
            $target = $user;
            break;
        }
    }
    if ($target === null) return null;

    return [
        'target_email' => $targetEmail,
        'target_name' => (string)($target['name'] ?? $targetEmail),
        'listing_id' => $listingId,
        'request_id' => $requestId,
        'item_title' => $itemTitle,
    ];
}

$reporterEmail = strtolower(trim((string)(currentUser()['email'] ?? '')));
$source = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['source'] ?? '')
    : (isset($_GET['request']) ? 'request' : 'listing');
$sourceId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['source_id'] ?? '')
    : ($_GET['request'] ?? $_GET['listing'] ?? '');
$source = is_string($source) ? $source : '';
$sourceId = is_string($sourceId) ? trim($sourceId) : '';
$data = loadData();
$context = reportContextForUser($data, $source, $sourceId, $reporterEmail);
$error = null;
$submitted = isset($_GET['submitted']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($context === null) {
        $error = 'The user or exchange could not be verified. Open the report form from a listing or exchange.';
    } else {
        $descriptionInput = $_POST['description'] ?? '';
        $description = is_string($descriptionInput) ? cleanText($descriptionInput, 3000) : '';
        $evidenceUrlInput = $_POST['evidence_url'] ?? '';
        $evidenceUrl = is_string($evidenceUrlInput) ? trim($evidenceUrlInput) : '';
        if ($description === '') {
            $error = 'Please describe what happened.';
        } elseif (strlen($evidenceUrl) > 2048) {
            $error = 'Evidence links must be 2048 characters or fewer.';
        } elseif ($evidenceUrl !== '' && (
            !filter_var($evidenceUrl, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string)parse_url($evidenceUrl, PHP_URL_SCHEME)), ['http', 'https'], true)
        )) {
            $error = 'Evidence links must be valid HTTP or HTTPS URLs.';
        } else {
            $evidence = saveReportEvidenceUpload($_FILES['evidence_file'] ?? null);
            if (is_array($evidence) && isset($evidence['__error'])) {
                $error = $evidence['__error'];
            } else {
                $evidenceFile = is_array($evidence) ? $evidence['file'] : '';
                $evidenceMime = is_array($evidence) ? $evidence['mime'] : '';
                $reportId = bin2hex(random_bytes(16));
                $result = mutateData(function (&$storedData) use (
                    $source,
                    $sourceId,
                    $reporterEmail,
                    $description,
                    $evidenceUrl,
                    $evidenceFile,
                    $evidenceMime,
                    $reportId
                ) {
                    $verifiedContext = reportContextForUser($storedData, $source, $sourceId, $reporterEmail);
                    if ($verifiedContext === null) {
                        return ['__save' => false, 'result' => 'invalid_context'];
                    }
                    foreach ($storedData['user_reports'] ?? [] as $existingReport) {
                        if (($existingReport['status'] ?? '') === 'pending'
                            && strtolower($existingReport['reporter_email'] ?? '') === $reporterEmail
                            && strtolower($existingReport['target_email'] ?? '') === $verifiedContext['target_email']) {
                            return ['__save' => false, 'result' => 'duplicate'];
                        }
                    }

                    $storedData['user_reports'][] = [
                        'id' => $reportId,
                        'created_at' => date('Y-m-d H:i:s'),
                        'reporter_email' => $reporterEmail,
                        'target_email' => $verifiedContext['target_email'],
                        'target_name' => $verifiedContext['target_name'],
                        'listing_id' => $verifiedContext['listing_id'],
                        'request_id' => $verifiedContext['request_id'],
                        'item_title' => $verifiedContext['item_title'],
                        'description' => $description,
                        'evidence_file' => $evidenceFile,
                        'evidence_mime' => $evidenceMime,
                        'evidence_url' => $evidenceUrl,
                        'status' => 'pending',
                        'reviewed_at' => '',
                        'reviewed_by' => '',
                        'decision_note' => '',
                        'violation_number' => 0,
                    ];
                    appendActivityToData(
                        $storedData,
                        'user_report_submitted',
                        'A user submitted a scam or misconduct report.',
                        $verifiedContext['target_email']
                    );
                    return ['__save' => true, 'result' => 'created'];
                });

                if ($result === 'created') {
                    redirect('/report-user.php?' . http_build_query([
                        $source => $sourceId,
                        'submitted' => 1,
                    ]));
                }
                if ($evidenceFile !== '') deleteReportEvidenceFile($evidenceFile);
                $error = $result === 'duplicate'
                    ? 'You already have a pending report about this user.'
                    : 'The report could not be saved. Please try again.';
            }
        }
    }
}

$pageTitle = 'Report a user';
include __DIR__ . '/header.php';
?>

<section class="section">
  <div class="container narrow">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= BASE_URL ?>/browse.php">Browse</a>
      <span aria-hidden="true">/</span>
      <span class="breadcrumb-current" aria-current="page">Report a user</span>
    </nav>

    <div class="panel">
      <p class="eyebrow">Community safety</p>
      <h1 class="page-title">Report a user</h1>
      <?php if ($submitted): ?>
        <div class="alert alert-success" role="status">Your report was sent to the admin team. No action will be taken unless an administrator confirms a violation.</div>
      <?php elseif ($error !== null): ?>
        <div class="alert" role="alert"><?= e($error) ?></div>
      <?php elseif ($context === null): ?>
        <div class="alert" role="alert">Open this form from a listing or exchange involving the user you want to report.</div>
      <?php else: ?>
        <p class="muted">Report about <strong><?= e($context['target_name']) ?></strong><?= $context['item_title'] !== '' ? ' · ' . e($context['item_title']) : '' ?>.</p>
        <p class="muted">Describe what happened clearly. You may attach an image or PDF and/or provide an evidence link. An administrator will review the report and evidence before deciding whether a violation occurred.</p>

        <form method="post" class="form" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="source" value="<?= e($source) ?>">
          <input type="hidden" name="source_id" value="<?= e($sourceId) ?>">
          <label>What happened?
            <textarea name="description" rows="6" maxlength="3000" required placeholder="Include relevant details, such as what was agreed, what happened, and when."></textarea>
          </label>
          <label>Evidence file (optional)
            <input type="file" name="evidence_file" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf">
            <span class="muted small">JPG, PNG, GIF, WEBP, or PDF · maximum 5 MB</span>
          </label>
          <label>Evidence link (optional)
            <input type="url" name="evidence_url" maxlength="2048" placeholder="https://...">
          </label>
          <div class="hero-actions">
            <button type="submit" class="btn btn-primary">Send report</button>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/operations.php">Cancel</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
