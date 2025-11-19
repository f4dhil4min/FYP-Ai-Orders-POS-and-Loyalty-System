// app/Services/AuthService.php
namespace App\Services;

use Firebase\JWT\JWT;

class AuthService
{
    private $key = 'your-secret-key';  // Use a more secure secret key

    public function generateToken($user)
    {
        $issuedAt = time();
        $expirationTime = $issuedAt + 3600;  // jwt valid for 1 hour from the issued time
        $payload = array(
            "iat" => $issuedAt,
            "exp" => $expirationTime,
            "userId" => $user['id'],
            "email" => $user['email']
        );

        return JWT::encode($payload, $this->key);
    }

    public function decodeToken($jwt)
    {
        try {
            $decoded = JWT::decode($jwt, $this->key, array('HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            return null;
        }
    }
}
