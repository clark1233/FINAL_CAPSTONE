<?php
require_once __DIR__ . '/config.php';
if (!isLoggedIn()) redirect('/signin.php?error=Please+sign+in');

$data = loadData();
$currentEmail = currentUser()['email'] ?? '';
$userIndex = null;
foreach ($data['users'] as $idx => $u) {
    if (($u['email'] ?? '') === $currentEmail) {
        $userIndex = $idx;
        break;
    }
}
if ($userIndex === null) {
    redirect('/signin.php?error=Account+not+found');
}

$user = $data['users'][$userIndex];
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = cleanText($_POST['name'] ?? '', 80);
    $removePhoto = isset($_POST['remove_profile_image']);
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $profileImage = $user['profile_image'] ?? '';
    $oldLocalImage = (is_string($profileImage) && strpos($profileImage, 'uploads/profiles/') === 0) ? $profileImage : '';

    $uploadedPath = null;
    $safeEmail = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($currentEmail)), '-');
    $uploadResult = validateAndSaveImageUpload(
        $_FILES['profile_photo'] ?? null,
        'uploads/profiles',
        'profile-' . ($safeEmail ?: 'user'),
        2 * 1024 * 1024,
        'Profile photo'
    );
    if (is_array($uploadResult) && isset($uploadResult['__error'])) {
        $error = $uploadResult['__error'];
    } elseif (is_string($uploadResult)) {
        $uploadedPath = $uploadResult;
    }

    if ($name === '') {
        $error = $error ?: 'Full name is required.';
    }

    if (!$error) {
        $newProfileImage = $profileImage;
        if ($removePhoto) {
            $newProfileImage = '';
        }
        if ($uploadedPath !== null) {
            $newProfileImage = $uploadedPath;
        }

        $newPasswordHash = null;
        if ($newPassword !== '' || $confirmPassword !== '' || $currentPassword !== '') {
            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $error = 'To change your password, fill in current password, new password, and confirmation.';
            } elseif (!password_verify($currentPassword, $user['password'] ?? '')) {
                $error = 'Current password is incorrect.';
            } elseif (($pwErr = validatePassword($newPassword)) !== null) {
                $error = $pwErr;
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'New password and confirmation do not match.';
            } else {
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            }
        }

        if (!$error) {
            $updatedUser = mutateData(function (&$d) use ($currentEmail, $name, $newProfileImage, $newPasswordHash) {
                foreach ($d['users'] as &$u) {
                    if (strtolower($u['email'] ?? '') !== strtolower($currentEmail)) continue;
                    $u['name'] = $name;
                    $u['profile_image'] = $newProfileImage;
                    if ($newPasswordHash !== null) {
                        $u['password'] = $newPasswordHash;
                    }
                    appendActivityToData($d, 'profile_updated', 'User updated profile', $currentEmail);
                    return $u;
                }
                unset($u);
                return ['__save' => false, 'result' => null];
            });

            if ($updatedUser) {
                if ($oldLocalImage !== '' && $oldLocalImage !== $newProfileImage) {
                    deleteLocalUpload($oldLocalImage, 'uploads/profiles');
                }
                $_SESSION['user']['name'] = $updatedUser['name'];
                $_SESSION['user']['email'] = $updatedUser['email'] ?? $currentEmail;
                $_SESSION['user']['role'] = $updatedUser['role'] ?? ($_SESSION['user']['role'] ?? 'user');
                $_SESSION['user']['status'] = $updatedUser['status'] ?? ($_SESSION['user']['status'] ?? 'active');
                $_SESSION['user']['profile_image'] = $updatedUser['profile_image'] ?? '';
                $message = 'Profile updated successfully.';
                $user = $updatedUser;
            } else {
                $error = 'Account not found.';
            }
        } else {
            $user['name'] = $name;
            $user['profile_image'] = ($removePhoto && $uploadedPath === null) ? '' : ($uploadedPath ?? $profileImage);
            if ($uploadedPath !== null) {
                deleteLocalUpload($uploadedPath, 'uploads/profiles');
            }
        }
    } else {
        $user['name'] = $name;
        $user['profile_image'] = $removePhoto ? '' : $profileImage;
        if ($uploadedPath !== null) {
            deleteLocalUpload($uploadedPath, 'uploads/profiles');
        }
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/header.php';
?>

<section class="section">
  <div class="container narrow">
    <p class="eyebrow">Account</p>
    <h1>My profile</h1>
    <p class="muted">Update your account details and password.</p>

    <?php if ($message): ?>
      <div class="alert alert-success" role="status"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="panel" style="margin-top:1.25rem;">
      <form method="post" class="form" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="profile-picture-block">
          <?php $profilePreview = profileImageUrl($user['profile_image'] ?? ''); ?>
          <?php if ($profilePreview !== ''): ?>
            <img class="profile-avatar-preview" src="<?= e($profilePreview) ?>" alt="Profile picture preview" referrerpolicy="no-referrer">
          <?php else: ?>
            <div class="profile-avatar-preview profile-avatar-placeholder" aria-hidden="true">👤</div>
          <?php endif; ?>
          <div>
            <label>Profile photo
              <input type="file" name="profile_photo" accept="image/png,image/jpeg,image/gif,image/webp">
              <span class="muted small">Upload a JPG, PNG, GIF, or WEBP image (max 2 MB).</span>
            </label>
            <?php if (!empty($user['profile_image'])): ?>
              <label class="checkbox-label">
                <input type="checkbox" name="remove_profile_image" value="1">
                Remove current profile picture
              </label>
            <?php endif; ?>
          </div>
        </div>

        <label>Full name
          <input type="text" name="name" value="<?= e($user['name'] ?? '') ?>" autocomplete="name" required>
        </label>

        <?php if (($user['id_number'] ?? '') !== ''): ?>
          <label>ID Number
            <input type="text" value="<?= e($user['id_number']) ?>" readonly>
            <span class="muted small">School ID number cannot be changed here.</span>
          </label>
        <?php endif; ?>

        <label>Email
          <input type="email" value="<?= e($user['email'] ?? '') ?>" readonly>
          <span class="muted small">Email is used for sign-in and cannot be changed here.</span>
        </label>

        <hr class="form-divider">

        <h2>Change password</h2>
        <p class="muted small">Leave these fields blank to keep your current password.</p>

        <label>Current password
          <input type="password" name="current_password" autocomplete="current-password">
        </label>
        <label>New password
          <input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="128" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[^A-Za-z0-9\s]).{8,}" title="Use at least 8 characters, including uppercase and lowercase letters and a special character.">
          <span class="muted small">Must include 8+ characters, uppercase, lowercase, and a special character.</span>
        </label>
        <label>Confirm new password
          <input type="password" name="confirm_password" autocomplete="new-password" minlength="8">
        </label>

        <button type="submit" class="btn btn-primary">Save changes</button>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
