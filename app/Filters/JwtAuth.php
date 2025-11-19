<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use Exception;

class JwtAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $hdr = $request->getHeaderLine('Authorization') ?: '';
        if (!preg_match('/^Bearer\s+(.+)/i', $hdr, $m)) {
            return service('response')->setStatusCode(401)->setJSON([
                'success' => false,
                'error'   => 'Missing Bearer token',
            ]);
        }
        $token = trim($m[1]);

        try {
            $payload = self::jwtDecode($token, getenv('jwt.secret'));
            // attach to request for controllers
            $request->user = $payload['user'] ?? null;
        } catch (Exception $e) {
            return service('response')->setStatusCode(401)->setJSON([
                'success' => false,
                'error'   => 'Invalid or expired token',
            ]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}

    /* ---- tiny HS256 JWT helper ---- */
    private static function b64url($data, $enc = true)
    {
        if ($enc) $data = base64_encode($data);
        return rtrim(strtr($data, '+/', '-_'), '=');
    }
    private static function b64url_decode($data)
    {
        $remainder = strlen($data) % 4;
        if ($remainder) $data .= str_repeat('=', 4 - $remainder);
        return base64_decode(strtr($data, '-_', '+/'));
    }
    private static function jwtDecode(string $jwt, string $secret): array
    {
        [$h, $p, $s] = explode('.', $jwt);
        $sigCheck = self::b64url(hash_hmac('sha256', "$h.$p", $secret, true));
        if (!hash_equals($sigCheck, $s)) throw new \Exception('bad sig');

        $payload = json_decode(self::b64url_decode($p), true);
        if (!is_array($payload)) throw new \Exception('bad payload');

        $now = time();
        if (isset($payload['nbf']) && $payload['nbf'] > $now + 60) throw new \Exception('nbf');
        if (isset($payload['exp']) && $payload['exp'] < $now - 60) throw new \Exception('exp');
        return $payload;
    }
}
