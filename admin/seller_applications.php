<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/seller_application.php';
require_once '../includes/seller_functions.php';
require_once '../includes/email_functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
if (!canAccess('view_sellers')) {
    header('Location: permission-denied.php');
    exit;
}

if (!ensureSellerApplicationsSchema($pdo)) {
    http_response_code(500);
    exit('Seller application storage is unavailable.');
}

$_SESSION['seller_application_admin_csrf'] = $_SESSION['seller_application_admin_csrf'] ?? bin2hex(random_bytes(32));
$allowedStatuses = ['pending', 'contacted', 'approved', 'rejected'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_application_status'])) {
    $csrfToken = (string)($_POST['csrf_token'] ?? '');
    $applicationId = (int)($_POST['application_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');

    if (!hash_equals($_SESSION['seller_application_admin_csrf'], $csrfToken)) {
        $_SESSION['error_message'] = 'Your session expired. Please try again.';
    } elseif ($applicationId < 1 || !in_array($status, $allowedStatuses, true)) {
        $_SESSION['error_message'] = 'Invalid application update.';
    } else {
        $update = $pdo->prepare('UPDATE seller_registration_applications SET status = ? WHERE id = ?');
        $update->execute([$status, $applicationId]);
        $_SESSION['success_message'] = $update->rowCount() > 0
            ? 'Application status updated to ' . ucfirst($status) . '.'
            : 'No application was updated.';
    }

    header('Location: seller_applications.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_seller_invite'])) {
    $csrfToken = (string)($_POST['csrf_token'] ?? '');
    $applicationId = (int)($_POST['application_id'] ?? 0);

    try {
        if (!canAccess('add_seller')) {
            throw new RuntimeException('You do not have permission to invite seller accounts.');
        }
        if (!hash_equals($_SESSION['seller_application_admin_csrf'], $csrfToken)) {
            throw new RuntimeException('Your session expired. Please try again.');
        }
        if ($applicationId < 1) {
            throw new RuntimeException('Invalid seller application.');
        }

        $pdo->beginTransaction();
        $applicationStatement = $pdo->prepare('SELECT * FROM seller_registration_applications WHERE id = ? FOR UPDATE');
        $applicationStatement->execute([$applicationId]);
        $application = $applicationStatement->fetch(PDO::FETCH_ASSOC);
        if (!$application || $application['status'] !== 'approved') {
            throw new RuntimeException('Approve the application before creating its seller account.');
        }

        $userStatement = $pdo->prepare('SELECT id FROM users WHERE email = ? FOR UPDATE');
        $userStatement->execute([$application['email']]);
        $userId = (int)$userStatement->fetchColumn();
        $sellerId = 0;

        if ($userId > 0) {
            $sellerStatement = $pdo->prepare('SELECT id FROM sellers WHERE user_id = ?');
            $sellerStatement->execute([$userId]);
            $sellerId = (int)$sellerStatement->fetchColumn();
            $pdo->prepare("UPDATE users SET user_role = 'seller', is_seller_approved = 1, seller_approved_at = NOW(), is_active = 1 WHERE id = ?")->execute([$userId]);
            if ($sellerId > 0) {
                $pdo->prepare('UPDATE sellers SET is_active = 1 WHERE id = ?')->execute([$sellerId]);
            }
        } else {
            $createUser = $pdo->prepare("INSERT INTO users (name, email, password, user_role, is_seller_approved, seller_approved_at, phone, address) VALUES (?, ?, ?, 'seller', 1, NOW(), ?, ?)");
            $createUser->execute([
                $application['person_name'],
                $application['email'],
                password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                $application['mobile'],
                $application['business_address'] ?: null,
            ]);
            $userId = (int)$pdo->lastInsertId();
        }

        if ($sellerId === 0) {
            $createSeller = $pdo->prepare('INSERT INTO sellers (user_id, business_name, business_type, gst_number, pan_number, business_address, business_email, business_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $createSeller->execute([
                $userId,
                $application['business_name'],
                $application['firm_type'],
                $application['gstin'] ?: null,
                $application['pan_number'] ?: null,
                $application['business_address'] ?: null,
                $application['email'],
                $application['mobile'],
            ]);
            $sellerId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO seller_permissions (seller_id) VALUES (?)')->execute([$sellerId]);
            $pdo->prepare('INSERT INTO seller_statistics (seller_id) VALUES (?)')->execute([$sellerId]);
        }

        $token = bin2hex(random_bytes(32));
        $pdo->prepare('UPDATE users SET reset_token = ?, reset_token_expiry = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?')->execute([$token, $userId]);
        $pdo->commit();

        try {
            logSellerActivity($sellerId, 'seller_created', 'Seller account created from approved registration application');
        } catch (Throwable $logError) {
            error_log('Seller account created but activity logging failed: ' . $logError->getMessage());
        }
        $emailConfig = require '../config/email.php';
        $baseUrl = rtrim((string)$emailConfig['public_base_url'], '/');
        $configuredBaseUrl = trim((string)getenv('EMAIL_BASE_URL'));
        $requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');
        $requestHostName = strtolower((string)preg_replace('/:\\d+$/', '', $requestHost));
        if ($configuredBaseUrl === '' && in_array($requestHostName, ['localhost', '127.0.0.1', '[::1]'], true)) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $applicationPath = rtrim(str_replace('\\', '/', dirname(dirname((string)$_SERVER['SCRIPT_NAME']))), '/');
            $baseUrl = $protocol . '://' . $requestHost . $applicationPath;
        }
        $setupLink = $baseUrl . '/reset_password.php?token=' . urlencode($token);
        $sellerName = htmlspecialchars($application['person_name'], ENT_QUOTES, 'UTF-8');
        $emailBody = '<h2>Welcome to EverythingB2C</h2>'
            . '<p>Hello ' . $sellerName . ',</p>'
            . '<p>Your seller account has been approved. Use the link below to create your own password and sign in.</p>'
            . '<p><a href="' . htmlspecialchars($setupLink, ENT_QUOTES, 'UTF-8') . '">Set your seller password</a></p>'
            . '<p>This link expires in 24 hours. Never share your password with anyone.</p>';
        if (sendEmail($application['email'], 'Set up your EverythingB2C seller account', $emailBody)) {
            $_SESSION['success_message'] = 'Seller account is ready. A password-setup email was sent to ' . $application['email'] . '.';
        } else {
            $_SESSION['error_message'] = 'Seller account is ready, but the invitation email could not be sent. Check the mail settings, then use Send/Resend setup email.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to create or invite the seller account.';
        if (!($e instanceof RuntimeException)) {
            error_log('Seller application invitation failed: ' . $e->getMessage());
        }
    }

    header('Location: seller_applications.php');
    exit;
}

