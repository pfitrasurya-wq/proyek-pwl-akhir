<?php

use App\Models\ReservationModel;
use App\Models\RoomModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pengujian halaman Riwayat Reservasi user, panel Detail Reservasi Terpilih,
 * dan alur Ajukan Pembatalan (menunggu persetujuan admin).
 *
 * @internal
 */
final class ReservationHistoryAndCancellationTest extends CIUnitTestCase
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

    private function buatUser(string $nama, string $email): array
    {
        $userModel = new UserModel();
        $id        = $userModel->insert([
            'nama'     => $nama,
            'email'    => $email,
            'no_hp'    => '081234567890',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'aktif',
        ]);

        return $userModel->find($id);
    }

    private function buatRuangan(string $nama, string $jenis = 'Podcast Room', float $harga = 150000): array
    {
        $roomModel = new RoomModel();
        $id        = $roomModel->insert([
            'nama_ruangan'  => $nama,
            'jenis'         => $jenis,
            'kapasitas'     => 6,
            'harga_per_jam' => $harga,
            'deskripsi'     => 'Ruangan nyaman',
            'status'        => 'aktif',
        ]);

        return $roomModel->find($id);
    }

    private function buatReservasi(array $overrides = []): array
    {
        $model = new ReservationModel();
        $id    = $model->insert(array_merge([
            'kode'                => 'RSV-' . date('Ymd') . '-' . random_int(100, 999),
            'user_id'             => 1,
            'room_id'             => 1,
            'tanggal'             => date('Y-m-d', strtotime('+2 days')),
            'jam_mulai'           => '10:00:00',
            'jam_selesai'         => '12:00:00',
            'total_harga'         => 300000,
            'opsi_bayar'          => 'dp',
            'metode_bayar'        => 'di_tempat',
            'dp_nominal'          => 90000,
            'keperluan'           => 'Rekaman Podcast Episode 14',
            'status'              => 'terbooking',
            'status_bayar'        => 'dp_dibayar',
            'pengajuan'           => null,
            'cancellation_status' => null,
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

    public function testProteksiAuthPadaEndpointRiwayatDetailDanBatal(): void
    {
        $this->get('/reservations')->assertRedirectTo('/login');
        $this->get('/reservations/1')->assertRedirectTo('/login');
        $this->post('/reservations/1/cancel', $this->withCsrf())->assertRedirectTo('/login');
    }

    public function testHalamanRiwayatMenampilkanTabelDetailDanStatusPembatalanSesuaiPemilik(): void
    {
        $rina  = $this->buatUser('Rina', 'rina@email.com');
        $budi  = $this->buatUser('Budi', 'budi@email.com');
        $room1 = $this->buatRuangan('Studio Suara', 'Podcast Room', 150000);
        $room2 = $this->buatRuangan('Ruang Privat B', 'Private Room', 75000);

        $rPending = $this->buatReservasi([
            'kode'                => 'RSV-20261212-001',
            'user_id'             => $rina['id'],
            'room_id'             => $room1['id'],
            'tanggal'             => '2026-12-25',
            'pengajuan'           => 'batal',
            'cancellation_status' => 'pending',
            'cancellation_reason' => 'Perubahan jadwal',
        ]);
        $rSelesai = $this->buatReservasi([
            'kode'    => 'RSV-20261212-003',
            'user_id' => $rina['id'],
            'room_id' => $room1['id'],
            'tanggal' => '2026-12-20',
            'status'  => 'selesai',
        ]);
        $rActive = $this->buatReservasi([
            'kode'        => 'RSV-20261215-001',
            'user_id'     => $rina['id'],
            'room_id'     => $room2['id'],
            'tanggal'     => '2026-12-28',
            'total_harga' => 150000,
            'dp_nominal'  => 45000,
            'status'      => 'terbooking',
        ]);
        $rBudi = $this->buatReservasi([
            'kode'    => 'RSV-20261299-999',
            'user_id' => $budi['id'],
            'room_id' => $room2['id'],
        ]);

        $response = $this->withSession($this->sessionFor($rina))
            ->get('/reservations?selected=' . $rPending['id']);

        $response->assertStatus(200);
        $body = $response->getBody();

        // Header, info banner, dan reservasi milik Rina tampil
        $this->assertStringContainsString('Riwayat Reservasi Saya (Rina)', $body);
        $this->assertStringContainsString('Pembayaran Reservasi', $body);
        $this->assertStringContainsString('RSV-20261212-001', $body);
        $this->assertStringContainsString('RSV-20261212-003', $body);
        $this->assertStringContainsString('RSV-20261215-001', $body);
        $this->assertStringContainsString('Studio Suara', $body);
        $this->assertStringContainsString('Podcast Room', $body);
        $this->assertStringContainsString('DP 30%: Rp 90.000', $body);
        $this->assertStringContainsString('Sisa: Rp 210.000', $body);
        $this->assertStringContainsString('DP Dibayar (30%)', $body);
        $this->assertStringContainsString('Dibooking', $body);
        $this->assertStringContainsString('Selesai', $body);
        $this->assertStringContainsString('Detail Reservasi Terpilih: <span id="detail-kode">RSV-20261212-001</span>', $body);
        $this->assertStringContainsString('Pembatalan<br>sedang ditinjau', $body);

        // Reservasi milik Budi tidak boleh muncul
        $this->assertStringNotContainsString($rBudi['kode'], $body);

        // Hanya 1 baris (rActive) yang memiliki tombol Ajukan Batal di tabel
        $tbodyStart = strpos($body, '<tbody>');
        $tbodyEnd   = strpos($body, '</tbody>');
        $tbody      = ($tbodyStart !== false && $tbodyEnd !== false)
            ? substr($body, $tbodyStart, $tbodyEnd - $tbodyStart)
            : '';
        $this->assertSame(1, substr_count($tbody, 'data-cancel-open'));
    }

    public function testDetailEndpointJsonDanValidasiKepemilikan(): void
    {
        $rina = $this->buatUser('Rina', 'rina@email.com');
        $budi = $this->buatUser('Budi', 'budi@email.com');
        $room = $this->buatRuangan('Studio Suara');
        $res  = $this->buatReservasi([
            'kode'    => 'RSV-20261225-001',
            'user_id' => $rina['id'],
            'room_id' => $room['id'],
        ]);

        // Pemilik mendapat JSON detail
        $ok = $this->withSession($this->sessionFor($rina))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->get('/reservations/' . $res['id']);
        $ok->assertStatus(200);
        $json = json_decode($ok->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertSame('RSV-20261225-001', $json['reservation']['kode']);
        $this->assertSame('Dibooking', $json['reservation']['status_label']);
        $this->assertSame('DP Dibayar (30%)', $json['reservation']['status_bayar_label']);

        // User lain ditolak 404
        $denied = $this->withSession($this->sessionFor($budi))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->get('/reservations/' . $res['id']);
        $denied->assertStatus(404);
    }

    public function testAjukanPembatalanMenjagaStatusDibookingDanJadwalTetapTerkunci(): void
    {
        $rina    = $this->buatUser('Rina', 'rina@email.com');
        $room    = $this->buatRuangan('Ruang Privat B', 'Private Room', 75000);
        $tanggal = date('Y-m-d', strtotime('+3 days'));

        $r1 = $this->buatReservasi([
            'kode'        => 'RSV-20261225-010',
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $tanggal,
            'jam_mulai'   => '15:00:00',
            'jam_selesai' => '17:00:00',
            'status'      => 'terbooking',
        ]);

        // Submit dengan pilihan "Alasan lain" + teks tambahan
        $submit = $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $r1['id'] . '/cancel', $this->withCsrf([
                'cancellation_reason_choice' => 'Alasan lain',
                'cancellation_reason_other'  => 'Pemateri berhalangan hadir',
            ]));

        $submit->assertRedirectTo('/reservations?selected=' . $r1['id']);

        $model   = new ReservationModel();
        $updated = $model->find($r1['id']);

        // Status utama TETAP terbooking (jadwal tetap terkunci!)
        $this->assertSame('terbooking', $updated['status']);
        $this->assertSame('batal', $updated['pengajuan']);
        $this->assertSame('pending', $updated['cancellation_status']);
        $this->assertSame('Alasan lain: Pemateri berhalangan hadir', $updated['cancellation_reason']);
        $this->assertNotEmpty($updated['cancellation_requested_at']);

        // Pastikan slot tetap terkunci di query daftar slot terpakai
        $bookedSlots = $model->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal);
        $this->assertCount(1, $bookedSlots);
        $this->assertSame('15:00–17:00', $bookedSlots[0]['jam']);

        // Pengajuan ganda harus ditolak
        $duplicate = $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $r1['id'] . '/cancel', $this->withCsrf([
                'cancellation_reason_choice' => 'Perubahan jadwal',
            ]));
        $duplicate->assertRedirectTo('/reservations?selected=' . $r1['id']);
        $duplicate->assertSessionHas('error', 'Pengajuan pembatalan untuk reservasi ini sudah dikirim dan sedang ditinjau oleh admin.');
    }

    public function testAjukanPembatalanOpsionalDanProteksiStatusSelesaiDanKepemilikan(): void
    {
        $rina = $this->buatUser('Rina', 'rina@email.com');
        $budi = $this->buatUser('Budi', 'budi@email.com');
        $room = $this->buatRuangan('Meeting Room A', 'Meeting Room', 100000);

        $rOptional = $this->buatReservasi([
            'user_id' => $rina['id'],
            'room_id' => $room['id'],
            'status'  => 'terbooking',
        ]);
        $rSelesai = $this->buatReservasi([
            'user_id' => $rina['id'],
            'room_id' => $room['id'],
            'status'  => 'selesai',
        ]);

        // User lain tidak boleh membatalkan reservasi milik Rina
        $otherAttempt = $this->withSession($this->sessionFor($budi))
            ->post('/reservations/' . $rOptional['id'] . '/cancel', $this->withCsrf([
                'cancellation_reason_choice' => 'Kegiatan dibatalkan',
            ]));
        $otherAttempt->assertRedirectTo('/reservations');
        $this->assertNull((new ReservationModel())->find($rOptional['id'])['cancellation_status']);

        // Reservasi Selesai tidak dapat diajukan pembatalan
        $finishedAttempt = $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rSelesai['id'] . '/cancel', $this->withCsrf([
                'cancellation_reason_choice' => 'Perubahan jadwal',
            ]));
        $finishedAttempt->assertRedirectTo('/reservations?selected=' . $rSelesai['id']);
        $this->assertNull((new ReservationModel())->find($rSelesai['id'])['cancellation_status']);

        // Submit tanpa memilih alasan (opsional) harus berhasil
        $optionalOk = $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rOptional['id'] . '/cancel', $this->withCsrf([]));
        $optionalOk->assertRedirectTo('/reservations?selected=' . $rOptional['id']);

        $after = (new ReservationModel())->find($rOptional['id']);
        $this->assertSame('terbooking', $after['status']);
        $this->assertSame('pending', $after['cancellation_status']);
        $this->assertNull($after['cancellation_reason']);
    }
}
