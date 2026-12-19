<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pengujian filter hak akses (Guest/Auth/Admin), kelola data pengguna oleh admin, dan DatabaseSeeder.
 *
 * @internal
 */
final class AdminUserAndFilterTest extends CIUnitTestCase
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

    private function buatAkun(string $nama, string $email, string $role = 'pelanggan', string $status = 'aktif'): array
    {
        $userModel = new UserModel();
        $id        = $userModel->insert([
            'nama'     => $nama,
            'email'    => $email,
            'no_hp'    => '081234567890',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => $role,
            'status'   => $status,
        ]);

        return $userModel->find($id);
    }

    public function testGuestFilterMengarahkanPenggunaYangSudahLogin(): void
    {
        $pelangganSession = [
            'user_id'      => 10,
            'nama'         => 'Rina',
            'email'        => 'rina@email.com',
            'role'         => 'pelanggan',
            'is_logged_in' => true,
        ];

        $this->withSession($pelangganSession)->get('/login')->assertRedirectTo('/dashboard');
        $this->withSession($pelangganSession)->get('/register')->assertRedirectTo('/dashboard');

        $adminSession = [
            'user_id'      => 1,
            'nama'         => 'Admin Kolektif',
            'email'        => 'admin@kolektif.com',
            'role'         => 'admin',
            'is_logged_in' => true,
        ];

        $this->withSession($adminSession)->get('/login')->assertRedirectTo('/admin/dashboard');
    }

    public function testAdminFilterMelindungiHalamanDanAksiHapusPengguna(): void
    {
        $pelanggan = $this->buatAkun('Rina', 'rina@email.com', 'pelanggan');

        // Guest tidak boleh mengakses halaman daftar pengguna maupun menghapus data
        $this->get('/admin/users')->assertRedirectTo('/login');
        $this->post('/admin/users/delete/' . $pelanggan['id'], $this->withCsrf())
            ->assertRedirectTo('/login');

        // Pelanggan tidak boleh mengakses halaman admin maupun menghapus pengguna lain
        $pelangganSession = [
            'user_id'      => $pelanggan['id'],
            'nama'         => $pelanggan['nama'],
            'email'        => $pelanggan['email'],
            'role'         => 'pelanggan',
            'is_logged_in' => true,
        ];

        $this->withSession($pelangganSession)->get('/admin/users')
            ->assertRedirectTo('/dashboard');
        $this->withSession($pelangganSession)->post('/admin/users/delete/' . $pelanggan['id'], $this->withCsrf())
            ->assertRedirectTo('/dashboard');

        // Pastikan data pelanggan tetap utuh
        $this->assertNotNull((new UserModel())->find($pelanggan['id']));
    }

    public function testAdminMelihatDaftarMencariDanMemfilterPengguna(): void
    {
        $admin = $this->buatAkun('Admin Utama', 'admin@kolektif.com', 'admin');
        $this->buatAkun('Rina Kusuma', 'rina@email.com', 'pelanggan');
        $this->buatAkun('Budi Santoso', 'budi@email.com', 'pelanggan');

        $adminSession = [
            'user_id'      => $admin['id'],
            'nama'         => $admin['nama'],
            'email'        => $admin['email'],
            'role'         => 'admin',
            'is_logged_in' => true,
        ];

        // Lihat seluruh daftar pengguna
        $list = $this->withSession($adminSession)->get('/admin/users');
        $list->assertStatus(200);
        $list->assertSee('Data Pengguna');
        $list->assertSee('Rina Kusuma');
        $list->assertSee('Budi Santoso');
        $list->assertSee('Admin Utama');

        // Cari berdasarkan nama/email
        $search = $this->withSession($adminSession)->get('/admin/users?q=Rina');
        $search->assertStatus(200);
        $search->assertSee('Rina Kusuma');
        $search->assertDontSee('Budi Santoso');

        // Filter berdasarkan role pelanggan
        $filtered = $this->withSession($adminSession)->get('/admin/users?role=pelanggan');
        $filtered->assertStatus(200);
        $filtered->assertSee('Rina Kusuma');
        $filtered->assertSee('Budi Santoso');
        $filtered->assertDontSee('admin@kolektif.com');
    }

    public function testAdminMenghapusAkunPelangganBerhasil(): void
    {
        $admin     = $this->buatAkun('Admin Utama', 'admin@kolektif.com', 'admin');
        $pelanggan = $this->buatAkun('Rina Kusuma', 'rina@email.com', 'pelanggan');

        $adminSession = [
            'user_id'      => $admin['id'],
            'nama'         => $admin['nama'],
            'email'        => $admin['email'],
            'role'         => 'admin',
            'is_logged_in' => true,
        ];

        $result = $this->withSession($adminSession)
            ->post('/admin/users/delete/' . $pelanggan['id'], $this->withCsrf());

        $result->assertRedirectTo('/admin/users');
        $result->assertSessionHas('success', 'Data pengguna berhasil dihapus.');
        $this->assertNull((new UserModel())->find($pelanggan['id']));
    }

    public function testProteksiHapusAkunSendiriAdminLainDanIdTidakDitemukan(): void
    {
        $admin1 = $this->buatAkun('Admin Satu', 'admin1@kolektif.com', 'admin');
        $admin2 = $this->buatAkun('Admin Dua', 'admin2@kolektif.com', 'admin');

        $adminSession = [
            'user_id'      => $admin1['id'],
            'nama'         => $admin1['nama'],
            'email'        => $admin1['email'],
            'role'         => 'admin',
            'is_logged_in' => true,
        ];

        // Tidak boleh menghapus akun sendiri
        $selfDelete = $this->withSession($adminSession)
            ->post('/admin/users/delete/' . $admin1['id'], $this->withCsrf());
        $selfDelete->assertRedirectTo('/admin/users');
        $selfDelete->assertSessionHas('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        $this->assertNotNull((new UserModel())->find($admin1['id']));

        // Tidak boleh menghapus akun admin lain
        $otherAdminDelete = $this->withSession($adminSession)
            ->post('/admin/users/delete/' . $admin2['id'], $this->withCsrf());
        $otherAdminDelete->assertRedirectTo('/admin/users');
        $otherAdminDelete->assertSessionHas('error', 'Akun admin tidak dapat dihapus melalui halaman ini.');
        $this->assertNotNull((new UserModel())->find($admin2['id']));

        // ID tidak ditemukan
        $notFoundDelete = $this->withSession($adminSession)
            ->post('/admin/users/delete/99999', $this->withCsrf());
        $notFoundDelete->assertRedirectTo('/admin/users');
        $notFoundDelete->assertSessionHas('error', 'Data pengguna tidak ditemukan.');
    }

    public function testDatabaseSeederBerhasilDanIdempoten(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $userModel = new UserModel();
        $users     = $userModel->findAll();

        $this->assertCount(2, $users);
        $this->assertNotNull($userModel->findByEmail('admin@kolektif.com'));
        $this->assertNotNull($userModel->findByEmail('rina@email.com'));
    }
}