$pageTitle = 'Seller Applications';
$applications = $pdo->query("SELECT a.*, s.id AS seller_id
    FROM seller_registration_applications a
    LEFT JOIN users u ON CONVERT(u.email USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(a.email USING utf8mb4) COLLATE utf8mb4_unicode_ci
    LEFT JOIN sellers s ON s.user_id = u.id
    ORDER BY a.status = 'pending' DESC, a.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$pendingCount = count(array_filter($applications, static fn(array $application): bool => $application['status'] === 'pending'));
$statusClasses = ['pending' => 'warning text-dark', 'contacted' => 'info text-dark', 'approved' => 'success', 'rejected' => 'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - EverythingB2C</title>
    <link rel="icon" href="../sitelogo.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="assets/css/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/css/admin.css'); ?>" rel="stylesheet">
</head>
<body class="admin-management-typography">
<div class="everythingb2c-admin-container">
    <?php include 'includes/sidebar.php'; ?>
    <div class="everythingb2c-main-content">
        <?php include 'includes/header.php'; ?>
        <div class="everythingb2c-dashboard-content">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Seller Applications</h1>
                    <span class="badge bg-warning text-dark fs-6"><?php echo $pendingCount; ?> Pending</span>
                </div>

                <?php foreach (['success_message' => 'success', 'error_message' => 'danger'] as $messageKey => $messageClass): ?>
                    <?php if (isset($_SESSION[$messageKey])): ?>
                        <div class="alert alert-<?php echo $messageClass; ?> alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($_SESSION[$messageKey]); unset($_SESSION[$messageKey]); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if (empty($applications)): ?>
                    <div class="alert alert-info"><i class="fas fa-info-circle"></i> No seller applications have been submitted yet.</div>
                <?php else: ?>
                    <div class="card shadow mb-4">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle">
                                    <thead><tr><th>#</th><th>Business / Contact</th><th>Contact details</th><th>Registration details</th><th>Documents</th><th>Submitted</th><th>Status / Action</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($applications as $application): ?>
                                        <tr>
                                            <td><?php echo (int)$application['id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($application['business_name']); ?></strong><br><small><?php echo htmlspecialchars($application['person_name']); ?> · <?php echo htmlspecialchars($application['firm_type']); ?></small></td>
                                            <td><a href="mailto:<?php echo htmlspecialchars($application['email']); ?>"><?php echo htmlspecialchars($application['email']); ?></a><br><?php echo htmlspecialchars($application['mobile']); ?></td>
                                            <td><small>Category: <?php echo htmlspecialchars($application['business_category']); ?><br>PAN: <?php echo htmlspecialchars($application['pan_number'] ?: '—'); ?><br>GSTIN: <?php echo htmlspecialchars($application['gstin'] ?: '—'); ?></small><?php if ($application['business_address']): ?><hr class="my-1"><small><?php echo nl2br(htmlspecialchars($application['business_address'])); ?></small><?php endif; ?></td>
                                            <td>
                                                <?php foreach (['gstin_document' => 'GSTIN', 'pan_document' => 'PAN', 'aadhaar_document' => 'Aadhaar'] as $field => $label): ?>
                                                    <?php if (!empty($application[$field])): ?><a class="d-block" href="seller_application_document.php?id=<?php echo (int)$application['id']; ?>&type=<?php echo urlencode($field); ?>"><i class="fas fa-paperclip"></i> <?php echo $label; ?></a><?php endif; ?>
                                                <?php endforeach; ?>
                                                <?php if (empty($application['gstin_document']) && empty($application['pan_document']) && empty($application['aadhaar_document'])): ?>—<?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars(date('d M Y, h:i A', strtotime($application['created_at']))); ?></td>
                                            <td style="min-width: 155px;">
                                                <span class="badge bg-<?php echo $statusClasses[$application['status']] ?? 'secondary'; ?> mb-2"><?php echo htmlspecialchars(ucfirst($application['status'])); ?></span>
                                                <form method="post" class="d-flex gap-1">
                                                    <input type="hidden" name="update_application_status" value="1">
                                                    <input type="hidden" name="application_id" value="<?php echo (int)$application['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['seller_application_admin_csrf']); ?>">
                                                    <select name="status" class="form-select form-select-sm" aria-label="Application status">
                                                        <?php foreach ($allowedStatuses as $status): ?><option value="<?php echo $status; ?>" <?php echo $application['status'] === $status ? 'selected' : ''; ?>><?php echo ucfirst($status); ?></option><?php endforeach; ?>
                                                    </select>
                                                    <button class="btn btn-sm btn-primary" type="submit">Save</button>
                                                </form>
                                                <?php if ($application['status'] === 'approved' && canAccess('add_seller')): ?>
                                                    <form method="post" class="mt-2">
                                                        <input type="hidden" name="send_seller_invite" value="1">
                                                        <input type="hidden" name="application_id" value="<?php echo (int)$application['id']; ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['seller_application_admin_csrf']); ?>">
                                                        <button class="btn btn-sm btn-success w-100" type="submit">
                                                            <i class="fas fa-envelope"></i> <?php echo !empty($application['seller_id']) ? 'Resend setup email' : 'Create account & send email'; ?>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if (!empty($application['seller_id'])): ?>
                                                    <small class="d-block text-success mt-2"><i class="fas fa-check-circle"></i> Login account created</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/admin.js"></script>
</body>
</html>
