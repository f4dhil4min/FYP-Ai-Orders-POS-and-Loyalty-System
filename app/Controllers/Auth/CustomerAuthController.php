<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Libraries\MembershipFactory;

class CustomerAuthController extends BaseController
{
    public function login()
    {
        if (session('isLoggedIn') && session('role') === 'customer') {
            return redirect()->to('/app/home');
        }
        return view('auth/customer/login');
    }

    public function attempt()
    {
        $validation = service('validation');
        $validation->setRules([
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->with('error', 'Please enter a valid email and password.')
                ->withInput();
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $users = new UserModel();
        $user  = $users->where('email', $email)->first();

        if (! $user || ! password_verify($password, (string) $user['password'])) {
            return redirect()->back()->with('error', 'Invalid email or password.')->withInput();
        }

        if (($user['role'] ?? null) !== 'customer') {
            return redirect()->back()
                ->with('error', 'Please sign in from the Staff Portal.')
                ->with('portal_hint', 'Use /login for Admin/Branch/Counter/Kitchen')
                ->withInput();
        }

        if ((int) ($user['status'] ?? 0) !== 1) {
            return redirect()->back()->with('error', 'Your account is inactive.')->withInput();
        }

        // Ensure membership exists just in case (safe no-op if already there)
        try {
            (new MembershipFactory())->ensureForCustomer((int)$user['id']);
        } catch (\Throwable $e) {
            // non-fatal; log and continue
            log_message('error', 'Ensure membership on login failed: {msg}', ['msg' => $e->getMessage()]);
        }

        session()->regenerate(true);
        session()->set([
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'] ?? '',
            'user_email' => $user['email'],
            'role'       => 'customer',
            'branch_id'  => null,
        ]);

        return redirect()->to('/app/home');
    }

    public function signup()
    {
        if (session('isLoggedIn') && session('role') === 'customer') {
            return redirect()->to('/app/home');
        }
        return view('auth/customer/signup');
    }

    public function register()
    {
        $validation = service('validation');
        $validation->setRules([
            'name'              => 'required|min_length[2]',
            'email'             => 'required|valid_email',
            'password'          => 'required|min_length[6]',
            'confirm_password'  => 'required|matches[password]', // ✅ server-side confirm
            'phone'             => 'permit_empty|max_length[30]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            $msg = implode(' ', array_values($validation->getErrors()));
            return redirect()->back()->with('error', $msg)->withInput();
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $users = new UserModel();

        // Only block if email exists for role=customer
        $alreadyCustomer = $users->where('email', $email)
                                 ->where('role', 'customer')
                                 ->first();
        if ($alreadyCustomer) {
            return redirect()->back()
                ->with('error', 'This email is already registered as a customer. Try logging in instead.')
                ->withInput();
        }

        $data = [
            'name'       => (string) $this->request->getPost('name'),
            'email'      => $email,
            'phone'      => $this->request->getPost('phone') ?: null,
            'password'   => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'       => 'customer',
            'status'     => 1,
            // created_at handled by model timestamps if enabled; else keep this:
            'created_at' => date('Y-m-d H:i:s'),
        ];

        try {
            $id = $users->insert($data, true);
            if (! $id) {
                $modelErrs = $users->errors();
                if (! empty($modelErrs)) {
                    return redirect()->back()
                        ->with('error', implode(' ', array_values($modelErrs)))
                        ->withInput();
                }
                $dbErr = $users->db->error();
                if (! empty($dbErr['message'])) {
                    return redirect()->back()
                        ->with('error', 'Signup failed: ' . $dbErr['message'])
                        ->withInput();
                }
                return redirect()->back()
                    ->with('error', 'Signup failed. Please try again.')
                    ->withInput();
            }

            // ✅ Ensure membership (display code + token + QR PNG)
            try {
                (new MembershipFactory())->ensureForCustomer((int)$id);
            } catch (\Throwable $e) {
                log_message('error', 'MembershipFactory on signup failed: {msg}', ['msg' => $e->getMessage()]);
                // continue; account is created; membership can be retried on login
            }

        } catch (\Throwable $e) {
            log_message('error', 'Signup error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Signup failed: ' . $e->getMessage())
                ->withInput();
        }

        // You can auto-login here if you prefer. For now keep your UX:
        return redirect()->to('/app/login')->with('success', 'Account created. Please log in.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/app/login');
    }

    /* =========================
     * FORGOT / RESET PASSWORD
     * ========================= */

    public function forgotPassword()
    {
        return view('auth/customer/forgot_password');
    }

    public function processForgotPassword()
    {
        $validation = service('validation');
        $validation->setRules(['email' => 'required|valid_email']);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->with('error', 'Please enter a valid email address.')
                ->withInput();
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        $users = new UserModel();
        $user  = $users->where('email', $email)->where('role', 'customer')->first();

        if (! $user) {
            return redirect()->back()
                ->with('error', 'Email not found. Please check and try again or sign up.')
                ->withInput();
        }

        if ((int)($user['status'] ?? 0) !== 1) {
            return redirect()->back()
                ->with('error', 'Your account is inactive. Please contact support.')
                ->withInput();
        }

        $code   = (string) random_int(100000, 999999);
        $hash   = password_hash($code, PASSWORD_DEFAULT);
        $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        $users->update($user['id'], [
            'reset_token'  => $hash,
            'token_expiry' => $expiry,
        ]);

        $emailSvc = \Config\Services::email();
        $cfg = config('Email');
        if (!empty($cfg->fromEmail)) {
            $emailSvc->setFrom($cfg->fromEmail, $cfg->fromName ?? 'Ai-Orders Support');
        }
        $emailSvc->setTo($email);
        $emailSvc->setSubject('Your Ai-Order reset code');
        $emailSvc->setMessage(
            '<p>Hello <strong>'.esc($user['name']).'</strong>,</p>'
            .'<p>Your reset code is:</p>'
            .'<p style="font-size:20px;font-weight:800;letter-spacing:2px;">'.$code.'</p>'
            .'<p>This code expires in <strong>10 minutes</strong>.</p>'
        );
        $emailSvc->setAltMessage("Your reset code is: {$code}\n(Expires in 10 minutes)");

        if (! $emailSvc->send()) {
            log_message('error', $emailSvc->printDebugger(['headers']));
            return redirect()->back()
                ->with('error', 'Failed to send reset email. Please try again later.')
                ->withInput();
        }

        return redirect()
            ->to('/app/reset-code?email=' . rawurlencode($email))
            ->with('success', 'We sent a 6-digit code to your email.');
    }

    public function resetCodeForm()
    {
        $email = strtolower(trim((string) $this->request->getGet('email')));
        return view('auth/customer/reset_code', ['email' => $email]);
    }

    public function resetCodeVerify()
    {
        $validation = service('validation');
        $validation->setRules([
            'email' => 'required|valid_email',
            'code'  => 'required|exact_length[6]|numeric',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->with('error', 'Please enter a valid email and 6-digit code.')
                ->withInput();
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $code  = trim((string) $this->request->getPost('code'));

        $users = new UserModel();
        $user  = $users->where('email', $email)->where('role', 'customer')->first();

        if (! $user) {
            return redirect()->back()->with('error', 'Email not found.')->withInput();
        }

        if (empty($user['token_expiry']) || strtotime($user['token_expiry']) < time()) {
            return redirect()->back()->with('error', 'Code expired. Please request a new one.')->withInput();
        }

        if (empty($user['reset_token']) || ! password_verify($code, (string) $user['reset_token'])) {
            return redirect()->back()->with('error', 'Invalid code.')->withInput();
        }

        session()->regenerate(true);
        session()->set([
            'pw_reset_uid'      => (int) $user['id'],
            'pw_reset_expires'  => time() + 10 * 60,
        ]);

        return redirect()->to('/app/new-password')->with('success', 'Code verified. Set your new password.');
    }

    public function newPasswordForm()
    {
        $uid    = (int) (session('pw_reset_uid') ?? 0);
        $expiry = (int) (session('pw_reset_expires') ?? 0);

        if (! $uid || $expiry < time()) {
            return redirect()->to('/app/forgot-password')
                ->with('error', 'Reset session expired. Please request a new code.');
        }

        return view('auth/customer/new_password');
    }

    public function newPasswordUpdate()
    {
        $uid    = (int) (session('pw_reset_uid') ?? 0);
        $expiry = (int) (session('pw_reset_expires') ?? 0);

        if (! $uid || $expiry < time()) {
            return redirect()->to('/app/forgot-password')
                ->with('error', 'Reset session expired. Please request a new code.');
        }

        $validation = service('validation');
        $validation->setRules([
            'password'         => 'required|min_length[6]',
            'confirm_password' => 'required|matches[password]',
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()->with('error', 'Passwords do not match or too short.')->withInput();
        }

        $hash = password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT);

        $users = new UserModel();
        $users->update($uid, [
            'password'     => $hash,
            'reset_token'  => null,
            'token_expiry' => null,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        session()->remove(['pw_reset_uid', 'pw_reset_expires']);

        return redirect()->to('/app/login')->with('success', 'Password updated. Please sign in.');
    }
}
