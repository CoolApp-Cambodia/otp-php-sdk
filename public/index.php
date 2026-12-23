<?php
declare(strict_types=1);

use CoolApp\Otp\Client;
use CoolApp\Otp\ApiException;

if (PHP_SAPI !== 'cli-server' || ($_SERVER['HTTP_HOST'] ?? '') !== '127.0.0.1:8088') {
    http_response_code(403);
    exit;
}
ini_set('display_errors', '0');
require dirname(__DIR__) . '/vendor/autoload.php';
session_name('otp_lab');
session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
header('Cache-Control: no-store');
$s = &$_SESSION;
$s['token'] ??= bin2hex(random_bytes(24));
$key = $s['key'] ?? (string)getenv('COOLAPP_KEY_ID');
$secret = $s['secret'] ?? (string)getenv('COOLAPP_SECRET');
$url = getenv('COOLAPP_URL') ?: 'https://otp.coolapp.com.kh';
$demo = $key === '' && $secret === '';
$live = str_starts_with($key, 'VK_live_');
function validKey(string $key, string $secret): bool {
    return preg_match('/^VK_(live|test)_[^:[:space:]]+$/D', $key) && trim($secret) !== '';
}
$config = hash('sha256', $key . '|' . $url);
if (($s['config'] ?? '') !== $config) {
    $s = ['config' => $config, 'token' => bin2hex(random_bytes(24))];
}
function esc(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($s['token'] !== ($_POST['token'] ?? null))) {
        http_response_code(403);
        exit;
    }
    $s['token'] = bin2hex(random_bytes(24));
    unset($s['error']);
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'connect' && $demo) {
            $id = trim((string)($_POST['key'] ?? ''));
            $password = trim((string)($_POST['secret'] ?? ''));
            if (!validKey($id, $password)) {
                throw new LogicException('Enter your Verify key ID and secret.');
            }
            session_regenerate_id(true);
            $s = ['key' => $id, 'secret' => $password, 'config' => hash('sha256', $id . '|' . $url)];
        } elseif ($action === 'disconnect') {
            $s = [];
            session_regenerate_id(true);
        } elseif ($action === 'reset') {
            unset($s['result'], $s['id'], $s['phone']);
        } else {
            if (!$demo && !validKey($key, $secret)) {
                throw new LogicException('Configure a Verify key and secret.');
            }
            $client = $demo ? null : new Client($key, $secret, $url);
            if ($action === 'send' && !isset($s['result'])) {
                $phone = $_POST['phone'] ?? '';
                if (!is_string($phone) || !preg_match('/^\+[1-9][0-9]{6,14}$/D', $phone)) {
                    throw new LogicException('Enter an international number, for example +85512345678.');
                }
                $reserved = preg_match('/^\+85500000000[0-9]$/D', $phone);
                if ($live && $reserved) {
                    throw new LogicException('Reserved numbers require a test key.');
                }
                if ($demo && !$reserved) {
                    throw new LogicException('Connect a Verify key to use real numbers.');
                }
                $s['result'] = $client?->sendOtp($phone, bin2hex(random_bytes(16))) ??
                    ['id' => 'demo_' . bin2hex(random_bytes(6)), 'status' => 'pending', 'attempts_left' => 5];
                $s['phone'] = $phone;
                $s['id'] = $s['result']['id'];
                $s['expires'] = time() + 300;
            } elseif ($action === 'check' && ($s['result']['status'] ?? '') === 'pending') {
                $code = $_POST['code'] ?? '';
                if (!is_string($code) || !preg_match('/^[0-9]{6}$/D', $code)) {
                    throw new LogicException('Enter exactly six digits.');
                }
                if ($demo) {
                    $left = $s['result']['attempts_left'] - 1;
                    $status = time() >= $s['expires'] ? 'expired' : ($code === '000000' ? 'approved' : ($left ? 'pending' : 'max_attempts_reached'));
                    $s['result'] = ['verification_id' => $s['id'], 'status' => $status, 'attempts_left' => $status === 'pending' ? $left : null];
                } else {
                    $s['result'] = $client->verifyOtp($s['id'], $code);
                }
                if ($s['result']['status'] === 'pending') {
                    $s['error'] = 'Incorrect code. Try again.';
                }
            }
        }
    } catch (ApiException $e) {
        $s['error'] = 'Verify returned HTTP ' . $e->getCode() . '. Check credentials, balance and request limits.';
    } catch (LogicException $e) {
        $s['error'] = $e->getMessage();
    } catch (Throwable) {
        unset($s['result'], $s['id'], $s['phone']);
        $s['error'] = 'Request failed. Check the server connection and start again.';
    }
    header('Location: /', true, 303);
    exit;
}
$result = $s['result'] ?? null;
$status = $result['status'] ?? 'ready';
$pending = $status === 'pending';
?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>CoolApp · OTP tester</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f6fa;color:#152840;font:16px/1.5 system-ui,sans-serif}
main{max-width:990px;margin:auto;padding:4vh 24px}header,footer,.row{display:flex;align-items:center;justify-content:space-between;gap:12px}
header{font-size:21px;font-weight:750}strong{display:flex;align-items:center;gap:10px}
svg{background:#155ad9;border-radius:12px;padding:8px}small,b{font-size:13px;font-weight:600}
small{color:#2560b0;background:#e1ecff;padding:6px 13px;border-radius:30px}
h1{font-size:clamp(32px,5vw,46px);letter-spacing:-1.7px;margin:7vh 0 0}p,footer{color:#586c85;font-size:14px}p{margin:6px 0 24px}
article{display:grid;grid-template-columns:1.1fr 1fr;background:white;border-radius:22px;overflow:hidden;box-shadow:0 12px 40px #22385810}
form,aside{padding:clamp(22px,4vw,40px);min-width:0}h2{font-size:21px;margin:0 0 18px}
label{font-size:14px;font-weight:600}select,input,button{width:100%;font:inherit;border:1px solid #cad6e4;border-radius:10px;padding:13px;margin:8px 0 16px;background:white;color:inherit}
input[name=code]{text-align:center;font:600 26px monospace;letter-spacing:.4em}button{background:#155ad9;color:white;font-weight:600;cursor:pointer;border:none;margin-bottom:0}button:hover{background:#1249ad}
.reset{background:transparent;color:#155ad9}.reset:hover{background:#eff5ff}aside{background:#11243e;color:white}aside p,aside b{color:#a7bdd8}
pre{white-space:pre-wrap;overflow-wrap:anywhere;font:14px/1.7 monospace;color:#93efd1;margin-top:24px}
aside small{background:#26415e;color:#a5efdb}footer{margin-top:22px;font-size:12px}a{color:inherit}[role=alert]{color:#ad2936}
@media(max-width:700px){article{grid-template-columns:1fr}main{padding:24px 14px}h1{margin-top:30px}}
</style>
<main>
<header><strong><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M12 2 3 6v6q0 6 9 10 9-4 9-10V6Z"/><path d="m7 12 3 3 7-7"/></svg>CoolApp</strong><small><?= $demo ? 'Demo mode' : ($live ? 'Live API' : 'Verify test API') ?></small></header>
<h1>OTP tester</h1>
<p><?= $demo ? 'Simulation only. Connect your Verify key below for real requests.' : ($live ? 'Live delivery via CoolApp. Charges may apply.' : 'Use your own registered number or a reserved test number.') ?><br>API · <?= esc($url) ?></p>
<?php if ($demo || isset($s['key'])): ?>
<form method="post" style="padding:0 0 22px" autocomplete="off">
<input type="hidden" name="token" value="<?= $s['token'] ?>">
<?php if ($demo): ?>
<details open><summary>Connect to CoolApp Verify</summary>
<label>Verify key ID<input name="key" required placeholder="VK_live_… or VK_test_…"></label>
<label>Secret<input type="password" name="secret" required autocomplete="off"></label>
<button name="action" value="connect">Use API credentials</button>
</details>
<?php else: ?>
<button class="reset" name="action" value="disconnect">Disconnect and clear credentials</button>
<?php endif ?>
</form>
<?php endif ?>
<article><form method="post">
<input type="hidden" name="token" value="<?= $s['token'] ?>">
<?php if (isset($s['error'])): ?><p role="alert"><?= esc($s['error']) ?></p><?php endif ?>
<?php if (!$result): ?>
<h2>Send a code</h2>
<?php if ($demo): ?>
<label>Test phone number<select name="phone">
<?php foreach (range(1,9) as $i): ?><option>+85500000000<?= $i ?></option><?php endforeach ?>
</select></label>
<p>Use <b>000000</b> to approve, or try any other six digits to test a failed attempt.</p>
<?php else: ?>
<label>International phone number<input type="tel" name="phone" required pattern="\+[1-9][0-9]{6,14}" placeholder="+85512345678"></label>
<p><?= $live ? 'Send only to someone expecting this code.' : 'For simulation use +855000000001 and code 000000.' ?></p>
<?php endif ?>
<button name="action" value="send"><?= $live ? 'Send live OTP' : 'Send OTP' ?> →</button>
<?php elseif ($pending): ?>
<h2>Verify <?= esc($s['phone']) ?></h2>
<label>Six-digit code<input name="code" inputmode="numeric" pattern="[0-9]{6}" required maxlength="6" autofocus placeholder="••••••"></label>
<p><?= $demo || (!$live && preg_match('/^\+85500000000[0-9]$/D', $s['phone'])) ? 'Test code <b>000000</b>' : 'Enter the code from CoolApp' ?> · <?= (int)($result['attempts_left'] ?? 5) ?> attempts left</p>
<button name="action" value="check">Verify OTP</button>
<?php else: ?>
<h2><?= $status === 'approved' ? '✓ Code approved' : 'Verification ended' ?></h2>
<p><?= esc(str_replace('_',' ',ucfirst($status))) ?> · <?= esc($s['phone']) ?></p>
<?php endif ?>
<?php if ($result): ?><button class="reset" formnovalidate name="action" value="reset">Start over</button><?php endif ?>
</form>
<aside><div class="row"><b><?= $demo ? 'Simulated response' : 'API response' ?></b><small><?= esc($status) ?></small></div>
<pre><?= $result ? esc(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) : '// Waiting for a request' ?></pre></aside></article>
<footer>CoolApp Co,.LTD. <a href="mailto:contact@coolapp.com.kh">contact@coolapp.com.kh</a></footer>
</main></html>
