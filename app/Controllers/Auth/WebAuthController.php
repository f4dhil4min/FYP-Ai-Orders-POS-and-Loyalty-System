<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;
use Config\Services;

class WebAuthController extends BaseController
{
    /* -------------------- LOGIN (STAFF PORTAL) -------------------- */
    public function login()
    {
        // If a customer hits /login, send them to the customer app
        if (session()->get('role') === 'customer') {
            return redirect()->to('/app/home');
        }

        // Already logged in as staff? Route to their dashboard.
        if ($sessUser = session()->get('user')) {
            return redirect()->to($this->redirectByRole($sessUser['role'] ?? ''));
        }

        return view('auth/login');
    }

    public function attempt()
    {
        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        if ($email === '' || $password === '') {
            return redirect()->back()->with('error', 'Please enter email and password.');
        }

        $userModel = new UserModel();
        $user = $userModel->where('email', $email)->first();

        // Invalid creds
        if (!$user || !password_verify($password, (string) $user['password'])) {
            return redirect()->back()->with('error', 'Invalid email or password.');
        }

        // Disabled
        if (!(int) ($user['status'] ?? 0)) {
            return redirect()->back()->with('error', 'Account disabled.');
        }

        // Hard block customers on staff portal
        if (($user['role'] ?? null) === 'customer') {
            return redirect()->to('/app/login')
                ->with('error', 'Please sign in from the Customer App.');
        }

        // Allow only staff roles here
        $allowed = ['administrator', 'branch', 'counter', 'kitchen'];
        if (!in_array(($user['role'] ?? ''), $allowed, true)) {
            return redirect()->back()->with('error', 'This portal is for staff only.');
        }

        // Session (normalize keys for filters)
        session()->set('user', [
            'id'        => (int) $user['id'],
            'name'      => (string) $user['name'],
            'email'     => (string) $user['email'],
            'role'      => (string) $user['role'],
            'branch_id' => $user['branch_id'] ?? null,
        ]);
        session()->set('isLoggedIn', true);
        session()->set('role', (string) $user['role']); // so RoleFilter can read it
        session()->regenerate();

        return redirect()->to($this->redirectByRole($user['role']));
    }

    public function logout()
    {
        // If impersonating, go back to admin instead of full logout
        if (session()->has('impersonator_id') || session()->has('impersonator')) {
            return redirect()->to(route_to('impersonation.return'));
        }

        session()->destroy();
        return redirect()->to('/login')->with('success', 'You have been logged out.');
    }

    private function redirectByRole($role)
    {
        switch ($role) {
            case 'administrator': return '/admin/dashboard';
            case 'branch':        return '/branch/dashboard';
            case 'counter':       return '/counter/dashboard';
            case 'kitchen':       return '/kitchen/dashboard';
            default:              return '/login';
        }
    }

    /* -------------------- FORGOT PASSWORD -------------------- */
    public function forgotPassword()
    {
        return view('auth/forgot_password');
    }

