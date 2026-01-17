<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AUST | Central Bank Access</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-card">
        <h2>A.U.S.T.</h2>
        <p>Central Bank Ledger Access</p>
        
        <form action="auth.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Passphrase" required>
            
            <button type="submit" name="login">Enter</button>
            <button type="submit" name="register" style="background: none; color: var(--accent); border: 1px solid var(--accent);">Register</button>
        </form>
        
        <div class="switch-link">
            Authorized Personnel Only
        </div>
    </div>
</body>
</html>