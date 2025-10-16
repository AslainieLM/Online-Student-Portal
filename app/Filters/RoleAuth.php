<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = \Config\Services::session();
        
        // Check if user is logged in
        if ($session->get('isLoggedIn') !== true) {
            $session->setFlashdata('error', 'Please login to access this page.');
            return redirect()->to(base_url('login'));
        }
        
        $userRole = $session->get('role');
        
        // Get the current URI segment
        $uri = service('uri');
        $segment1 = $uri->getSegment(1); // First segment of the URL
        
        // Role-based access control
        if ($userRole === 'admin') {
            // Admins can access admin routes and announcements
            if ($segment1 === 'admin' || $segment1 === 'announcements') {
                return null; // Allow access
            }
        } elseif ($userRole === 'teacher') {
            // Teachers can access teacher routes and announcements
            if ($segment1 === 'teacher' || $segment1 === 'announcements') {
                return null; // Allow access
            }
        } elseif ($userRole === 'student') {
            // Students can access student routes and announcements
            if ($segment1 === 'student' || $segment1 === 'announcements') {
                return null; // Allow access
            }
        }
        
        // If we reach here, access is denied
        $session->setFlashdata('error', 'Access Denied: Insufficient Permissions');
        return redirect()->to(base_url('announcements'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after
        return $response;
    }
}
