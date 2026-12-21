<?= $this->extend('layouts/user') ?>
<?= $this->section('content') ?>
<?php
$statusBayar = (string) ($reservation['status_bayar'] ?? 'menunggu_pembayaran');
$badgeText   = match ($statusBayar) {
    'lunas'      => 'Lunas',
    'dp_dibayar' => 'DP Dibayar (30%)',
    default      => 'Belum Bayar',
};
$totalHarga    = (float) ($reservation['total_harga'] ?? 0);
$jumlahDibayar = (float) ($calc['jumlah_dibayar'] ?? 0);
$sisaBayar     = (float) ($calc['sisa_bayar'] ?? max(0, $totalHarga - $jumlahDibayar));
$dpNominal     = (float) ($calc['dp_amount'] ?? round($totalHarga * 0.3, 2));
$opsiDefault   = ($jumlahDibayar <= 0 && ($reservation['opsi_bayar'] ?? 'dp') === 'dp') ? 'dp' : 'lunas';
$nominalModal  = ($opsiDefault === 'dp') ? min($dpNominal, $sisaBayar) : $sisaBayar;
$isExpired        = (bool) ($isExpired ?? false);
$remainingSeconds = max(0, (int) ($remainingSeconds ?? 0));
$roomName         = $reservation['room_name'] ?? ('Ruangan #' . ($reservation['room_id'] ?? '-'));
$tanggalLabel  = $reservation['tanggal'] ?? '-';
$jamLabel      = substr((string) ($reservation['jam_mulai'] ?? ''), 0, 5) . '–' . substr((string) ($reservation['jam_selesai'] ?? ''), 0, 5) . ' WIB';
?>

