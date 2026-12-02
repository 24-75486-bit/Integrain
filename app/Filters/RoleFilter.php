<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $roles = array_map('strtolower', $arguments ?? []);
        if (! in_array(strtolower((string) session()->get('role')), $roles, true)) {
            return ($request->isAJAX() || preg_match('~(?:^|/)api(?:/|$)~', $request->getUri()->getPath()) === 1)
                ? service('response')->setStatusCode(403)->setJSON(['message' => 'You do not have access to this resource.'])
                : redirect()->to('/login')->with('error', 'You do not have access to that page.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
