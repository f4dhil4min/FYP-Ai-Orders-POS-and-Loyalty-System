<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WebAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $s = session();
        $userArr = $s->get('user');
        $role    = $s->get('role');

        $isStaffRole = in_array($role, ['administrator','branch','counter','kitchen'], true);

        $isAuthed = is_array($userArr)                           // classic staff session shape
                 || ($s->get('isLoggedIn') && $isStaffRole);     // fallback shape

        if (!$isAuthed) {
            return redirect()->to('/login');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
