<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) die("Access Denied");

$uid = $_SESSION['user_id'];

// 1. Fetch User Data
$stmt = $pdo->prepare("SELECT username, balance FROM users WHERE id = ?");
$stmt->execute([$uid]);
$me = $stmt->fetch();

// Fetch Transaction History
$stmt = $pdo->prepare("
    SELECT 
        t.amount, 
        t.created_at, 
        s.username AS sender_name, 
        r.username AS receiver_name
    FROM transactions t
    JOIN users s ON t.sender_id = s.id
    JOIN users r ON t.receiver_id = r.id
    WHERE t.sender_id = ? OR t.receiver_id = ?
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$stmt->execute([$uid, $uid]);
$history = $stmt->fetchAll();

// 2. Handle Transfer
if (isset($_POST['transfer'])) {
    $to_user = $_POST['receiver'];
    $amount = (float)$_POST['amount'];

    $pdo->beginTransaction(); // Start atomic operation
    try {
        // Check if I have enough money
        if ($me['balance'] < $amount) throw new Exception("Insufficient funds.");

        // Deduct from me
        $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$amount, $uid]);

        // Add to receiver
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE username = ?"); // Verify receiver exists
        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE username = ?")->execute([$amount, $to_user]);

// ... inside the try block after updating balances ...
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$to_user]);
$receiver = $stmt->fetch();

if (!$receiver) throw new Exception("Recipient not found.");

$log = $pdo->prepare("INSERT INTO transactions (sender_id, receiver_id, amount) VALUES (?, ?, ?)");
$log->execute([$uid, $receiver['id'], $amount]);
// ... commit happens here ...

        $pdo->commit();
        echo "Transfer Successful.";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Error: " . $e->getMessage();
    }
}
?>
<style>
    .dashboard-container { max-width: 800px; margin: 50px auto; padding: 20px; }
    .balance-card { 
        padding: 40px; 
        background: #fff; 
        border: 1px solid #eee; 
        text-align: center; 
        margin-bottom: 30px;
    }
    .balance-amount { font-size: 3rem; font-weight: 200; color: var(--accent); }
    .transfer-form { display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; }
</style>

<div class="dashboard-container">
    <header>
        <h3>Alan Unified Society of Thinkers</h3>
        <p>Logged in as: <strong><?= htmlspecialchars($me['username']) ?></strong> | <a href="logout.php">Exit</a></p>
    </header>

    <div class="balance-card">
        <div class="balance-label">Available Liquidity</div>
        <div class="balance-amount"><?= number_format($me['balance'], 2) ?> AUST</div>
    </div>

    <section class="transaction-area">
        <h4>Internal Asset Transfer</h4>
        <form method="POST" class="transfer-form">
            <input type="text" name="receiver" placeholder="Recipient Identity" required>
            <input type="number" step="0.01" name="amount" placeholder="Amount (AUST)" required>
            <button type="submit" name="transfer">Authorize</button>
        </form>
    </section>
</div>

<style>
    .ledger-section { margin-top: 50px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 0.9rem; }
    th { text-align: left; padding: 12px; border-bottom: 2px solid var(--text); font-weight: 600; }
    td { padding: 12px; border-bottom: 1px solid var(--border); }
    .type-out { color: #d9534f; } /* Soft red for outgoing */
    .type-in { color: #5cb85c; }  /* Soft green for incoming */
    .timestamp { color: #888; font-family: monospace; }
</style>

<section class="ledger-section">
    <h4>Recent Ledger Entries</h4>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Participant</th>
                <th>Type</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $row): 
                $is_sender = ($row['sender_name'] == $me['username']);
                $participant = $is_sender ? $row['receiver_name'] : $row['sender_name'];
                $type = $is_sender ? "Debit" : "Credit";
                $class = $is_sender ? "type-out" : "type-in";
                $symbol = $is_sender ? "-" : "+";
            ?>
            <tr>
                <td class="timestamp"><?= date('Y-m-d H:i', strtotime($row['created_at'])) ?></td>
                <td><?= htmlspecialchars($participant) ?></td>
                <td class="<?= $class ?>"><?= $type ?></td>
                <td class="<?= $class ?>"><strong><?= $symbol ?><?= number_format($row['amount'], 2) ?></strong></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($history)): ?>
                <tr><td colspan="4" style="text-align:center;">No transactions recorded.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>