<?php

use App\Models\ReservationModel;
use App\Models\RoomModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Pengujian halaman Cek Ketersediaan Ruangan agar "Daftar Slot Terpakai"
 * hanya menampilkan slot yang benar-benar terbooking untuk ruangan & tanggal terpilih.
 *
 * @internal
 */
final class RoomAvailabilityBookedSlotsTest extends CIUnitTestCase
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

    private function buatUser(string $email = 'rina@email.com'): array
    {
        $userModel = new UserModel();
        $id        = $userModel->insert([
            'nama'     => 'Rina',
            'email'    => $email,
            'no_hp'    => '081234567890',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'aktif',
        ]);

        return $userModel->find($id);
    }

    private function buatRuangan(string $nama, float $harga = 75000): array
    {
        $roomModel = new RoomModel();
        $id        = $roomModel->insert([
            'nama_ruangan'  => $nama,
            'jenis'         => 'Meeting Room',
            'kapasitas'     => 8,
            'harga_per_jam' => $harga,
            'deskripsi'     => 'Ruangan nyaman',
            'status'        => 'aktif',
        ]);

        return $roomModel->find($id);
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

    private function buatReservasi(int $userId, int $roomId, string $tanggal, string $mulai, string $selesai, string $status = 'terbooking'): void
    {
        $model = new ReservationModel();
        $model->insert([
            'kode'         => 'RSV-' . str_replace('-', '', $tanggal) . '-' . random_int(100, 999),
            'user_id'      => $userId,
            'room_id'      => $roomId,
            'tanggal'      => $tanggal,
            'jam_mulai'    => $mulai,
            'jam_selesai'  => $selesai,
            'total_harga'  => 150000,
            'opsi_bayar'   => 'dp',
            'metode_bayar' => 'di_tempat',
            'dp_nominal'   => 45000,
            'keperluan'    => 'Rapat',
            'status'       => $status,
            'status_bayar' => 'dp_dibayar',
        ]);
    }

    private function extractBookedSlotsSection(string $html): string
    {
        $start = strpos($html, '<div id="booked-slots-container">');
        $end   = strpos($html, '</aside>', $start ?: 0);

        if ($start === false || $end === false) {
            return '';
        }

        return html_entity_decode(substr($html, $start, $end - $start), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function testDaftarSlotTerpakaiKosongKetikaTidakAdaReservasiAktif(): void
    {
        $user    = $this->buatUser();
        $room    = $this->buatRuangan('Meeting Room A');
        $tanggal = date('Y-m-d', strtotime('+1 day'));

        // Reservasi dibatalkan tidak boleh muncul di Daftar Slot Terpakai
        $this->buatReservasi((int) $user['id'], (int) $room['id'], $tanggal, '10:00:00', '12:00:00', 'dibatalkan');

        $response = $this->withSession($this->sessionFor($user))
            ->get('/availability?room_id=' . $room['id'] . '&tanggal=' . $tanggal);

        $response->assertStatus(200);
        $slotsSection = $this->extractBookedSlotsSection($response->getBody());

        $this->assertStringContainsString('Belum ada slot terbooking pada tanggal ini (semua jam tersedia).', $slotsSection);
        $this->assertStringNotContainsString('availability-slot-row', $slotsSection);
        $this->assertStringNotContainsString('09:00–10:00', $slotsSection);

        $ajax = $this->withSession($this->sessionFor($user))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/availability/slots?room_id=' . $room['id'] . '&tanggal=' . $tanggal);

        $ajax->assertStatus(200);
        $json = json_decode($ajax->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertSame([], $json['slots']);
    }

    public function testDaftarSlotTerpakaiHanyaMenampilkanReservasiAktifUntukRoomDanTanggalTerpilih(): void
    {
        $user     = $this->buatUser();
        $room1    = $this->buatRuangan('Meeting Room A');
        $room2    = $this->buatRuangan('Podcast Room');
        $tanggal1 = date('Y-m-d', strtotime('+1 day'));
        $tanggal2 = date('Y-m-d', strtotime('+2 days'));

        // Slot terbooking pada room1 & tanggal1
        $this->buatReservasi((int) $user['id'], (int) $room1['id'], $tanggal1, '10:00:00', '12:00:00', 'terbooking');
        // Slot pada room2 & tanggal1 (tidak boleh bocor ke room1)
        $this->buatReservasi((int) $user['id'], (int) $room2['id'], $tanggal1, '13:00:00', '15:00:00', 'terbooking');
        // Slot pada room1 & tanggal2 (tidak boleh bocor ke tanggal1)
        $this->buatReservasi((int) $user['id'], (int) $room1['id'], $tanggal2, '16:00:00', '18:00:00', 'terbooking');
        // Slot dibatalkan pada room1 & tanggal1 (tidak boleh tampil)
        $this->buatReservasi((int) $user['id'], (int) $room1['id'], $tanggal1, '19:00:00', '20:00:00', 'dibatalkan');

        // 1. Halaman HTML /availability
        $page = $this->withSession($this->sessionFor($user))
            ->get('/availability?room_id=' . $room1['id'] . '&tanggal=' . $tanggal1);

        $page->assertStatus(200);
        $slotsSection = $this->extractBookedSlotsSection($page->getBody());

        $this->assertSame(1, substr_count($slotsSection, 'availability-slot-row'));
        $this->assertStringContainsString('10:00–12:00', $slotsSection);
        $this->assertStringContainsString('Terbooking', $slotsSection);
        $this->assertStringContainsString('Terkunci', $slotsSection);
        $this->assertStringNotContainsString('13:00–15:00', $slotsSection);
        $this->assertStringNotContainsString('16:00–18:00', $slotsSection);
        $this->assertStringNotContainsString('19:00–20:00', $slotsSection);
        $this->assertStringNotContainsString('09:00–10:00', $slotsSection);

        // 2. Endpoint JSON /availability/slots
        $slotsRes = $this->withSession($this->sessionFor($user))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/availability/slots?room_id=' . $room1['id'] . '&tanggal=' . $tanggal1);

        $slotsRes->assertStatus(200);
        $slotsJson = json_decode($slotsRes->getJSON(), true);
        $this->assertTrue($slotsJson['success']);
        $this->assertCount(1, $slotsJson['slots']);
        $this->assertSame('10:00–12:00', $slotsJson['slots'][0]['jam']);
        $this->assertSame('Terbooking', $slotsJson['slots'][0]['status_label']);
        $this->assertSame('Terkunci', $slotsJson['slots'][0]['kunci_jadwal']);

        // 3. AJAX POST /availability/check mengembalikan status bentrok & hanya slot terbooking
        $checkRes = $this->withSession($this->sessionFor($user))
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept'           => 'application/json',
            ])
            ->post('/availability/check', $this->withCsrf([
                'room_id'     => $room1['id'],
                'tanggal'     => $tanggal1,
                'jam_mulai'   => '11:00',
                'jam_selesai' => '13:00',
            ]));

        $checkRes->assertStatus(200);
        $checkJson = json_decode($checkRes->getJSON(), true);
        $this->assertTrue($checkJson['success']);
        $this->assertFalse($checkJson['available']);
        $this->assertCount(1, $checkJson['slots']);
        $this->assertSame('10:00–12:00', $checkJson['slots'][0]['jam']);
        $this->assertNotEmpty($checkJson['csrf_hash']);
    }

    public function testFormPostNonAjaxCekKetersediaanHanyaRenderSlotTerbooking(): void
    {
        $user    = $this->buatUser();
        $room    = $this->buatRuangan('Meeting Room A');
        $tanggal = date('Y-m-d', strtotime('+1 day'));

        $this->buatReservasi((int) $user['id'], (int) $room['id'], $tanggal, '10:00:00', '12:00:00', 'terbooking');

        $htmlCheck = $this->withSession($this->sessionFor($user))
            ->post('/availability/check', $this->withCsrf([
                'room_id'     => $room['id'],
                'tanggal'     => $tanggal,
                'jam_mulai'   => '12:00',
                'jam_selesai' => '14:00',
            ]));

        $htmlCheck->assertStatus(200);
        $htmlBody     = $htmlCheck->getBody();
        $slotsSection = $this->extractBookedSlotsSection($htmlBody);

        $this->assertStringContainsString('Ruangan Tersedia!', $htmlBody);
        $this->assertSame(1, substr_count($slotsSection, 'availability-slot-row'));
        $this->assertStringContainsString('10:00–12:00', $slotsSection);
        $this->assertStringNotContainsString('12:00–13:00', $slotsSection);
    }
}