    public function processForgotPassword()
    {
        $email = (string) $this->request->getPost('email');

        $userModel = new UserModel();
        $user = $userModel->where('email', $email)->first();

        if (!$user) {
            return redirect()->back()->with('error', 'Email not found.');
        }

        $token = bin2hex(random_bytes(20));
        $userModel->update($user['id'], [
            'reset_token'  => $token,
            'token_expiry' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
        ]);

        $resetLink = site_url('reset-password/' . $token);

        $emailService = Services::email();
        $emailService->setFrom('no-reply@aiorders.my', 'Ai-Orders');
        $emailService->setTo($email);
        $emailService->setSubject('Ai-Orders Password Reset');

        $brand   = '#E84B5F';
        $brand2  = '#FF9F6E';
        $preheader = 'Reset your Ai-Orders password. This link expires in 30 minutes.';

        $message = <<<HTML
<!doctype html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
  <meta charset="utf-8">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="color-scheme" content="light dark">
  <meta name="supported-color-schemes" content="light dark">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ai-Orders Password Reset</title>
  <style>
    html, body { margin:0 !important; padding:0 !important; height:100% !important; width:100% !important; }
    * { -ms-text-size-adjust:100%; -webkit-text-size-adjust:100%; }
    table, td { border-collapse: collapse !important; }
    img { border:0; line-height:100%; outline:none; text-decoration:none; }
    a { text-decoration:none; }
    @media (prefers-color-scheme: dark) {
      body, .bg { background:#0b0b0b !important; }
      .card { background:#161616 !important; }
      .muted { color:#c2c2c2 !important; }
      .title { color:#ffb3bf !important; }
      .btn a { color:#ffffff !important; }
      .link { color:#ff8aa0 !important; }
      .divider { border-color:#2a2a2a !important; }
    }
    @media screen and (max-width:600px){
      .container { width:100% !important; }
      .px { padding-left:20px !important; padding-right:20px !important; }
      .card { padding:24px !important; }
      .btn a { display:block !important; }
    }
  </style>
</head>
<body style="background:#f5f7fb; margin:0; padding:0;">
  <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; opacity:0;">{$preheader}</div>
  <table role="presentation" width="100%" class="bg" style="background:#f5f7fb;" cellspacing="0" cellpadding="0">
    <tr>
      <td align="center" class="px" style="padding:32px 24px;">
        <table role="presentation" width="600" class="container" cellspacing="0" cellpadding="0" style="width:600px; max-width:100%;">
          <tr>
            <td class="card" style="background:#ffffff; border-radius:16px; box-shadow:0 8px 28px rgba(0,0,0,.10); padding:36px; font-family:Poppins,Segoe UI,Arial,sans-serif;">
              <h1 class="title" style="margin:0 0 14px; font-size:24px; line-height:1.25; font-weight:700; color:{$brand};">Password Reset</h1>
              <p style="margin:0 0 8px; font-size:15px; color:#333;">Hello <strong>{$user['name']}</strong>,</p>
              <p style="margin:0 0 18px; font-size:15px; color:#444;">You requested to reset your password. Click the button below to create a new one.</p>
              <table role="presentation" cellspacing="0" cellpadding="0" class="btn" style="margin: 8px 0 16px;">
                <tr>
                  <td align="left">
                    <a href="{$resetLink}" style="background: linear-gradient(135deg, {$brand}, {$brand2}); border:1px solid {$brand}; color:#fff; display:inline-block; padding:14px 22px; border-radius:12px; font-weight:700; font-size:16px;">Reset Password</a>
                  </td>
                </tr>
              </table>
              <p class="muted" style="margin:0 0 14px; font-size:13px; color:#6b7280;">This link will expire in <strong>30 minutes</strong>.</p>
              <hr class="divider" style="border:none; border-top:1px solid #e9edf3; margin:18px 0 16px;">
              <p style="margin:0 0 10px; font-size:14px; color:#444;">If the button doesn’t work, copy and paste this URL into your browser:</p>
              <p style="margin:0 0 18px; font-size:13px; word-break:break-all;"><a class="link" href="{$resetLink}" style="color:{$brand};">{$resetLink}</a></p>
              <p class="muted" style="margin:0 0 6px; font-size:13px; color:#6b7280;">Didn’t request this? You can safely ignore this email.</p>
              <p class="muted" style="margin:0; font-size:13px; color:#6b7280;">For help, contact <a href="mailto:support@aiorders.my" style="color:{$brand}; text-decoration:underline;">support@aiorders.my</a>.</p>
            </td>
          </tr>
          <tr>
            <td align="center" style="padding:16px 8px; font-family:Poppins,Segoe UI,Arial,sans-serif; font-size:12px; color:#8b95a1;">
              You’re receiving this email because a password reset was requested for your Ai-Orders account.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

        $alt = "Ai-Orders Password Reset\n\n"
             . "Hello {$user['name']},\n\n"
             . "You requested to reset your password. Use the link below (expires in 30 minutes):\n"
             . "{$resetLink}\n\n"
             . "If you didn’t request this, you can ignore this email.\n\n"
             . "Regards,\nAi-Orders Support Team";

        $emailService->setMailType('html');      // send as HTML
        $emailService->setMessage($message);
        $emailService->setAltMessage($alt);      // plain-text fallback

        if ($emailService->send()) {
            return redirect()->back()->with('success', 'A reset link has been sent to your email.');
        }

        log_message('error', $emailService->printDebugger(['headers', 'subject']));
        return redirect()->back()->with('error', 'Failed to send reset email. Please contact support.');
    }

    /* -------------------- RESET PASSWORD -------------------- */
    public function resetPassword($token = null)
    {
        $userModel = new UserModel();
        $user = $userModel->where('reset_token', $token)
                          ->where('token_expiry >=', date('Y-m-d H:i:s'))
                          ->first();

        if (!$user) {
            return redirect()->to('login')->with('error', 'Invalid or expired reset link.');
        }

        return view('auth/reset_password', ['token' => $token]);
    }

    public function updatePassword($token)
    {
        $password = (string) $this->request->getPost('password');
        $confirm  = (string) $this->request->getPost('confirm_password');

        if ($password === '' || $confirm === '') {
            return redirect()->back()->with('error', 'Please fill in both password fields.');
        }
        if ($password !== $confirm) {
            return redirect()->back()->with('error', 'Passwords do not match.');
        }

        $userModel = new UserModel();
        $user = $userModel->where('reset_token', $token)->first();

        if (!$user) {
            return redirect()->to('login')->with('error', 'Invalid token.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $userModel->update($user['id'], [
            'password'     => $hash,
            'reset_token'  => null,
            'token_expiry' => null,
        ]);

        return redirect()->to('login')->with('success', 'Password updated successfully. Please log in.');
    }
}
