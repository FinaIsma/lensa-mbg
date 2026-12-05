<?php

namespace Tests\Unit\Auth;

use App\Http\Middleware\RoleMiddleware;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    public function test_unauthenticated_request_redirects_to_login(): void
    {
        $middleware = new RoleMiddleware;
        $request = Request::create('/admin/dashboard', 'GET');

        $response = $middleware->handle($request, fn () => new Response('OK', 200), 'admin');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
    }

    public function test_admin_is_allowed_on_admin_route_and_redirected_on_staff_route(): void
    {
        $middleware = new RoleMiddleware;
        $admin = new User(['role' => 'admin', 'status' => 'aktif']);

        $allowedReq = Request::create('/admin/dashboard', 'GET');
        $allowedReq->setUserResolver(fn (?string $guard = null) => $guard === 'staff' ? null : $admin);

        $okRes = $middleware->handle($allowedReq, fn () => new Response('OK', 200), 'admin');
        $this->assertSame(200, $okRes->getStatusCode());
        $this->assertSame('OK', $okRes->getContent());

        $deniedReq = Request::create('/staff/dashboard', 'GET');
        $deniedReq->setUserResolver(fn (?string $guard = null) => $guard === 'staff' ? null : $admin);

        $redirectRes = $middleware->handle($deniedReq, fn () => new Response('OK', 200), 'staff');
        $this->assertSame(302, $redirectRes->getStatusCode());
        $this->assertSame(route('admin.dashboard'), $redirectRes->headers->get('Location'));
    }

    public function test_staff_is_allowed_on_staff_route_and_redirected_on_admin_route(): void
    {
        $middleware = new RoleMiddleware;
        $staff = new Staff(['nama' => 'Staff A', 'status' => 'aktif']);

        $allowedReq = Request::create('/staff/dashboard', 'GET');
        $allowedReq->setUserResolver(fn (?string $guard = null) => $guard === 'staff' ? $staff : null);

        $okRes = $middleware->handle($allowedReq, fn () => new Response('OK', 200), 'staff');
        $this->assertSame(200, $okRes->getStatusCode());

        $deniedReq = Request::create('/admin/dashboard', 'GET');
        $deniedReq->setUserResolver(fn (?string $guard = null) => $guard === 'staff' ? $staff : null);

        $redirectRes = $middleware->handle($deniedReq, fn () => new Response('OK', 200), 'admin');
        $this->assertSame(302, $redirectRes->getStatusCode());
        $this->assertSame(route('staff.dashboard'), $redirectRes->headers->get('Location'));
    }

    public function test_comma_separated_roles_parameter_allows_matching_role(): void
    {
        $middleware = new RoleMiddleware;
        $admin = new User(['role' => 'admin', 'status' => 'aktif']);

        $req = Request::create('/shared', 'GET');
        $req->setUserResolver(fn (?string $guard = null) => $guard === 'staff' ? null : $admin);

        $res = $middleware->handle($req, fn () => new Response('SHARED', 200), 'staff, admin');
        $this->assertSame(200, $res->getStatusCode());
        $this->assertSame('SHARED', $res->getContent());
    }
}
