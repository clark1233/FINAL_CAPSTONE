<?php
require_once __DIR__ . '/config.php';
if (!isLoggedIn()) redirect('/signin.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/operations.php');
}
verify_csrf();

$type = $_POST['type'] ?? 'Free';
$allowedTypes = ['Free', 'Donate', 'Reuse', 'Swap', 'Sell'];
if (!in_array($type, $allowedTypes, true)) {
    $type = 'Free';
}
$title = cleanText($_POST['title'] ?? '', 120);
$category = cleanText($_POST['category'] ?? '', 60);
$condition = cleanText($_POST['condition'] ?? 'Good condition', 60);
$description = cleanText($_POST['description'] ?? '', 1000);
$quantity = trim((string)($_POST['quantity'] ?? '1'));
$meetup = cleanText($_POST['meetup_location'] ?? '', 120);
$price = cleanText($_POST['price'] ?? '', 20);
$imageUrl = trim((string)($_POST['image_url'] ?? ''));

if ($title === '' || $category === '' || $condition === '') {
    redirect('/operations.php?error=Please+fill+in+all+required+listing+fields');
}
if ($quantity === '' || !preg_match('/^\d{1,3}$/', $quantity) || (int)$quantity < 1) {
    $quantity = '1';
}
if ($imageUrl !== '' && (!filter_var($imageUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $imageUrl))) {
    $imageUrl = '';
}
if ($type === 'Sell' && $price === '') {
    redirect('/operations.php?error=Please+enter+a+price+for+items+for+sale');
}
if ($type === 'Sell' && $price !== '' && !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $price)) {
    redirect('/operations.php?error=Please+enter+a+valid+price+(numbers+only)');
}
if ($type !== 'Sell') {
    $price = '';
}

$imagePath = '';
$uploadResult = validateAndSaveImageUpload(
    $_FILES['image_file'] ?? null,
    'uploads/listings',
    'listing',
    3 * 1024 * 1024,
    'Listing photo'
);
if (is_array($uploadResult) && isset($uploadResult['__error'])) {
    redirect('/operations.php?error=' . urlencode($uploadResult['__error']));
}
if (is_string($uploadResult)) {
    $imagePath = $uploadResult;
} elseif ($imageUrl !== '') {
    $imagePath = $imageUrl;
}

$initialStatus = isAdmin() ? 'active' : 'pending';

$item = [
    'id' => generateUniqueId(),
    'title' => $title,
    'type' => $type,
    'category' => $category,
    'condition' => $condition,
    'description' => $description,
    'quantity' => $quantity,
    'meetup_location' => $meetup,
    'image' => $imagePath,
    'owner' => currentUser()['email'],
    'status' => $initialStatus,
    'created_at' => date('Y-m-d H:i:s'),
    'price' => $price,
];

mutateData(function (&$data) use ($item, $title, $initialStatus) {
    $data['items'][] = $item;
    $activityAction = ($initialStatus === 'pending') ? 'listing_pending' : 'listing_created';
    $activityDetail = ($initialStatus === 'pending')
        ? 'Listing submitted for admin approval: ' . $title
        : 'Listing published: ' . $title;
    appendActivityToData($data, $activityAction, $activityDetail, (string)$item['id']);
});

redirect($initialStatus === 'pending' ? '/operations.php?shared=pending' : '/operations.php?shared=1');
