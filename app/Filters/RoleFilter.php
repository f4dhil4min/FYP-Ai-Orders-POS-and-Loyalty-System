<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sess = session();

        // Support both session shapes:
        $role = $sess->get('role');
        if (!$role) {
            $user = $sess->get('user');
            if (is_array($user) && isset($user['role'])) {
                $role = $user['role'];
            }
        }

        if (!$role) {
            return $this->redirectToLogin($request);
        }

        // If roles were passed (e.g. role:customer), enforce them
        if (!empty($arguments) && !in_array($role, $arguments, true)) {
            return $this->redirectToLogin($request);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // no-op
    }

    private function redirectToLogin(RequestInterface $request)
    {
        $path = trim($request->getUri()->getPath(), '/');
        // If hitting /app/* but not authorized, send to customer login
        if (strpos($path, 'app') === 0) {
            return redirect()->to('/app/login');
        }
        // otherwise staff login
        return redirect()->to('/login');
    }
}
