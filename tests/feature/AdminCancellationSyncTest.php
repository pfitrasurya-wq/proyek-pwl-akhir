<?php

use App\Models\ReservationModel;
use App\Models\RoomModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pengujian sinkronisasi alur "Ajukan Batal" dari pelanggan ke admin:
 * - Proteksi AdminFilter pada endpoint approve/reject
 * - Pengajuan user muncul di dashboard & daftar reservasi admin
 * - Admin menyetujui pembatalan -> status Dibatalkan, refund/catatan tersimpan, jadwal ruangan kembali tersedia
 * - Admin menolak pembatalan -> status tetap Dibooking, jadwal tetap terkunci, user melihat catatan penolakan
 * - Validasi input admin (penyebab invalid, refund > total harga, reservasi bukan Dibooking)
 *
 * @internal
 */
final class AdminCancellationSyncTest extends CIUnitTestCase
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

    private function withCsrf(array $data = []): array
    {
        $tokenName = csrf_token();
        $tokenHash = csrf_hash();

        $_COOKIE[config('Security')->cookieName] = $tokenHash;

        return array_merge($data, [
            $tokenName => $tokenHash,
        ]);
    }

    private function buatUser(string $nama, string $email, string $role = 'pelanggan'): array
    {
        $model = new UserModel();
        $id    = $model->insert([
            'nama'     => $nama,
            'email'    => $email,
            'no_hp'    => '081234567890',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => $role,
            'status'   => 'aktif',
        ]);

        return $model->find($id);
    }

    private function buatRuangan(string $nama = 'Studio Suara', float $harga = 150000): array
    {
        $model = new RoomModel();
        $id    = $model->insert([
            'nama_ruangan'  => $nama,
            'jenis'         => 'Podcast Room',
            'kapasitas'     => 6,
            'harga_per_jam' => $harga,
            'deskripsi'     => 'Ruangan rekaman podcast',
            'status'        => 'aktif',
        ]);

        return $model->find($id);
    }

    private function buatReservasi(array $overrides = []): array
    {
        $model = new ReservationModel();
        $id    = $model->insert(array_merge([
            'kode'         => 'RSV-' . date('Ymd') . '-' . random_int(100, 999),
            'user_id'      => 1,
            'room_id'      => 1,
            'tanggal'      => date('Y-m-d', strtotime('+3 days')),
            'jam_mulai'    => '10:00:00',
            'jam_selesai'  => '12:00:00',
            'total_harga'  => 300000,
            'opsi_bayar'   => 'dp',
            'metode_bayar' => 'di_tempat',
            'dp_nominal'   => 90000,
            'keperluan'    => 'Rekaman Podcast',
            'status'       => 'terbooking',
            'status_bayar' => 'dp_dibayar',
        ], $overrides), true);

        return $model->find($id);
    }

    private function sessionFor(array $user): array
    {
        return [
            'user_id'      => $user['id'],
            'nama'         => $user['nama'],
            'email'        => $user['email'],
            'role'         => $user['role'],
            'is_logged_in' => true,
        ];
    }

    public function testProteksiAdminFilterPadaAksiPembatalan(): void
    {
        $rina = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room = $this->buatRuangan();
        $res  = $this->buatReservasi([
            'user_id' => $rina['id'],
            'room_id' => $room['id'],
        ]);

        // Guest ditolak
        $this->post('/admin/reservations/' . $res['id'] . '/cancel/approve', $this->withCsrf([
            'pembatalan_oleh' => 'pelanggan',
        ]))->assertRedirectTo('/login');
        $this->post('/admin/reservations/' . $res['id'] . '/cancel/reject', $this->withCsrf())
            ->assertRedirectTo('/login');

        // Pelanggan biasa ditolak
        $this->withSession($this->sessionFor($rina))
            ->post('/admin/reservations/' . $res['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'pelanggan',
            ]))->assertRedirectTo('/dashboard');
        $this->withSession($this->sessionFor($rina))
            ->post('/admin/reservations/' . $res['id'] . '/cancel/reject', $this->withCsrf())
            ->assertRedirectTo('/dashboard');

        $this->assertSame('terbooking', (new ReservationModel())->find($res['id'])['status']);
    }

    public function testSinkronisasiUserAjukanBatalDanAdminMenyetujuiMembukaJadwal(): void
    {
        $admin   = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina    = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room    = $this->buatRuangan('Studio Suara', 150000);
        $tanggal = date('Y-m-d', strtotime('+3 days'));

        $res = $this->buatReservasi([
            'kode'        => 'RSV-20261224-001',
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $tanggal,
            'jam_mulai'   => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        // 1. User mengajukan pembatalan
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $res['id'] . '/cancel', $this->withCsrf([
                'cancellation_reason_choice' => 'Kegiatan dibatalkan',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $res['id']);

        // 2. Admin melihat notifikasi di Dashboard & filter pengajuan=batal di Data Reservasi
        $dash = $this->withSession($this->sessionFor($admin))->get('/admin/dashboard');
        $dash->assertStatus(200);
        $this->assertStringContainsString('pengajuan pembatalan reservasi yang menunggu tinjauan admin', $dash->getBody());

        $list = $this->withSession($this->sessionFor($admin))->get('/admin/reservations?pengajuan=batal');
        $list->assertStatus(200);
        $this->assertStringContainsString('RSV-20261224-001', $list->getBody());
        $this->assertStringContainsString('Pengajuan Batal', $list->getBody());
        $this->assertStringContainsString('Tinjau Batal', $list->getBody());
        $this->assertStringContainsString('Kegiatan dibatalkan', $list->getBody());

        // 3. Selama belum disetujui, jadwal masih terkunci
        $lockedBefore = $this->withSession($this->sessionFor($rina))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/availability/slots?room_id=' . $room['id'] . '&tanggal=' . $tanggal);
        $lockedBeforeJson = json_decode($lockedBefore->getJSON(), true);
        $this->assertCount(1, $lockedBeforeJson['slots']);

        // 4. Admin membuka halaman detail dan melihat alasan pelanggan
        $detail = $this->withSession($this->sessionFor($admin))->get('/admin/reservations/' . $res['id']);
        $detail->assertStatus(200);
        $this->assertStringContainsString('Pengajuan Pembatalan dari Pelanggan (Menunggu Tinjauan)', $detail->getBody());
        $this->assertStringContainsString('Kegiatan dibatalkan', $detail->getBody());

        // 5. Admin menyetujui pembatalan (pihak kolektif -> refund 90.000)
        $approve = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $res['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'kolektif',
                'refund_nominal'  => '90000',
                'catatan_admin'   => 'Refund manual via transfer',
            ]));
        $approve->assertRedirectTo('/admin/reservations/' . $res['id']);

        $updated = (new ReservationModel())->find($res['id']);
        $this->assertSame('dibatalkan', $updated['status']);
        $this->assertNull($updated['pengajuan']);
        $this->assertSame('approved', $updated['cancellation_status']);
        $this->assertSame('kolektif', $updated['pembatalan_oleh']);
        $this->assertSame(90000.0, (float) $updated['refund_nominal']);
        $this->assertSame('Refund manual via transfer', $updated['catatan_admin']);

        // 6. Jadwal ruangan kembali kosong/tersedia
        $slotsAfter = $this->withSession($this->sessionFor($rina))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/availability/slots?room_id=' . $room['id'] . '&tanggal=' . $tanggal);
        $slotsAfterJson = json_decode($slotsAfter->getJSON(), true);
        $this->assertSame([], $slotsAfterJson['slots']);

        $checkAfter = $this->withSession($this->sessionFor($rina))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->post('/availability/check', $this->withCsrf([
                'room_id'     => $room['id'],
                'tanggal'     => $tanggal,
                'jam_mulai'   => '10:00',
                'jam_selesai' => '12:00',
            ]));
        $checkAfterJson = json_decode($checkAfter->getJSON(), true);
        $this->assertTrue($checkAfterJson['available']);

        // 7. Riwayat user tersinkronisasi: status Dibatalkan, tidak ada Ajukan Batal, tampil refund & catatan
        $userHistory = $this->withSession($this->sessionFor($rina))->get('/reservations?selected=' . $res['id']);
        $userHistory->assertStatus(200);
        $userBody = $userHistory->getBody();
        $this->assertStringContainsString('Dibatalkan', $userBody);
        $this->assertStringContainsString('Disetujui admin', $userBody);
        $this->assertStringContainsString('Rp 90.000', $userBody);
        $this->assertStringContainsString('Refund manual via transfer', $userBody);

        $tbodyStart = strpos($userBody, '<tbody>');
        $tbodyEnd   = strpos($userBody, '</tbody>');
        $tbody      = ($tbodyStart !== false && $tbodyEnd !== false)
            ? substr($userBody, $tbodyStart, $tbodyEnd - $tbodyStart)
            : '';
        $this->assertSame(0, substr_count($tbody, 'data-cancel-open'));
    }

    public function testSinkronisasiUserAjukanBatalDanAdminMenolakMenjagaJadwalTerkunci(): void
    {
        $admin   = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina    = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room    = $this->buatRuangan('Studio Suara', 150000);
        $tanggal = date('Y-m-d', strtotime('+3 days'));

        $res = $this->buatReservasi([
            'kode'        => 'RSV-20261224-002',
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $tanggal,
            'jam_mulai'   => '14:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        // 1. User mengajukan pembatalan
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $res['id'] . '/cancel', $this->withCsrf([
                'cancellation_reason_choice' => 'Perubahan jadwal',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $res['id']);

        // 2. Admin menolak pengajuan
        $reject = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $res['id'] . '/cancel/reject', $this->withCsrf([
                'catatan_admin' => 'Permintaan melewati batas waktu',
            ]));
        $reject->assertRedirectTo('/admin/reservations/' . $res['id']);

        $updated = (new ReservationModel())->find($res['id']);
        $this->assertSame('terbooking', $updated['status']);
        $this->assertNull($updated['pengajuan']);
        $this->assertSame('rejected', $updated['cancellation_status']);
        $this->assertSame('Permintaan melewati batas waktu', $updated['catatan_admin']);

        // 3. Jadwal tetap terkunci
        $bookedSlots = (new ReservationModel())->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal);
        $this->assertCount(1, $bookedSlots);
        $this->assertSame('14:00–16:00', $bookedSlots[0]['jam']);

        // 4. Riwayat user menampilkan status Dibooking, catatan penolakan, dan tidak lagi "sedang ditinjau"
        $userHistory = $this->withSession($this->sessionFor($rina))->get('/reservations?selected=' . $res['id']);
        $userHistory->assertStatus(200);
        $userBody = $userHistory->getBody();
        $this->assertStringContainsString('Pengajuan ditolak', $userBody);
        $this->assertStringContainsString('Pengajuan sebelumnya ditolak admin', $userBody);
        $this->assertStringContainsString('Permintaan melewati batas waktu', $userBody);
        $this->assertStringNotContainsString('Pembatalan<br>sedang ditinjau', $userBody);
    }

    public function testValidasiPembatalanAdmin(): void
    {
        $admin = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina  = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room  = $this->buatRuangan();

        $rActive = $this->buatReservasi([
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'total_harga' => 300000,
            'status'      => 'terbooking',
        ]);
        $rSelesai = $this->buatReservasi([
            'user_id' => $rina['id'],
            'room_id' => $room['id'],
            'status'  => 'selesai',
        ]);

        // Penyebab pembatalan tidak valid
        $invalidCause = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rActive['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'tidak_valid',
                'refund_nominal'  => '0',
            ]));
        $invalidCause->assertRedirectTo('/admin/reservations/' . $rActive['id'] . '#pembatalan-reservasi');
        $invalidCause->assertSessionHas('error', 'Pilih penyebab pembatalan.');

        // Refund melebihi total harga
        $invalidRefund = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rActive['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'kolektif',
                'refund_nominal'  => '500000',
            ]));
        $invalidRefund->assertRedirectTo('/admin/reservations/' . $rActive['id'] . '#pembatalan-reservasi');
        $invalidRefund->assertSessionHas('error', 'Nominal refund tidak valid atau melebihi total harga reservasi.');

        // Reservasi selesai tidak dapat dibatalkan
        $finished = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rSelesai['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'pelanggan',
                'refund_nominal'  => '0',
            ]));
        $finished->assertRedirectTo('/admin/reservations/' . $rSelesai['id']);
        $finished->assertSessionHas('error', 'Hanya reservasi berstatus Dibooking yang dapat dibatalkan.');

        $this->assertSame('terbooking', (new ReservationModel())->find($rActive['id'])['status']);
        $this->assertSame('selesai', (new ReservationModel())->find($rSelesai['id'])['status']);
    }
}