<style>
    .kc-pay-page { max-width: 860px; margin: 32px auto; padding: 0 16px 48px; color: #2f241d; }
    .kc-pay-card { background: #fbf7f0; border: 1px solid #e6dccb; border-radius: 20px; padding: 28px; box-shadow: 0 10px 30px rgba(47, 36, 29, 0.06); }
    .kc-pay-head { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 20px; }
    .kc-pay-icon { width: 44px; height: 44px; border-radius: 12px; background: #efe4d2; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #5c4028; flex-shrink: 0; }
    .kc-pay-title { margin: 0; font-size: 26px; font-weight: 700; }
    .kc-pay-sub { margin: 4px 0 0; color: #6e5e51; font-size: 14px; }
    .kc-meta-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; background: #fffdf9; border: 1px solid #e6dccb; border-radius: 12px; padding: 12px 16px; margin-bottom: 16px; font-size: 14px; }
    .kc-pill { background: #efe4d2; color: #5c4028; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .kc-method-box { background: #fffdf9; border: 1px solid #e6dccb; border-radius: 14px; padding: 16px 18px; margin-bottom: 14px; }
    .kc-method-box.is-active { background: #f6ede0; border-color: #c9b499; }
    .kc-method-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; cursor: pointer; }
    .kc-method-title { font-weight: 700; font-size: 16px; }
    .kc-method-desc { color: #6e5e51; font-size: 13px; margin-top: 2px; }
    .kc-subgrid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 14px; }
    .kc-chip { display: flex; justify-content: space-between; align-items: center; background: #fffdf9; border: 1px solid #dfd3c2; border-radius: 10px; padding: 10px 12px; font-size: 14px; font-weight: 600; cursor: pointer; }
    .kc-total-row { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; padding-top: 14px; margin-top: 10px; border-top: 1px solid #e6dccb; }
    .kc-total-amt { font-size: 28px; font-weight: 700; color: #5c4028; }
    .kc-btn-primary { width: 100%; margin-top: 18px; background: #5c4028; color: #fff; border: none; border-radius: 12px; padding: 14px 18px; font-size: 16px; font-weight: 600; cursor: pointer; }
    .kc-btn-secondary { background: #efe4d2; color: #2f241d; border: 1px solid #d9c8b2; border-radius: 10px; padding: 10px 14px; text-decoration: none; font-size: 14px; font-weight: 600; display: inline-block; }
    .kc-alert { padding: 12px 16px; border-radius: 12px; margin-bottom: 14px; font-size: 14px; background: #fef3c7; color: #78350f; border: 1px solid #fde68a; }
    .kc-modal-backdrop { position: fixed; inset: 0; background: rgba(47, 36, 29, 0.45); display: none; align-items: center; justify-content: center; padding: 16px; z-index: 999; }
    .kc-modal-backdrop.is-open { display: flex; }
    .kc-modal { width: 100%; max-width: 480px; background: #fbf7f0; border: 1px solid #e6dccb; border-radius: 22px; padding: 24px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22); }
    .kc-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 16px; }
    .kc-modal-close { width: 38px; height: 38px; border-radius: 10px; border: 1px solid #e6dccb; background: #f3eadc; font-size: 18px; cursor: pointer; }
    .kc-panel { background: #fffdf9; border: 1px solid #e6dccb; border-radius: 16px; padding: 18px; text-align: center; margin-bottom: 16px; }
    .kc-qr-box { width: 148px; height: 148px; margin: 0 auto 12px; border: 1px solid #e6dccb; border-radius: 12px; padding: 10px; background: #fff; display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; }
    .kc-qr-cell { background: #2f241d; border-radius: 2px; }
    .kc-qr-cell.off { background: transparent; }
    .kc-countdown { color: #166534; font-weight: 700; }
    .kc-note { background: #f3eadc; border-radius: 12px; padding: 12px 14px; font-size: 13px; color: #6e5e51; text-align: center; margin-top: 12px; }
    @media (max-width: 680px) { .kc-subgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<div class="kc-pay-page">
    <div class="kc-pay-card">
        <div class="kc-pay-head">
            <div class="kc-pay-icon">Rp</div>
            <div>
                <h1 class="kc-pay-title">Pembayaran Reservasi</h1>
                <p class="kc-pay-sub">Pilih satu metode pembayaran untuk melanjutkan simulasi · Kode <strong><?= esc($reservation['kode']) ?></strong></p>
            </div>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="kc-alert"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('info')): ?>
            <div class="kc-alert"><?= esc(session()->getFlashdata('info')) ?></div>
        <?php endif; ?>

        <div class="kc-meta-bar">
            <div>
                <strong><?= esc($roomName) ?></strong>
                <span class="kc-pay-sub"> · <?= esc($tanggalLabel) ?> · <?= esc($jamLabel) ?></span>
            </div>
            <span class="kc-pill"><?= esc($badgeText) ?></span>
        </div>

        <?php if ($isExpired): ?>
            <div class="kc-alert" style="background: #fdecea; color: #8b2019; border-color: #f5b7b1;">
                <strong>Pembayaran Kedaluwarsa.</strong> Batas waktu pembayaran 15 menit telah habis. Reservasi dibatalkan otomatis oleh sistem dan jadwal ruangan telah dibuka kembali.
            </div>
            <div style="margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap;">
                <a class="kc-btn-secondary" href="<?= site_url('reservations') ?>">Kembali ke Riwayat Reservasi</a>
                <a class="kc-btn-secondary" href="<?= site_url('rooms') ?>">Pesan Ruangan Lain</a>
            </div>
        <?php elseif ($sisaBayar > 0): ?>
            <?php if ($statusBayar === 'menunggu_pembayaran' && $remainingSeconds > 0): ?>
                <div class="kc-alert" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span><strong>MODE SIMULASI</strong> · Selesaikan pembayaran sebelum batas waktu habis.</span>
                    <span>Sisa waktu: <strong id="pageCountdown" class="kc-countdown">--:--</strong></span>
                </div>
            <?php endif; ?>
            <div class="kc-meta-bar" style="margin-bottom: 18px;">
                <span>Total: <strong>Rp <?= number_format($totalHarga, 0, ',', '.') ?></strong></span>
                <span>Dibayar: <strong>Rp <?= number_format($jumlahDibayar, 0, ',', '.') ?></strong></span>
                <span>Sisa: <strong>Rp <?= number_format($sisaBayar, 0, ',', '.') ?></strong></span>
            </div>

            <div class="kc-method-box is-active" data-method-card="qris">
                <label class="kc-method-row">
                    <div>
                        <div class="kc-method-title">QRIS</div>
                        <div class="kc-method-desc">Kode simulasi akan tampil setelah menekan Bayar Sekarang.</div>
                    </div>
                    <input type="radio" name="ui_metode" value="qris" checked>
                </label>
            </div>

            <div class="kc-method-box" data-method-card="transfer">
                <div class="kc-method-title">Transfer bank</div>
                <div class="kc-method-desc">Pilih bank untuk melihat nomor rekening dummy.</div>
                <div class="kc-subgrid">
                    <?php foreach (['BCA', 'BNI', 'BRI', 'Mandiri'] as $bank): ?>
                        <label class="kc-chip">
                            <span><?= esc($bank) ?></span>
                            <input type="radio" name="ui_channel_bank" value="<?= esc($bank) ?>" data-metode="transfer">
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="kc-method-box" data-method-card="ewallet">
                <div class="kc-method-title">E-wallet</div>
                <div class="kc-method-desc">Pilih dompet digital untuk melihat nomor tujuan dummy.</div>
                <div class="kc-subgrid">
                    <?php foreach (['GoPay', 'OVO', 'DANA', 'ShopeePay'] as $wallet): ?>
                        <label class="kc-chip">
                            <span><?= esc($wallet) ?></span>
                            <input type="radio" name="ui_channel_wallet" value="<?= esc($wallet) ?>" data-metode="ewallet">
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="kc-total-row">
                <div>
                    <div style="font-weight: 700; font-size: 16px;">Total pembayaran</div>
                    <div class="kc-pay-sub">
                        <?= $opsiDefault === 'dp' ? 'Bayar sekarang · DP 30%' : 'Bayar sekarang · Pelunasan sisa' ?>
                    </div>
                </div>
                <div class="kc-total-amt">Rp <?= number_format($nominalModal, 0, ',', '.') ?></div>
            </div>

            <button type="button" id="openSimModalBtn" class="kc-btn-primary">Bayar Sekarang</button>
        <?php else: ?>
            <div class="kc-alert">Reservasi ini sudah lunas.</div>
            <a class="kc-btn-secondary" href="<?= site_url('reservasi/' . $reservation['id'] . '/kwitansi') ?>">Lihat Bukti Pembayaran</a>
        <?php endif; ?>

        <div style="margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap;">
            <a class="kc-btn-secondary" href="<?= site_url('rooms') ?>">Kembali ke Daftar Ruangan</a>
        </div>
    </div>
</div>

<?php if (! $isExpired && $sisaBayar > 0): ?>
<div id="simPayModal" class="kc-modal-backdrop" aria-hidden="true">
    <div class="kc-modal">
        <div class="kc-modal-head">
            <div>
                <h2 id="modalTitle" style="margin: 0; font-size: 22px;">Pembayaran QRIS</h2>
                <div id="modalSubtitle" class="kc-pay-sub">Kolektif · Kode QR demo</div>
            </div>
            <button type="button" id="closeSimModalBtn" class="kc-modal-close" aria-label="Tutup">&times;</button>
        </div>

        <div id="modalQrisPanel" class="kc-panel">
            <div id="modalQrBox" class="kc-qr-box" aria-hidden="true">
                <?php for ($i = 0; $i < 49; $i++): ?>
                    <?php $isFilled = ($i % 2 === 0 && $i % 5 !== 0) || in_array($i, [0,1,2,4,5,6,7,13,14,20,21,27,28,34,35,41,42,43,45,46,48], true); ?>
                    <div class="kc-qr-cell <?= $isFilled ? '' : 'off' ?>"></div>
                <?php endfor; ?>
            </div>
            <div class="kc-pay-sub">Batas waktu pembayaran: <span id="demoCountdown" class="kc-countdown">--:--</span></div>
        </div>

        <div id="modalAccountPanel" class="kc-panel" style="display: none; text-align: left;">
            <div id="accountProvider" style="font-weight: 700; font-size: 16px;">BCA</div>
            <div class="kc-pay-sub" style="margin-top: 4px;">Nomor rekening / tujuan</div>
            <div id="accountNumber" style="font-size: 24px; font-weight: 700; letter-spacing: 2px; margin: 6px 0;">0000 000 001</div>
            <div class="kc-pay-sub">Atas nama Kolektif</div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: baseline; margin: 12px 0;">
            <span class="kc-pay-sub" style="font-size: 15px;">Nominal pembayaran</span>
            <strong style="font-size: 26px; color: #5c4028;">Rp <?= number_format($nominalModal, 0, ',', '.') ?></strong>
        </div>

        <div class="kc-note">Tidak perlu scan atau mengirim uang. Tekan Selesai untuk menandai simulasi berhasil.</div>

        <form action="<?= site_url('reservasi/' . $reservation['id'] . '/bayar/simulasi') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="opsi_bayar" value="<?= esc($opsiDefault) ?>">
            <input type="hidden" id="simMetodeInput" name="metode" value="qris">
            <input type="hidden" id="simChannelInput" name="channel" value="COLLABO_QRIS">
            <button type="submit" id="simFinishBtn" class="kc-btn-primary">Selesai</button>
        </form>
    </div>
</div>

<script>
(function () {
    const cards = document.querySelectorAll('[data-method-card]');
    const qrisRadio = document.querySelector('input[name="ui_metode"][value="qris"]');
    const subRadios = document.querySelectorAll('[data-metode]');
    const metodeInput = document.getElementById('simMetodeInput');
    const channelInput = document.getElementById('simChannelInput');
    const modal = document.getElementById('simPayModal');
    const openBtn = document.getElementById('openSimModalBtn');
    const closeBtn = document.getElementById('closeSimModalBtn');
    const qrisPanel = document.getElementById('modalQrisPanel');
    const qrBox = document.getElementById('modalQrBox');
    const accPanel = document.getElementById('modalAccountPanel');
    const titleEl = document.getElementById('modalTitle');
    const subEl = document.getElementById('modalSubtitle');
    const provEl = document.getElementById('accountProvider');
    const numEl = document.getElementById('accountNumber');
    const countdownEl = document.getElementById('demoCountdown');
    const pageCountdownEl = document.getElementById('pageCountdown');
    const finishBtn = document.getElementById('simFinishBtn');

    const dummyNumbers = {
        BCA: '0000 000 001',
        BNI: '0000 000 002',
        BRI: '0000 000 003',
        Mandiri: '0000 000 004',
        GoPay: '0800 0000 001',
        OVO: '0800 0000 002',
        DANA: '0800 0000 003',
        ShopeePay: '0800 0000 004'
    };

    let selectedMetode = 'qris';
    let selectedChannel = 'COLLABO_QRIS';
    let remainingSec = <?= json_encode($remainingSeconds > 0 ? $remainingSeconds : 900) ?>;
    const enforceDeadline = <?= json_encode($statusBayar === 'menunggu_pembayaran' && $remainingSeconds > 0) ?>;
    let timer = null;

    function formatMMSS(sec) {
        const safe = Math.max(0, Math.floor(sec));
        const m = String(Math.floor(safe / 60)).padStart(2, '0');
        const s = String(safe % 60).padStart(2, '0');
        return m + ':' + s;
    }

    function applyExpiredState() {
        if (qrBox) qrBox.classList.add('is-expired');
        if (finishBtn) {
            finishBtn.disabled = true;
            finishBtn.textContent = 'Waktu Pembayaran Habis';
        }
        if (openBtn) {
            openBtn.disabled = true;
            openBtn.textContent = 'Waktu Pembayaran Habis';
        }
    }

    function updateCountdownText() {
        const text = formatMMSS(remainingSec);
        if (countdownEl) countdownEl.textContent = text;
        if (pageCountdownEl) pageCountdownEl.textContent = text;
    }

    if (enforceDeadline) {
        updateCountdownText();
        timer = setInterval(() => {
            remainingSec -= 1;
            updateCountdownText();
            if (remainingSec <= 0) {
                clearInterval(timer);
                applyExpiredState();
            }
        }, 1000);
    }

    function highlightCard(metode) {
        cards.forEach(c => c.classList.toggle('is-active', c.dataset.methodCard === metode));
    }

    qrisRadio?.addEventListener('change', () => {
        subRadios.forEach(r => { r.checked = false; });
        selectedMetode = 'qris';
        selectedChannel = 'COLLABO_QRIS';
        highlightCard('qris');
    });

    subRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            if (qrisRadio) qrisRadio.checked = false;
            subRadios.forEach(r => { if (r !== radio) r.checked = false; });
            selectedMetode = radio.dataset.metode;
            selectedChannel = radio.value;
            highlightCard(selectedMetode);
        });
    });

    openBtn?.addEventListener('click', () => {
        if (enforceDeadline && remainingSec <= 0) {
            applyExpiredState();
            return;
        }
        metodeInput.value = selectedMetode;
        channelInput.value = selectedChannel;

        if (selectedMetode === 'qris') {
            titleEl.textContent = 'Pembayaran QRIS';
            subEl.textContent = 'Kolektif · Kode QR demo';
            qrisPanel.style.display = 'block';
            accPanel.style.display = 'none';
            updateCountdownText();
        } else if (selectedMetode === 'transfer') {
            titleEl.textContent = 'Transfer bank';
            subEl.textContent = 'Rekening contoh · Bukan tujuan transfer nyata';
            qrisPanel.style.display = 'none';
            accPanel.style.display = 'block';
            provEl.textContent = selectedChannel;
            numEl.textContent = dummyNumbers[selectedChannel] || '0000 000 001';
        } else {
            titleEl.textContent = 'E-wallet';
            subEl.textContent = 'Nomor tujuan contoh · Bukan transaksi nyata';
            qrisPanel.style.display = 'none';
            accPanel.style.display = 'block';
            provEl.textContent = selectedChannel;
            numEl.textContent = dummyNumbers[selectedChannel] || '0800 0000 001';
        }

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    });

    function closeModal() {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }

    closeBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>