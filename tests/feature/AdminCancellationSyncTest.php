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
            ]))->assertRedirectTo('/rooms');
        $this->withSession($this->sessionFor($rina))
            ->post('/admin/reservations/' . $res['id'] . '/cancel/reject', $this->withCsrf())
            ->assertRedirectTo('/rooms');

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

        // Refund melebihi total harga / nominal yang sudah dibayar
        $invalidRefund = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rActive['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'kolektif',
                'refund_nominal'  => '500000',
            ]));
        $invalidRefund->assertRedirectTo('/admin/reservations/' . $rActive['id'] . '#pembatalan-reservasi');
        $invalidRefund->assertSessionHas('error', 'Nominal refund tidak valid atau melebihi nominal yang sudah dibayar.');

        // Refund melebihi DP yang sudah dibayar (DP = 90.000, coba 150.000)
        $exceedsPaid = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rActive['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'kolektif',
                'refund_nominal'  => '150000',
            ]));
        $exceedsPaid->assertRedirectTo('/admin/reservations/' . $rActive['id'] . '#pembatalan-reservasi');
        $exceedsPaid->assertSessionHas('error', 'Nominal refund tidak valid atau melebihi nominal yang sudah dibayar.');

        // Pembatalan atas permintaan pelanggan tanpa pengajuan dari user ditolak (PRD 6.5.E)
        $withoutRequest = $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rActive['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'pelanggan',
                'refund_nominal'  => '0',
            ]));
        $withoutRequest->assertRedirectTo('/admin/reservations/' . $rActive['id'] . '#pembatalan-reservasi');
        $withoutRequest->assertSessionHas('error', 'Pembatalan atas permintaan pelanggan hanya dapat diproses setelah pelanggan mengajukan pembatalan.');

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

    public function testAlurRescheduleDanValidasiBatasWaktuDanKuota(): void
    {
        $admin    = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina     = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room     = $this->buatRuangan('Studio Suara', 150000);
        $tz       = new \DateTimeZone('Asia/Jakarta');
        $nowWib   = new \DateTimeImmutable('now', $tz);
        $dateFar  = $nowWib->modify('+4 days')->format('Y-m-d');
        $dateNew  = $nowWib->modify('+5 days')->format('Y-m-d');
        $dateSoon = $nowWib->modify('+1 hour')->format('Y-m-d');

        // 1. Reservasi < 24 jam tetap dapat diajukan reschedule untuk dikonfirmasi admin
        $rSoon = $this->buatReservasi([
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $dateSoon,
            'jam_mulai'   => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rSoon['id'] . '/reschedule', $this->withCsrf([
                'reschedule_tanggal'     => $dateNew,
                'reschedule_jam_mulai'   => '13:00',
                'reschedule_jam_selesai' => '15:00',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $rSoon['id']);

        $soonUpdated = (new ReservationModel())->find($rSoon['id']);
        $this->assertSame('reschedule', $soonUpdated['pengajuan']);
        $this->assertSame('pending', $soonUpdated['reschedule_status']);

        // 2. Slot bentrok dengan reservasi lain harus ditolak
        $this->buatReservasi([
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $dateNew,
            'jam_mulai'   => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $rMain = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'tanggal'      => $dateFar,
            'jam_mulai'    => '10:00:00',
            'jam_selesai'  => '12:00:00',
            'total_harga'  => 300000,
            'dp_nominal'   => 90000,
            'opsi_bayar'   => 'dp',
            'status_bayar' => 'dp_dibayar',
        ]);

        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rMain['id'] . '/reschedule', $this->withCsrf([
                'reschedule_tanggal'     => $dateNew,
                'reschedule_jam_mulai'   => '10:00',
                'reschedule_jam_selesai' => '12:00',
            ]))
            ->assertSessionHas('error', 'Ruangan sudah dipesan pada jam tersebut.');

        // 3. Pengajuan reschedule valid (durasi 3 jam -> total naik jadi 450.000)
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rMain['id'] . '/reschedule', $this->withCsrf([
                'reschedule_tanggal'     => $dateNew,
                'reschedule_jam_mulai'   => '13:00',
                'reschedule_jam_selesai' => '16:00',
                'reschedule_reason'      => 'Menyesuaikan jadwal tim',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $rMain['id']);

        // 4. Admin menyetujui reschedule
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rMain['id'] . '/reschedule/approve', $this->withCsrf([
                'catatan_admin' => 'Disetujui',
            ]))
            ->assertRedirectTo('/admin/reservations/' . $rMain['id']);

        $after = (new ReservationModel())->find($rMain['id']);
        $this->assertSame($dateNew, $after['tanggal']);
        $this->assertSame('13:00:00', $after['jam_mulai']);
        $this->assertSame('16:00:00', $after['jam_selesai']);
        $this->assertSame(450000.0, (float) $after['total_harga']);
        $this->assertSame(1, (int) $after['jumlah_reschedule']);
        $this->assertSame('approved', $after['reschedule_status']);
        $this->assertNull($after['pengajuan']);

        // 5. Reschedule kedua kali harus ditolak (maksimal 1x)
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rMain['id'] . '/reschedule', $this->withCsrf([
                'reschedule_tanggal'     => $dateFar,
                'reschedule_jam_mulai'   => '13:00',
                'reschedule_jam_selesai' => '15:00',
            ]))
            ->assertSessionHas('error', 'Reschedule hanya dapat dilakukan satu kali.');
    }

    public function testPembatalanOtomatisPembayaranOnlineKedaluwarsa(): void
    {
        $rina    = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room    = $this->buatRuangan('Studio Suara', 150000);
        $tz      = new \DateTimeZone('Asia/Jakarta');
        $nowWib  = new \DateTimeImmutable('now', $tz);
        $tanggal = $nowWib->modify('+3 days')->format('Y-m-d');
        $expired = $nowWib->modify('-16 minutes')->format('Y-m-d H:i:s');

        $res = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'tanggal'      => $tanggal,
            'jam_mulai'    => '10:00:00',
            'jam_selesai'  => '12:00:00',
            'metode_bayar' => 'online',
            'status_bayar' => 'menunggu_pembayaran',
            'batas_bayar'  => $expired,
        ]);

        (new \App\Models\PaymentModel())->insert([
            'kode_transaksi' => 'TRX-EXP-001',
            'reservation_id' => $res['id'],
            'jenis'          => 'dp',
            'jumlah'         => 90000,
            'metode'         => 'qris',
            'status'         => 'menunggu',
            'expired_at'     => $expired,
            'paid_at'        => null,
        ]);

        $count = (new ReservationModel())->expireOverduePayments();
        $this->assertSame(1, $count);

        $updatedRes = (new ReservationModel())->find($res['id']);
        $this->assertSame('dibatalkan', $updatedRes['status']);

        $payment = (new \App\Models\PaymentModel())->where('reservation_id', $res['id'])->first();
        $this->assertSame('kedaluwarsa', $payment['status']);

        $slots = (new ReservationModel())->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal);
        $this->assertSame([], $slots);
    }

    public function testRescheduleSameDayDanOtherDaySertaExcludeSlotSendiri(): void
    {
        $rina     = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $budi     = $this->buatUser('Budi', 'budi@email.com', 'pelanggan');
        $room     = $this->buatRuangan('Studio Suara', 150000);
        $tz       = new \DateTimeZone('Asia/Jakarta');
        $nowWib   = new \DateTimeImmutable('now', $tz);
        $dateMain = $nowWib->modify('+4 days')->format('Y-m-d');
        $dateAlt  = $nowWib->modify('+5 days')->format('Y-m-d');

        $rRina = $this->buatReservasi([
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $dateMain,
            'jam_mulai'   => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);
        $this->buatReservasi([
            'user_id'     => $budi['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $dateMain,
            'jam_mulai'   => '14:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        // Endpoint slots dengan exclude_reservation_id menyembunyikan jadwal sendiri tapi menampilkan milik Budi
        $slotsResp = $this->withSession($this->sessionFor($rina))
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/availability/slots?room_id=' . $room['id'] . '&tanggal=' . $dateMain . '&exclude_reservation_id=' . $rRina['id']);
        $slotsResp->assertStatus(200);
        $slotsJson = json_decode($slotsResp->getJSON(), true);
        $this->assertCount(1, $slotsJson['slots']);
        $this->assertSame('14:00–16:00', $slotsJson['slots'][0]['jam']);

        // Mode same_day menolak tanggal berbeda
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rRina['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateAlt,
                'reschedule_jam_mulai'   => '11:00',
                'reschedule_jam_selesai' => '13:00',
            ]))
            ->assertSessionHas('error', 'Untuk pemindahan jam di hari yang sama, tanggal harus sama dengan jadwal reservasi.');

        // Mode same_day menolak jam yang bentrok dengan reservasi Budi (14:00-16:00)
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rRina['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '13:00',
                'reschedule_jam_selesai' => '15:00',
            ]))
            ->assertSessionHas('error', 'Ruangan sudah dipesan pada jam tersebut.');

        // Mode other_day menolak tanggal sama
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rRina['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'other_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '11:00',
                'reschedule_jam_selesai' => '13:00',
            ]))
            ->assertSessionHas('error', 'Untuk pemindahan ke hari lain, pilih tanggal yang berbeda dari jadwal saat ini.');

        // Mode same_day berhasil jika beririsan dengan jadwal sendiri (11:00-13:00) dan tidak bentrok dengan Budi
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rRina['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '11:00',
                'reschedule_jam_selesai' => '13:00',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $rRina['id']);

        $updated = (new ReservationModel())->find($rRina['id']);
        $this->assertSame('reschedule', $updated['pengajuan']);
        $this->assertSame('pending', $updated['reschedule_status']);
        $this->assertSame($dateMain, $updated['reschedule_tanggal']);
        $this->assertSame('11:00:00', $updated['reschedule_jam_mulai']);
        $this->assertSame('13:00:00', $updated['reschedule_jam_selesai']);
    }

    public function testReschedulePenguranganJamOpsiA(): void
    {
        $admin    = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina     = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room     = $this->buatRuangan('Studio Suara', 150000);
        $tz       = new \DateTimeZone('Asia/Jakarta');
        $dateMain = (new \DateTimeImmutable('now', $tz))->modify('+4 days')->format('Y-m-d');

        // 1. Opsi DP 30%: 4 jam (600.000, DP 180.000) -> 2 jam (300.000)
        $rDp = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'tanggal'      => $dateMain,
            'jam_mulai'    => '10:00:00',
            'jam_selesai'  => '14:00:00',
            'total_harga'  => 600000,
            'dp_nominal'   => 180000,
            'opsi_bayar'   => 'dp',
            'status_bayar' => 'dp_dibayar',
        ]);

        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rDp['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '10:00',
                'reschedule_jam_selesai' => '12:00',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $rDp['id']);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rDp['id'] . '/reschedule/approve', $this->withCsrf([]))
            ->assertRedirectTo('/admin/reservations/' . $rDp['id']);

        $dpAfter = (new ReservationModel())->find($rDp['id']);
        $this->assertSame(300000.0, (float) $dpAfter['total_harga']);
        $this->assertSame(180000.0, (float) $dpAfter['dp_nominal']);
        $this->assertSame('dp_dibayar', $dpAfter['status_bayar']);

        // 2. Opsi Lunas: 4 jam (600.000) -> 2 jam (300.000)
        $rLunas = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'tanggal'      => $dateMain,
            'jam_mulai'    => '15:00:00',
            'jam_selesai'  => '19:00:00',
            'total_harga'  => 600000,
            'dp_nominal'   => 0,
            'opsi_bayar'   => 'lunas',
            'status_bayar' => 'lunas',
        ]);

        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rLunas['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '15:00',
                'reschedule_jam_selesai' => '17:00',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $rLunas['id']);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rLunas['id'] . '/reschedule/approve', $this->withCsrf([]))
            ->assertRedirectTo('/admin/reservations/' . $rLunas['id']);

        $lunasAfter = (new ReservationModel())->find($rLunas['id']);
        $this->assertSame(300000.0, (float) $lunasAfter['total_harga']);
        $this->assertSame(600000.0, (float) $lunasAfter['dp_nominal']);
        $this->assertSame('dp_dibayar', $lunasAfter['status_bayar']);
        $this->assertStringContainsString('melebihi total baru sebesar Rp 300.000', (string) $lunasAfter['catatan_admin']);

        // Konfirmasi pelunasan pada opsi Lunas hasil pengurangan jam -> status kembali lunas
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rLunas['id'] . '/lunasi', $this->withCsrf([]))
            ->assertRedirect();
        $this->assertSame('lunas', (new ReservationModel())->find($rLunas['id'])['status_bayar']);

        // 3. Opsi Lunas menambah jam: 2 jam (300.000) -> 4 jam (600.000)
        $rLunasTambah = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'tanggal'      => $dateMain,
            'jam_mulai'    => '18:00:00',
            'jam_selesai'  => '20:00:00',
            'total_harga'  => 300000,
            'dp_nominal'   => 0,
            'opsi_bayar'   => 'lunas',
            'status_bayar' => 'lunas',
        ]);

        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $rLunasTambah['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '18:00',
                'reschedule_jam_selesai' => '22:00',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $rLunasTambah['id']);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rLunasTambah['id'] . '/reschedule/approve', $this->withCsrf([]))
            ->assertRedirectTo('/admin/reservations/' . $rLunasTambah['id']);

        $tambahAfter = (new ReservationModel())->find($rLunasTambah['id']);
        $this->assertSame(600000.0, (float) $tambahAfter['total_harga']);
        $this->assertSame(300000.0, (float) $tambahAfter['dp_nominal']);
        $this->assertSame('dp_dibayar', $tambahAfter['status_bayar']);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rLunasTambah['id'] . '/lunasi', $this->withCsrf([]))
            ->assertRedirect();
        $this->assertSame('lunas', (new ReservationModel())->find($rLunasTambah['id'])['status_bayar']);

        $pelunasan = (new \App\Models\PaymentModel())
            ->where('reservation_id', $rLunasTambah['id'])
            ->where('jenis', 'pelunasan')
            ->first();
        $this->assertNotNull($pelunasan);
        $this->assertSame(300000.0, (float) $pelunasan['jumlah']);
    }

    public function testAutoRefundDanRedirectPopupListAdmin(): void
    {
        $admin  = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina   = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room   = $this->buatRuangan('Studio Suara', 150000);
        $tz     = new \DateTimeZone('Asia/Jakarta');
        $nowWib = new \DateTimeImmutable('now', $tz);

        // 1. DP dibatalkan pelanggan -> otomatis 0 (hangus)
        $rDpPelanggan = $this->buatReservasi([
            'user_id'                   => $rina['id'],
            'room_id'                   => $room['id'],
            'total_harga'               => 300000,
            'dp_nominal'                => 90000,
            'opsi_bayar'                => 'dp',
            'status_bayar'              => 'dp_dibayar',
            'pengajuan'                 => 'batal',
            'cancellation_status'       => 'pending',
            'cancellation_requested_at' => $nowWib->format('Y-m-d H:i:s'),
        ]);
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rDpPelanggan['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'pelanggan',
                'auto_refund'     => '1',
                'redirect_to'     => 'list',
            ]))
            ->assertRedirectTo('/admin/reservations');
        $this->assertSame(0.0, (float) (new ReservationModel())->find($rDpPelanggan['id'])['refund_nominal']);

        // 2. DP dibatalkan kolektif -> otomatis 100% DP (90.000)
        $rDpKolektif = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'total_harga'  => 300000,
            'dp_nominal'   => 90000,
            'opsi_bayar'   => 'dp',
            'status_bayar' => 'dp_dibayar',
        ]);
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rDpKolektif['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'kolektif',
                'auto_refund'     => '1',
                'redirect_to'     => 'list',
            ]))
            ->assertRedirectTo('/admin/reservations');
        $this->assertSame(90000.0, (float) (new ReservationModel())->find($rDpKolektif['id'])['refund_nominal']);

        // 3. Lunas dibatalkan pelanggan 4 hari sebelum jadwal -> otomatis 75% (225.000)
        $rLunas = $this->buatReservasi([
            'user_id'                   => $rina['id'],
            'room_id'                   => $room['id'],
            'tanggal'                   => $nowWib->modify('+4 days')->format('Y-m-d'),
            'jam_mulai'                 => $nowWib->format('H:00:00'),
            'jam_selesai'               => $nowWib->modify('+2 hours')->format('H:00:00'),
            'total_harga'               => 300000,
            'dp_nominal'                => 0,
            'opsi_bayar'                => 'lunas',
            'status_bayar'              => 'lunas',
            'pengajuan'                 => 'batal',
            'cancellation_status'       => 'pending',
            'cancellation_requested_at' => $nowWib->format('Y-m-d H:i:s'),
        ]);
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rLunas['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'pelanggan',
                'auto_refund'     => '1',
                'redirect_to'     => 'list',
            ]))
            ->assertRedirectTo('/admin/reservations');
        $this->assertSame(225000.0, (float) (new ReservationModel())->find($rLunas['id'])['refund_nominal']);
    }

    public function testRescheduleDpMelebihiTotalBaruTampilDiPelunasanLaluDilunasi(): void
    {
        $admin    = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina     = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room     = $this->buatRuangan('Studio Suara', 50000);
        $tz       = new \DateTimeZone('Asia/Jakarta');
        $dateMain = (new \DateTimeImmutable('now', $tz))->modify('+4 days')->format('Y-m-d');

        // DP awal Rp 200.000 untuk 4 jam, lalu reschedule jadi 2 jam (total baru Rp 100.000)
        $res = $this->buatReservasi([
            'user_id'      => $rina['id'],
            'room_id'      => $room['id'],
            'tanggal'      => $dateMain,
            'jam_mulai'    => '10:00:00',
            'jam_selesai'  => '14:00:00',
            'total_harga'  => 200000,
            'dp_nominal'   => 200000,
            'opsi_bayar'   => 'dp',
            'status_bayar' => 'dp_dibayar',
        ]);

        $this->withSession($this->sessionFor($rina))
            ->post('/reservations/' . $res['id'] . '/reschedule', $this->withCsrf([
                'reschedule_mode'        => 'same_day',
                'reschedule_tanggal'     => $dateMain,
                'reschedule_jam_mulai'   => '10:00',
                'reschedule_jam_selesai' => '12:00',
            ]))
            ->assertRedirectTo('/reservations?selected=' . $res['id']);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $res['id'] . '/reschedule/approve', $this->withCsrf([
                'redirect_to' => 'list',
            ]))
            ->assertRedirectTo('/admin/reservations');

        $afterReschedule = (new ReservationModel())->find($res['id']);
        $this->assertSame(100000.0, (float) $afterReschedule['total_harga']);
        $this->assertSame(200000.0, (float) $afterReschedule['dp_nominal']);
        $this->assertSame('dp_dibayar', $afterReschedule['status_bayar']);
        $this->assertStringContainsString('dialihkan penuh ke pelunasan', (string) $afterReschedule['catatan_admin']);

        // Admin menekan Konfirmasi Pelunasan -> status berubah menjadi lunas
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $res['id'] . '/lunasi', $this->withCsrf([]))
            ->assertRedirect();

        $afterSettle = (new ReservationModel())->find($res['id']);
        $this->assertSame('lunas', $afterSettle['status_bayar']);
    }

    public function testHapusReservasiAdminMenghapusDiCustomerDanPayments(): void
    {
        $admin   = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina    = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room    = $this->buatRuangan('Studio Suara', 150000);
        $tz      = new \DateTimeZone('Asia/Jakarta');
        $tanggal = (new \DateTimeImmutable('now', $tz))->modify('+3 days')->format('Y-m-d');

        $res = $this->buatReservasi([
            'kode'        => 'RSV-DEL-001',
            'user_id'     => $rina['id'],
            'room_id'     => $room['id'],
            'tanggal'     => $tanggal,
            'jam_mulai'   => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        (new \App\Models\PaymentModel())->insert([
            'kode_transaksi' => 'TRX-DEL-001',
            'reservation_id' => $res['id'],
            'jenis'          => 'dp',
            'jumlah'         => 90000,
            'metode'         => 'qris',
            'status'         => 'berhasil',
            'expired_at'     => date('Y-m-d H:i:s', strtotime('+1 day')),
            'paid_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $res['id'] . '/delete', $this->withCsrf([]))
            ->assertRedirectTo('/admin/reservations');

        $this->assertNull((new ReservationModel())->find($res['id']));
        $this->assertSame([], (new \App\Models\PaymentModel())->where('reservation_id', $res['id'])->findAll());

        // Slot ruangan kembali tersedia dan riwayat customer tidak lagi menampilkan kode tersebut
        $this->assertSame([], (new ReservationModel())->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal));
        $customerHistory = $this->withSession($this->sessionFor($rina))->get('/reservations');
        $customerHistory->assertStatus(200);
        $this->assertStringNotContainsString('RSV-DEL-001', $customerHistory->getBody());
    }

    public function testAlurBayarDiTempatDpDanLunasSertaBatalSebelumBayar(): void
    {
        $admin   = $this->buatUser('Admin Kolektif', 'admin@kolektif.com', 'admin');
        $rina    = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $budi    = $this->buatUser('Budi', 'budi@email.com', 'pelanggan');
        $room    = $this->buatRuangan('Studio Suara', 150000);
        $tz      = new \DateTimeZone('Asia/Jakarta');
        $tanggal = (new \DateTimeImmutable('now', $tz))->modify('+4 days')->format('Y-m-d');

        // 1. Dua pelanggan memesan slot yang sama dengan bayar di tempat -> keduanya 'menunggu' & belum mengunci slot
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations', $this->withCsrf([
                'room_id'      => $room['id'],
                'tanggal'      => $tanggal,
                'jam_mulai'    => '10:00',
                'jam_selesai'  => '12:00',
                'keperluan'    => 'Latihan Band',
                'opsi_bayar'   => 'dp',
                'metode_bayar' => 'di_tempat',
            ]))
            ->assertRedirectTo('/reservations');

        $rRina = (new ReservationModel())->where('user_id', $rina['id'])->orderBy('id', 'DESC')->first();
        $this->assertSame('menunggu', $rRina['status']);
        $this->assertSame('menunggu_pembayaran', $rRina['status_bayar']);
        $this->assertNull($rRina['batas_bayar']);
        $this->assertSame([], (new ReservationModel())->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal));

        // Budi tetap bisa mengajukan di slot yang sama (siapa cepat bayar dia dapat)
        $this->withSession($this->sessionFor($budi))
            ->post('/reservations', $this->withCsrf([
                'room_id'      => $room['id'],
                'tanggal'      => $tanggal,
                'jam_mulai'    => '10:00',
                'jam_selesai'  => '12:00',
                'keperluan'    => 'Rekaman Budi',
                'opsi_bayar'   => 'lunas',
                'metode_bayar' => 'di_tempat',
            ]))
            ->assertRedirectTo('/reservations');

        $rBudi = (new ReservationModel())->where('user_id', $budi['id'])->orderBy('id', 'DESC')->first();
        $this->assertSame('menunggu', $rBudi['status']);

        // Admin Terima DP untuk Rina -> Rina jadi 'terbooking' (slot terkunci), Budi otomatis 'dibatalkan'
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rRina['id'] . '/terima-dp', $this->withCsrf([]))
            ->assertRedirect();

        $afterDp = (new ReservationModel())->find($rRina['id']);
        $this->assertSame('terbooking', $afterDp['status']);
        $this->assertSame('dp_dibayar', $afterDp['status_bayar']);
        $this->assertSame(90000.0, (float) $afterDp['dp_nominal']);
        $this->assertCount(1, (new ReservationModel())->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal));

        $budiAfter = (new ReservationModel())->find($rBudi['id']);
        $this->assertSame('dibatalkan', $budiAfter['status']);

        // Pelunasan Rina -> lunas
        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rRina['id'] . '/lunasi', $this->withCsrf([]))
            ->assertRedirect();
        $this->assertSame('lunas', (new ReservationModel())->find($rRina['id'])['status_bayar']);

        // 2. Bayar di tempat opsi Lunas dibatalkan sebelum bayar -> refund otomatis 0
        $this->withSession($this->sessionFor($rina))
            ->post('/reservations', $this->withCsrf([
                'room_id'      => $room['id'],
                'tanggal'      => $tanggal,
                'jam_mulai'    => '14:00',
                'jam_selesai'  => '16:00',
                'keperluan'    => 'Workshop',
                'opsi_bayar'   => 'lunas',
                'metode_bayar' => 'di_tempat',
            ]))
            ->assertRedirectTo('/reservations');

        $rLunasBatal = (new ReservationModel())->where('user_id', $rina['id'])->orderBy('id', 'DESC')->first();
        $this->assertSame('menunggu', $rLunasBatal['status']);
        $this->assertSame('menunggu_pembayaran', $rLunasBatal['status_bayar']);

        $this->withSession($this->sessionFor($admin))
            ->post('/admin/reservations/' . $rLunasBatal['id'] . '/cancel/approve', $this->withCsrf([
                'pembatalan_oleh' => 'no_show',
                'auto_refund'     => '1',
                'redirect_to'     => 'list',
            ]))
            ->assertRedirectTo('/admin/reservations');

        $cancelled = (new ReservationModel())->find($rLunasBatal['id']);
        $this->assertSame('dibatalkan', $cancelled['status']);
        $this->assertSame(0.0, (float) $cancelled['refund_nominal']);
    }

    public function testOnlineTidakLangsungTerbookingSampaiPembayaranSelesai(): void
    {
        $rina    = $this->buatUser('Rina', 'rina@email.com', 'pelanggan');
        $room    = $this->buatRuangan('Studio Suara', 100000);
        $tz      = new \DateTimeZone('Asia/Jakarta');
        $tanggal = (new \DateTimeImmutable('now', $tz))->modify('+3 days')->format('Y-m-d');

        $createResp = $this->withSession($this->sessionFor($rina))
            ->post('/reservations', $this->withCsrf([
                'room_id'      => $room['id'],
                'tanggal'      => $tanggal,
                'jam_mulai'    => '10:00',
                'jam_selesai'  => '12:00',
                'keperluan'    => 'Podcast Online',
                'opsi_bayar'   => 'dp',
                'metode_bayar' => 'online',
            ]));

        $res = (new ReservationModel())->where('user_id', $rina['id'])->orderBy('id', 'DESC')->first();
        $createResp->assertRedirectTo('/reservasi/' . $res['id'] . '/bayar');
        $this->assertNull(session()->getFlashdata('success'));
        $this->assertSame('menunggu', $res['status']);
        $this->assertSame('menunggu_pembayaran', $res['status_bayar']);

        // Selesaikan pembayaran simulasi -> baru menjadi 'terbooking'
        $payResp = $this->withSession($this->sessionFor($rina))
            ->post('/reservasi/' . $res['id'] . '/bayar/simulasi', $this->withCsrf([
                'opsi_bayar' => 'dp',
                'metode'     => 'qris',
                'channel'    => 'COLLABO_QRIS',
            ]));
        $payResp->assertRedirectTo('/reservasi/' . $res['id'] . '/kwitansi');
        $payResp->assertSessionHas('success', 'Pembayaran berhasil! Reservasi Anda kini berstatus Terbooking.');

        $afterPay = (new ReservationModel())->find($res['id']);
        $this->assertSame('terbooking', $afterPay['status']);
        $this->assertSame('dp_dibayar', $afterPay['status_bayar']);
    }
}
