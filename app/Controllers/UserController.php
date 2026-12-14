<?php
class UserController extends Controller
{
    private function persist(?int $id, array $data, string $fallback, bool $delete = false): void
    {
        try {
            UserPhotos::save($id, $data, $delete);
        } catch (Throwable $e) {
            $message = 'บันทึกข้อมูลผู้ใช้ไม่สำเร็จ กรุณาลองอีกครั้ง';
            if ($e instanceof DomainException || get_class($e) === RuntimeException::class) $message = $e->getMessage();
            else error_log('User save failed: ' . $e->getCode());
            Session::flash('error', $message);
            $this->redirect($fallback);
        }
    }

    public function savePhotos(): void
    {
        $this->persist((int)$this->currentUser()['svp_user_id'], [], '/profile');
        Session::flash('success', 'บันทึกรูปภาพเรียบร้อยแล้ว');
        $this->redirect('/profile');
    }

    public function photo(string $id, string $slot): void
    {
        $user = (new User())->findById((int)$id);
        if (!$user || !in_array($slot, ['1','2','3'], true)
            || !UserPhotos::canView($this->currentUser(), $user, (int)$slot)
            || !($path = FileUploader::resolveImage(UserPhotos::FOLDER, $user["photo_$slot"]))) {
            http_response_code(404);
            return;
        }
        session_write_close();
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . FileUploader::imageInfo($path)['mime']);
        readfile($path);
    }

    public function profile(): void
    {
        $id = (int)$this->currentUser()['svp_user_id'];
        $profile = (new User())->profile($id);
        if (!$profile) {
            Session::remove('user');
            $this->redirect('/login');
            return;
        }
        $devices = (new Device())->activeForUser($id);
        $today = Portal::today();
        $maintenance = $devices ? (new ProfileMaintenance())->forUser($id, $today) : [];
        $this->view('users/profile', compact('profile', 'devices', 'maintenance', 'today'));
    }

    public function index(): void
    {
        $perPage = 10;
        $page = max(1, (int) $this->input('page', 1));
        $sort = $this->input('sort', 'svp_user_id');
        $dir  = $this->input('dir', 'asc');
        $search = trim($this->input('search', ''));

        $this->view('users/index', $this->buildUserListData($page, $perPage, $sort, $dir, $search));
    }

    /** Endpoint สำหรับ AJAX — คืนแค่ HTML fragment ของตาราง ไม่ใช่หน้าเต็ม */
    public function search(): void
    {
        $perPage = 10;
        $page = max(1, (int) $this->input('page', 1));
        $sort = $this->input('sort', 'svp_user_id');
        $dir  = $this->input('dir', 'asc');
        $search = trim($this->input('search', ''));

        $data = $this->buildUserListData($page, $perPage, $sort, $dir, $search);
        extract($data);

        // เรนเดอร์แค่ partial ตรงๆ ไม่ผ่าน layout
        require BASE_PATH . '/app/Views/users/_table.php';

        // แนบ total count ไว้ใน HTML comment ให้ JS ฝั่ง client อ่านไปอัปเดตหัวข้อได้
        echo '<!-- data-total-count="' . $totalUsers . '" -->';
    }

    private function buildUserListData(int $page, int $perPage, string $sort, string $dir, string $search): array
    {
        $userModel = new User();
        $totalUsers = $userModel->countAll($search);
        $totalPages = max(1, (int) ceil($totalUsers / $perPage));
        $page = min($page, $totalPages);

        $users = $userModel->paginateWithRelations($page, $perPage, $sort, $dir, $search);

        return [
            'users'       => $users,
            'totalUsers'  => $totalUsers,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'totalPages'  => $totalPages,
            'sort'        => $sort,
            'dir'         => $dir,
            'search'      => $search,
            'currentUser' => $this->currentUser(),
        ];
    }

    public function create(): void
    {
        $this->view('users/form', [
            'user' => null,
            'positions' => (new Position())->all(),
            'departments' => (new Department())->all(),
        ]);
    }

    public function store(): void
    {
        $errors = $this->validate();
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect('/users/create');
        }

        $this->persist(null, [
            'username'          => $this->input('username'),
            'password'          => password_hash($this->input('password'), PASSWORD_BCRYPT),
            'first_name'        => $this->input('first_name'),
            'last_name'         => $this->input('last_name'),
            'email'             => $this->input('email'),
            'svp_position_id'   => $this->input('svp_position_id') ?: null,
            'svp_department_id' => $this->input('svp_department_id') ?: null,
            'user_role'         => $this->input('user_role', 'user'),
            'is_active'         => 1,
        ], '/users/create');

        Session::flash('success', 'เพิ่มผู้ใช้เรียบร้อยแล้ว');
        $this->redirect('/users');
    }

    public function edit(string $id): void
    {
        $user = (new User())->findById((int) $id);
        if (!$user) {
            Session::flash('error', 'ไม่พบผู้ใช้ที่ต้องการแก้ไข');
            $this->redirect('/users');
        }

        $this->view('users/form', [
            'user' => $user,
            'positions' => (new Position())->all(),
            'departments' => (new Department())->all(),
        ]);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        if (!(new User())->findById($id)) {
            Session::flash('error', 'ไม่พบผู้ใช้ที่ต้องการแก้ไข');
            $this->redirect('/users');
        }
        $errors = $this->validate(isUpdate: true, id: $id);
        if ($id === (int)$this->currentUser()['svp_user_id'] && ($this->input('user_role') !== 'admin' || !$this->input('is_active'))) {
            $errors[] = 'ไม่สามารถลดสิทธิ์หรือปิดใช้งานบัญชีผู้ดูแลที่กำลังใช้งานได้';
        }
        if ($errors) {
            Session::flash('errors', implode(' / ', $errors));
            $this->redirect("/users/{$id}/edit");
        }

        $data = [
            'username'          => $this->input('username'),
            'first_name'        => $this->input('first_name'),
            'last_name'         => $this->input('last_name'),
            'email'             => $this->input('email'),
            'svp_position_id'   => $this->input('svp_position_id') ?: null,
            'svp_department_id' => $this->input('svp_department_id') ?: null,
            'user_role'         => $this->input('user_role', 'user'),
            'is_active'         => $this->input('is_active') ? 1 : 0,
        ];

        $newPassword = $this->input('password');
        if ($newPassword) $data['password'] = password_hash($newPassword, PASSWORD_BCRYPT);

        $this->persist($id, $data, "/users/{$id}/edit");

        Session::flash('success', 'บันทึกการแก้ไขเรียบร้อยแล้ว');
        $this->redirect('/users');
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        $currentUser = $this->currentUser();

        if ($currentUser['svp_user_id'] == $id) {
            Session::flash('error', 'ไม่สามารถลบบัญชีของตัวเองได้');
            $this->redirect('/users');
        }

        $this->persist($id, [], '/users', true);
        Session::flash('success', 'ลบผู้ใช้เรียบร้อยแล้ว');
        $this->redirect('/users');
    }

    private function validate(bool $isUpdate = false, ?int $id = null): array
    {
        $errors = [];
        if (!$this->input('username')) $errors[] = 'กรุณากรอกชื่อผู้ใช้';
        if ($this->input('username')) {
            $existing = (new User())->findByUsername($this->input('username'));
            if ($existing && (int) $existing['svp_user_id'] !== $id) $errors[] = 'ชื่อผู้ใช้นี้ถูกใช้งานแล้ว';
        }
        if (!$this->input('first_name')) $errors[] = 'กรุณากรอกชื่อ';
        if (!$this->input('last_name')) $errors[] = 'กรุณากรอกนามสกุล';

        $email = $this->input('email');
        if (!in_array($this->input('user_role', 'user'), ['admin', 'manager', 'user'], true)) $errors[] = 'สิทธิ์ผู้ใช้ไม่ถูกต้อง';
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'กรุณากรอกอีเมลให้ถูกต้อง';
        if (!$isUpdate && !$this->input('password')) $errors[] = 'กรุณากรอกรหัสผ่าน';

        return $errors;
    }
}
