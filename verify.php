<?php 
require_once 'db.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $email = strtolower(trim($_POST['email'] ?? ''));
    $code  = trim($_POST['code'] ?? '');

    if (!$email || !$code) {
        echo json_encode(['status' => 'error', 'message' => 'Missing fields.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND verification_code = ? AND verified = 0");
    $stmt->execute([$email, $code]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired code.']);
        exit;
    }

    $update = $pdo->prepare("UPDATE users SET verified = 1, verification_code = NULL WHERE id = ?");
    $update->execute([$user['id']]);

    echo json_encode(['status' => 'success', 'message' => 'Account Verified Successfully 🎉']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Account - Mr Cliff Tours</title>
<style>
body{font-family:Segoe UI, sans-serif;background:#f6f7f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;}
.card{background:#fff;padding:28px;border-radius:10px;width:100%;max-width:400px;box-shadow:0 6px 18px rgba(0,0,0,0.08);border-left:6px solid #FFD700;}
h1{margin:0 0 12px;color:#001F3F;}
input{width:100%;padding:10px;margin:6px 0;border:1px solid #ccc;border-radius:6px;}
button{width:100%;padding:10px;background:#001F3F;color:#fff;border:none;border-radius:6px;cursor:pointer;}
.note{font-size:13px;color:#666;margin-top:10px;}
body {background: url('images/slide7.jpeg') center/cover no-repeat fixed; backdrop-filter: blur(8px); position: relative;}
body::before {content: ''; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: inherit; filter: blur(6px); z-index: -1;}
.back-button {position: fixed; top: 20px; left: 20px; width: 50px; height: 50px; background: rgba(255,255,255,0.9); border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; color: #001F3F; box-shadow:0 4px 12px rgba(0,0,0,0.1); transition: all 0.3s ease; z-index:100; backdrop-filter: blur(5px); border:1px solid rgba(255,215,0,0.3);}
.back-button:hover {background:white; transform:translateX(-3px); box-shadow:0 6px 16px rgba(0,0,0,0.15);}


.modal {display:none; position:fixed; z-index:999; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.4);}
.modal-content {background-color:#fefefe; margin:15% auto; padding:20px; border-radius:10px; width:90%; max-width:400px; text-align:center;}
.modal-success {border-left:6px solid #28a745;}
.modal-error {border-left:6px solid #dc3545;}
.modal button {margin:10px 5px 0 5px; padding:8px 16px; background:#001F3F; color:#fff; border:none; border-radius:6px; cursor:pointer;}
.modal button:hover {background:#003366;}
</style>
</head>
<body>

<a href="login.html" class="back-button">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M19 12H5M12 19l-7-7 7-7"/>
    </svg>
</a>

<div class="card">
  <h1>Verify Account</h1>
  <p class="note">Enter your email and the verification code sent to you.</p>
  <form id="verifyForm">
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="code" placeholder="Verification Code" required>
    <button type="submit">Verify</button>
  </form>
</div>


<div id="resultModal" class="modal">
  <div class="modal-content" id="modalContent">
    <p id="modalMessage"></p>
    <button id="modalClose">Close</button>
    <button id="loginNow" style="display:none;">Login Now</button>
  </div>
</div>

<script>
const form = document.getElementById('verifyForm');
const modal = document.getElementById('resultModal');
const modalMsg = document.getElementById('modalMessage');
const modalClose = document.getElementById('modalClose');
const loginNow = document.getElementById('loginNow');
const modalContent = document.getElementById('modalContent');

form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(form);
    formData.append('ajax', '1');

    try {
        const res = await fetch('verify.php', { method:'POST', body: formData });
        const data = await res.json();

        modalMsg.textContent = data.message;
        modal.style.display = 'block';

        if(data.status === 'success'){
            modalContent.classList.add('modal-success');
            modalContent.classList.remove('modal-error');
            loginNow.style.display = 'inline-block';
            modalClose.style.display = 'none';
        } else {
            modalContent.classList.add('modal-error');
            modalContent.classList.remove('modal-success');
            loginNow.style.display = 'none';
            modalClose.style.display = 'inline-block';
        }
    } catch (err) {
        modalMsg.textContent = 'Something went wrong. Please try again.';
        modalContent.classList.add('modal-error');
        modalContent.classList.remove('modal-success');
        modal.style.display = 'block';
        loginNow.style.display = 'none';
        modalClose.style.display = 'inline-block';
    }
});

modalClose.addEventListener('click', () => modal.style.display = 'none');
loginNow.addEventListener('click', () => window.location.href='login.html');
window.addEventListener('click', (e) => { if(e.target === modal) modal.style.display='none'; });
</script>

</body>
</html>
