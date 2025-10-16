<?php

namespace App\Controllers;

class Auth extends BaseController
{
    protected $session;
    protected $validation;
    protected $db;

    public function __construct()
    {
        $this->session = \Config\Services::session();
        $this->validation = \Config\Services::validation();
        $this->db = \Config\Database::connect();
    }

    public function register()
    {
        if ($this->session->get('isLoggedIn') === true) {
            // Redirect to role-specific dashboard if already logged in
            $userRole = $this->session->get('role');
            switch ($userRole) {
                case 'admin':
                    return redirect()->to(base_url('admin/dashboard'));
                case 'teacher':
                    return redirect()->to(base_url('teacher/dashboard'));
                case 'student':
                    return redirect()->to(base_url('announcements'));
                default:
                    return redirect()->to(base_url('announcements'));
            }
        }

        if ($this->request->getMethod() === 'POST') {
            
            $rules = [
                'name'             => 'required|min_length[3]|max_length[100]',
                'email'            => 'required|valid_email|is_unique[users.email]',
                'password'         => 'required|min_length[6]',
                'password_confirm' => 'required|matches[password]'
            ];

            $messages = [
                'name' => [
                    'required'   => 'Name is required.',
                    'min_length' => 'Name must be at least 3 characters long.',
                    'max_length' => 'Name cannot exceed 100 characters.'
                ],
                'email' => [
                    'required'    => 'Email is required.',
                    'valid_email' => 'Please enter a valid email address.',
                    'is_unique'   => 'This email is already registered.'
                ],
                'password' => [
                    'required'   => 'Password is required.',
                    'min_length' => 'Password must be at least 6 characters long.'
                ],
                'password_confirm' => [
                    'required' => 'Password confirmation is required.',
                    'matches'  => 'Password confirmation does not match.'
                ]
            ];

            if ($this->validate($rules, $messages)) {
                
                $hashedPassword = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);
                
                $userData = [
                    'name'       => $this->request->getPost('name'),
                    'email'      => $this->request->getPost('email'),
                    'password'   => $hashedPassword,
                    'role'       => 'student',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                $builder = $this->db->table('users');
                
                if ($builder->insert($userData)) {
                    $this->session->setFlashdata('success', 'Registration successful! Please login with your credentials.');
                    return redirect()->to(base_url('login'));
                } else {
                    $this->session->setFlashdata('error', 'Registration failed. Please try again.');
                }
            } else {
                $this->session->setFlashdata('errors', $this->validation->getErrors());
            }
        }

        return view('auth/register');
    }

    public function login()
    {
        if ($this->session->get('isLoggedIn') === true) {
            // Redirect to role-specific dashboard if already logged in
            $userRole = $this->session->get('role');
            switch ($userRole) {
                case 'admin':
                    return redirect()->to(base_url('admin/dashboard'));
                case 'teacher':
                    return redirect()->to(base_url('teacher/dashboard'));
                case 'student':
                    return redirect()->to(base_url('announcements'));
                default:
                    return redirect()->to(base_url('announcements'));
            }
        }

        if ($this->request->getMethod() === 'POST') {
            
            $rules = [
                'email'    => 'required|valid_email',
                'password' => 'required'
            ];

            $messages = [
                'email' => [
                    'required'    => 'Email is required.',
                    'valid_email' => 'Please enter a valid email address.'
                ],
                'password' => [
                    'required' => 'Password is required.'
                ]
            ];

            if ($this->validate($rules, $messages)) {
                $email = $this->request->getPost('email');
                $password = $this->request->getPost('password');

                $builder = $this->db->table('users');
                $user = $builder->where('email', $email)->get()->getRowArray();

                if ($user && password_verify($password, $user['password'])) {
                    
                    $sessionData = [
                        'userID'     => $user['id'],
                        'name'       => $user['name'],
                        'email'      => $user['email'],
                        'role'       => $user['role'],
                        'isLoggedIn' => true
                    ];

                    $this->session->set($sessionData);
                    
                    $this->session->setFlashdata('success', 'Welcome back, ' . $user['name'] . '!');
                    
                    // Role-based redirection
                    switch ($user['role']) {
                        case 'admin':
                            return redirect()->to(base_url('admin/dashboard'));
                        case 'teacher':
                            return redirect()->to(base_url('teacher/dashboard'));
                        case 'student':
                            return redirect()->to(base_url('announcements'));
                        default:
                            return redirect()->to(base_url('dashboard'));
                    }
                    
                } else {
                    $this->session->setFlashdata('error', 'Invalid email or password.');
                }
            } else {
                $this->session->setFlashdata('errors', $this->validation->getErrors());
            }
        }

        return view('auth/login');
    }

    public function logout()
    {
        $this->session->setFlashdata('success', 'You have been logged out successfully.');
        $this->session->destroy();
        return redirect()->to(base_url('login'));
    }

    public function dashboard()
    {
        if ($this->session->get('isLoggedIn') !== true) {
            $this->session->setFlashdata('error', 'Please login to access the dashboard.');
            return redirect()->to(base_url('login'));
        }

        $userRole = $this->session->get('role');
        
        $baseData = [
            'user' => [
                'userID' => $this->session->get('userID'),
                'name'   => $this->session->get('name'),
                'email'  => $this->session->get('email'),
                'role'   => $this->session->get('role')
            ]
        ];

        switch ($userRole) {
            case 'admin':
                $totalUsers = $this->db->table('users')->countAll();
                $totalAdmins = $this->db->table('users')->where('role', 'admin')->countAllResults();
                $totalTeachers = $this->db->table('users')->where('role', 'teacher')->countAllResults();
                $totalStudents = $this->db->table('users')->where('role', 'student')->countAllResults();
                $recentUsers = $this->db->table('users')->orderBy('created_at', 'DESC')->limit(5)->get()->getResultArray();

                $dashboardData = array_merge($baseData, [
                    'title' => 'Admin Dashboard - MARUHOM LMS',
                    'totalUsers' => $totalUsers,
                    'totalAdmins' => $totalAdmins,
                    'totalTeachers' => $totalTeachers,
                    'totalStudents' => $totalStudents,
                    'recentUsers' => $recentUsers
                ]);
                return view('auth/dashboard', $dashboardData);
                
            case 'teacher':
                $dashboardData = array_merge($baseData, [
                    'title' => 'Teacher Dashboard - MARUHOM LMS',
                    'totalCourses' => 0,
                    'totalStudents' => 0
                ]);
                return view('auth/dashboard', $dashboardData);
                
            case 'student':
                $dashboardData = array_merge($baseData, [
                    'title' => 'Student Dashboard - MARUHOM LMS',
                    'enrolledCourses' => 0,
                    'completedAssignments' => 0,
                    'pendingAssignments' => 0
                ]);
                return view('auth/dashboard', $dashboardData);
                
            default:
                return view('auth/dashboard', $baseData);
        }
    }
}