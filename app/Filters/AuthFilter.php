<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn')) {
            return ($request->isAJAX() || preg_match('~(?:^|/)api(?:/|$)~', $request->getUri()->getPath()) === 1)
                ? service('response')->setStatusCode(401)->setJSON(['message' => 'Please sign in first.'])
                : redirect()->to('/login');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
