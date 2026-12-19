<?php

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pengujian fitur registrasi, login, pengelolaan session, filter role, dan logout.
 *
 * @internal
 */
final class AuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    /**
     * Helper untuk menyertakan token CSRF pada request POST selama pengujian.
     */
    private function withCsrf(array $data = []): array
    {
        $tokenName = csrf_token();
        $tokenHash = csrf_hash();

        $_COOKIE[config('Security')->cookieName] = $tokenHash;

        return array_merge($data, [
            $tokenName => $tokenHash,
        ]);
    }

    public function testRegisterPelangganBerhasilDanRoleOtomatisPelanggan(): void
    {
        $result = $this->post('/register', $this->withCsrf([
            'nama'                => 'Rina Kusuma',
            'email'               => 'Rina@Email.com',
            'no_hp'               => '081234567890',
            'password'            => 'rahasia123',
            'konfirmasi_password' => 'rahasia123',
            'role'                => 'admin', // Percobaan manipulasi role dari form
        ]));

        $result->assertRedirectTo('/login');
        $result->assertSessionHas('success', 'Registrasi berhasil! Silakan login menggunakan akun Anda.');

        $userModel = new UserModel();
        $user      = $userModel->findByEmail('rina@email.com');

        $this->assertNotNull($user);
        $this->assertSame('Rina Kusuma', $user['nama']);
        $this->assertSame('081234567890', $user['no_hp']);
        $this->assertSame('pelanggan', $user['role']);
        $this->assertSame('aktif', $user['status']);
        $this->assertNotEmpty($user['created_at']);
        $this->assertNotSame('rahasia123', $user['password']);
        $this->assertTrue(password_verify('rahasia123', $user['password']));
    }

    public function testRegisterGagalValidasiInputDanEmailDuplikat(): void
    {
        $userModel = new UserModel();
        $userModel->insert([
            'nama'     => 'Budi',
            'email'    => 'budi@email.com',
            'no_hp'    => '081298765432',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'aktif',
        ]);

        // Uji input tidak valid dan email sudah terdaftar
        $result = $this->post('/register', $this->withCsrf([
            'nama'                => 'AB',
            'email'               => 'budi@email.com',
            'no_hp'               => 'abc123',
            'password'            => '12345',
            'konfirmasi_password' => 'berbeda123',
        ]));

        $result->assertRedirect();
        $errors = session()->getFlashdata('errors');

        $this->assertIsArray($errors);
        $this->assertArrayHasKey('nama', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('no_hp', $errors);
        $this->assertArrayHasKey('password', $errors);
        $this->assertArrayHasKey('konfirmasi_password', $errors);
    }

    public function testLoginPelangganDanAdminBerhasilSimpanSessionTanpaPassword(): void
    {
        $userModel = new UserModel();
        $userModel->insert([
            'nama'     => 'Sari Admin',
            'email'    => 'admin@kolektif.com',
            'no_hp'    => '081200000001',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role'     => 'admin',
            'status'   => 'aktif',
        ]);
        $userModel->insert([
            'nama'     => 'Rina Pelanggan',
            'email'    => 'rina@email.com',
            'no_hp'    => '081234567890',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'aktif',
        ]);

        // 1. Uji login pelanggan
        $pelangganResult = $this->post('/login', $this->withCsrf([
            'email'    => 'rina@email.com',
            'password' => 'password123',
        ]));

        $pelangganResult->assertRedirectTo('/dashboard');
        $this->assertTrue(session()->get('is_logged_in'));
        $this->assertSame('pelanggan', session()->get('role'));
        $this->assertSame('Rina Pelanggan', session()->get('nama'));
        $this->assertSame('rina@email.com', session()->get('email'));
        $this->assertNotEmpty(session()->get('user_id'));
        $this->assertNull(session()->get('password'));

        // Reset session sebelum uji login admin
        $_SESSION = [];

        // 2. Uji login admin
        $adminResult = $this->post('/login', $this->withCsrf([
            'email'    => 'admin@kolektif.com',
            'password' => 'admin123',
        ]));

        $adminResult->assertRedirectTo('/admin/dashboard');
        $this->assertTrue(session()->get('is_logged_in'));
        $this->assertSame('admin', session()->get('role'));
        $this->assertNull(session()->get('password'));
    }

    public function testLoginGagalEmailTidakTerdaftarPasswordSalahDanAkunNonaktif(): void
    {
        $userModel = new UserModel();
        $userModel->insert([
            'nama'     => 'Pengguna Aktif',
            'email'    => 'aktif@email.com',
            'no_hp'    => '081211112222',
            'password' => password_hash('rahasia123', PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'aktif',
        ]);
        $userModel->insert([
            'nama'     => 'Pengguna Nonaktif',
            'email'    => 'nonaktif@email.com',
            'no_hp'    => '081233334444',
            'password' => password_hash('rahasia123', PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'nonaktif',
        ]);

        // Email tidak terdaftar
        $res1 = $this->post('/login', $this->withCsrf([
            'email'    => 'tidakada@email.com',
            'password' => 'rahasia123',
        ]));
        $res1->assertRedirect();
        $res1->assertSessionHas('error', 'Email atau password salah.');
        $this->assertNull(session()->get('is_logged_in'));

        // Password salah
        $res2 = $this->post('/login', $this->withCsrf([
            'email'    => 'aktif@email.com',
            'password' => 'salahpassword',
        ]));
        $res2->assertRedirect();
        $res2->assertSessionHas('error', 'Email atau password salah.');
        $this->assertNull(session()->get('is_logged_in'));

        // Akun nonaktif
        $res3 = $this->post('/login', $this->withCsrf([
            'email'    => 'nonaktif@email.com',
            'password' => 'rahasia123',
        ]));
        $res3->assertRedirect();
        $res3->assertSessionHas('error', 'Akun Anda sedang tidak aktif. Silakan hubungi admin.');
        $this->assertNull(session()->get('is_logged_in'));
    }

    public function testProteksiHalamanDanPembatasanRoleAdmin(): void
    {
        // Belum login akses halaman pelanggan -> diarahkan ke /login
        $guestUserPage = $this->get('/dashboard');
        $guestUserPage->assertRedirectTo('/login');

        // Belum login akses halaman admin -> diarahkan ke /login
        $guestAdminPage = $this->get('/admin/dashboard');
        $guestAdminPage->assertRedirectTo('/login');

        // Login sebagai pelanggan mencoba akses /admin/dashboard -> ditolak
        $pelangganSession = [
            'user_id'      => 2,
            'nama'         => 'Rina',
            'email'        => 'rina@email.com',
            'role'         => 'pelanggan',
            'is_logged_in' => true,
        ];
        $customerAdminPage = $this->withSession($pelangganSession)->get('/admin/dashboard');
        $customerAdminPage->assertRedirectTo('/dashboard');
        $customerAdminPage->assertSessionHas('error', 'Akses ditolak. Halaman ini hanya untuk admin.');

        // Login sebagai admin akses /admin/dashboard -> diizinkan (HTTP 200)
        $adminSession = [
            'user_id'      => 1,
            'nama'         => 'Admin Kolektif',
            'email'        => 'admin@kolektif.com',
            'role'         => 'admin',
            'is_logged_in' => true,
        ];
        $adminPage = $this->withSession($adminSession)->get('/admin/dashboard');
        $adminPage->assertStatus(200);
        $adminPage->assertSee('Dashboard Admin');
    }

    public function testLogoutMenghapusSessionDanMencegahAksesHalamanTerproteksi(): void
    {
        $sessionData = [
            'user_id'      => 2,
            'nama'         => 'Rina',
            'email'        => 'rina@email.com',
            'role'         => 'pelanggan',
            'is_logged_in' => true,
        ];

        $logoutResult = $this->withSession($sessionData)->post('/logout', $this->withCsrf());
        $logoutResult->assertRedirectTo('/login');
        $logoutResult->assertSessionHas('success', 'Anda berhasil logout.');

        $this->assertNull(session()->get('is_logged_in'));
        $this->assertNull(session()->get('user_id'));

        // Setelah logout, akses halaman terproteksi harus kembali diarahkan ke /login
        $afterLogout = $this->withSession()->get('/dashboard');
        $afterLogout->assertRedirectTo('/login');
    }
}
