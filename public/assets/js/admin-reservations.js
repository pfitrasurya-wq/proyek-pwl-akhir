document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('admin-reservations-data');
    let reservationsData = {};
    if (dataEl) {
        try {
            reservationsData = JSON.parse(dataEl.textContent || '{}') || {};
        } catch (err) {
            reservationsData = {};
        }
    }

    const statusLabels = {
        menunggu: 'Menunggu Bayar',
        terbooking: 'Dibooking',
        selesai: 'Selesai',
        dibatalkan: 'Dibatalkan',
    };

    const paymentLabels = {
        menunggu_pembayaran: 'Menunggu Pembayaran',
        dp_dibayar: 'DP Dibayar (30%)',
        lunas: 'Lunas',
    };

    const causeLabels = {
        pelanggan: 'Permintaan Pelanggan',
        no_show: 'Tidak Hadir (No-Show)',
        kolektif: 'Pihak Kolektif',
    };

    const formatRupiah = (val) => `Rp ${Math.round(Number(val) || 0).toLocaleString('id-ID')}`;

    const closeAllModals = () => {
        document.querySelectorAll('.admin-modal.is-open').forEach((m) => {
            m.classList.remove('is-open');
            m.setAttribute('aria-hidden', 'true');
        });
    };

    const showModal = (modal) => {
        if (!modal) return;
        closeAllModals();
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    };

    const updateAutoRefundUI = (item) => {
        const causeSelect = document.getElementById('adm-cancel-cause');
        const amountDisplay = document.getElementById('adm-cancel-refund-display');
        const refundInput = document.getElementById('adm-cancel-refund-input');
        const noteEl = document.getElementById('adm-cancel-refund-note');
        if (!item || !causeSelect || !amountDisplay || !refundInput || !noteEl) return;

        const cause = causeSelect.value || 'no_show';
        const info = (item.refund_cases && item.refund_cases[cause]) || { amount: 0, percent: 0, note: '-' };
        const amount = Number(info.amount) || 0;

        refundInput.value = amount;
        amountDisplay.textContent = `${formatRupiah(amount)} (${info.percent ?? 0}%)`;
        noteEl.textContent = info.note || '-';
    };

    let activeCancelItem = null;

    const cancelCauseSelect = document.getElementById('adm-cancel-cause');
    if (cancelCauseSelect) {
        cancelCauseSelect.addEventListener('change', () => {
            if (activeCancelItem) {
                updateAutoRefundUI(activeCancelItem);
            }
        });
    }

    const populateDetailModal = (item) => {
        if (!item) return;
        document.getElementById('adm-detail-kode').textContent = item.kode || '-';
        document.getElementById('adm-detail-customer').textContent = item.nama_pelanggan || '-';
        document.getElementById('adm-detail-contact').textContent = `${item.email || '-'} · ${item.no_hp || '-'}`;
        document.getElementById('adm-detail-keperluan').textContent = `Keperluan: ${item.keperluan || '-'}`;
        document.getElementById('adm-detail-room').textContent = item.nama_ruangan || '-';
        document.getElementById('adm-detail-schedule').textContent = `${item.tanggal} · ${item.jam_mulai}–${item.jam_selesai} WIB`;
        document.getElementById('adm-detail-total').textContent = formatRupiah(item.total_harga);
        document.getElementById('adm-detail-opsi').textContent = item.opsi_bayar === 'dp' ? 'DP 30%' : 'LUNAS';
        document.getElementById('adm-detail-paid').textContent = formatRupiah(item.paid);
        document.getElementById('adm-detail-remaining').textContent = formatRupiah(item.remaining);

        const badgesEl = document.getElementById('adm-detail-badges');
        badgesEl.innerHTML = '';
        const statusSpan = document.createElement('span');
        statusSpan.className = `dashboard-status status-${item.status}`;
        statusSpan.textContent = statusLabels[item.status] || item.status;
        const paySpan = document.createElement('span');
        paySpan.className = `reservation-payment-status payment-${item.status_bayar}`;
        paySpan.textContent = paymentLabels[item.status_bayar] || item.status_bayar;
        badgesEl.append(statusSpan, paySpan);

        const extraEl = document.getElementById('adm-detail-extra');
        const extraLines = [];
        if (item.status === 'dibatalkan') {
            extraLines.push(`Status Pembatalan: Dibatalkan (${causeLabels[item.pembatalan_oleh] || item.pembatalan_oleh || '-'})`);
            extraLines.push(`Nominal Refund: ${formatRupiah(item.refund_nominal)}`);
        }
        if (item.cancellation_reason) {
            extraLines.push(`Alasan Batal Pelanggan: ${item.cancellation_reason}`);
        }
        if (item.reschedule_status === 'approved') {
            extraLines.push('Reschedule: Disetujui (kuota 1x sudah digunakan)');
        } else if (item.reschedule_status === 'rejected') {
            extraLines.push('Reschedule: Pengajuan sebelumnya ditolak');
        } else if (item.is_pending_reschedule && item.reschedule_preview) {
            const p = item.reschedule_preview;
            extraLines.push(`Usulan Reschedule: ${p.tanggal} · ${p.jam_mulai}–${p.jam_selesai} WIB`);
        }
        if (item.catatan_admin) {
            extraLines.push(`Catatan Admin: ${item.catatan_admin}`);
        }

        if (extraLines.length > 0) {
            extraEl.innerHTML = '';
            extraLines.forEach((line) => {
                const span = document.createElement('span');
                span.textContent = line;
                extraEl.appendChild(span);
            });
            extraEl.hidden = false;
        } else {
            extraEl.hidden = true;
            extraEl.innerHTML = '';
        }

        const btnReschedule = document.getElementById('adm-detail-open-reschedule');
        const btnCancel = document.getElementById('adm-detail-open-cancel');
        if (btnReschedule) {
            const hasRescheduleRequest = Boolean(item.is_pending_reschedule && item.reschedule_preview);
            btnReschedule.hidden = false;
            btnReschedule.disabled = !hasRescheduleRequest;
            btnReschedule.title = hasRescheduleRequest
                ? 'Tinjau pengajuan reschedule pelanggan'
                : 'Belum ada pengajuan reschedule dari pelanggan';
            btnReschedule.dataset.id = String(item.id);
        }
        if (btnCancel) {
            btnCancel.hidden = !['menunggu', 'terbooking'].includes(item.status);
            btnCancel.dataset.id = String(item.id);
            btnCancel.textContent = item.is_pending_cancel ? 'Tinjau Batal' : 'Batalkan Reservasi';
        }
    };

    const populateCancelModal = (item) => {
        if (!item) return;
        activeCancelItem = item;
        document.getElementById('adm-cancel-kode').textContent = item.kode || '-';
        document.getElementById('adm-cancel-customer').textContent = item.nama_pelanggan || '-';
        document.getElementById('adm-cancel-room-schedule').textContent = `${item.nama_ruangan} · ${item.tanggal} · ${item.jam_mulai}–${item.jam_selesai} WIB`;
        document.getElementById('adm-cancel-paid').textContent = formatRupiah(item.paid);

        const reqBox = document.getElementById('adm-cancel-request-box');
        if (item.is_pending_cancel) {
            document.getElementById('adm-cancel-req-time').textContent = item.cancellation_requested_at || '-';
            document.getElementById('adm-cancel-req-reason').textContent = item.cancellation_reason || 'Tidak mencantumkan alasan';
            reqBox.hidden = false;
        } else {
            reqBox.hidden = true;
        }

        const approveForm = document.getElementById('adm-cancel-approve-form');
        approveForm.action = item.cancel_approve_url;
        approveForm.reset();

        const approveBtn = document.getElementById('adm-cancel-approve-btn');
        approveBtn.textContent = item.is_pending_cancel ? 'Setujui Pembatalan & Buka Jadwal' : 'Batalkan Reservasi';

        const pelangganOpt = cancelCauseSelect.querySelector('option[value="pelanggan"]');
        if (pelangganOpt) {
            pelangganOpt.disabled = !item.is_pending_cancel;
            pelangganOpt.textContent = item.is_pending_cancel
                ? 'Permintaan Pelanggan'
                : 'Permintaan Pelanggan (menunggu pengajuan user)';
        }
        cancelCauseSelect.value = item.is_pending_cancel ? 'pelanggan' : 'no_show';
        updateAutoRefundUI(item);

        const rejectForm = document.getElementById('adm-cancel-reject-form');
        rejectForm.action = item.cancel_reject_url;
        rejectForm.hidden = !item.is_pending_cancel;
    };

    const populateRescheduleModal = (item) => {
        if (!item || !item.reschedule_preview) return;
        const p = item.reschedule_preview;
        document.getElementById('adm-res-kode').textContent = item.kode || '-';
        document.getElementById('adm-res-customer').textContent = item.nama_pelanggan || '-';
        document.getElementById('adm-res-room').textContent = item.nama_ruangan || '-';
        document.getElementById('adm-res-req-time').textContent = item.reschedule_requested_at || '-';
        document.getElementById('adm-res-req-reason').textContent = item.reschedule_reason || 'Tidak mencantumkan alasan';
        document.getElementById('adm-res-under24').hidden = !p.under_24h;

        document.getElementById('adm-res-old-schedule').textContent = `${item.tanggal} · ${item.jam_mulai}–${item.jam_selesai}`;
        document.getElementById('adm-res-old-total').textContent = `Total: ${formatRupiah(item.total_harga)}`;
        document.getElementById('adm-res-new-schedule').textContent = `${p.tanggal} · ${p.jam_mulai}–${p.jam_selesai}`;

        let diffText = '(tanpa selisih harga)';
        if (p.price_diff > 0) {
            diffText = `(+${formatRupiah(p.price_diff)} selisih tambah)`;
        } else if (p.price_diff < 0) {
            diffText = `(-${formatRupiah(Math.abs(p.price_diff))} selisih turun)`;
        }
        document.getElementById('adm-res-new-total').textContent = `Total baru: ${formatRupiah(p.new_total)} ${diffText}`;

        const availEl = document.getElementById('adm-res-availability');
        if (p.is_available) {
            availEl.textContent = 'Tersedia (tidak bentrok)';
            availEl.style.color = '#166534';
        } else {
            availEl.textContent = 'Bentrok dengan reservasi lain — silakan tolak pengajuan ini';
            availEl.style.color = '#b3261e';
        }

        const warnEl = document.getElementById('adm-res-warning');
        warnEl.hidden = true;
        warnEl.textContent = '';
        if (p.overpaid > 0) {
            if (item.opsi_bayar === 'dp' && item.status_bayar === 'dp_dibayar') {
                warnEl.textContent = `Perhatian Kelebihan DP: DP awal (${formatRupiah(item.paid)}) melebihi total baru sebesar ${formatRupiah(p.overpaid)}. Kelebihan DP otomatis dialokasikan sebagai tambahan pelunasan dan dapat dikonfirmasi melalui popup Konfirmasi Pelunasan (sisa pelunasan Rp 0).`;
            } else {
                warnEl.textContent = `Perhatian Lebih Bayar: Pembayaran awal (${formatRupiah(item.paid)}) melebihi total baru sebesar ${formatRupiah(p.overpaid)}. Tidak ada refund otomatis sistem — rincian akan tampil di popup Konfirmasi Pelunasan (sisa pelunasan Rp 0).`;
            }
            warnEl.hidden = false;
        } else if (p.price_diff > 0) {
            warnEl.textContent = `Selisih Tambah Biaya: Pelanggan perlu membayar tambahan ${formatRupiah(p.price_diff)} (sisa pelunasan baru: ${formatRupiah(p.new_remaining)}).`;
            warnEl.hidden = false;
        } else if (p.price_diff < 0 && item.opsi_bayar === 'dp') {
            warnEl.textContent = `Pengurangan Durasi (Opsi DP): DP tetap dialihkan penuh (${formatRupiah(item.paid)}) dan sisa pelunasan berkurang menjadi ${formatRupiah(p.new_remaining)}.`;
            warnEl.hidden = false;
        }

        const approveForm = document.getElementById('adm-res-approve-form');
        approveForm.action = item.reschedule_approve_url;
        approveForm.reset();
        document.getElementById('adm-res-approve-btn').disabled = !p.is_available;

        const rejectForm = document.getElementById('adm-res-reject-form');
        rejectForm.action = item.reschedule_reject_url;
        rejectForm.reset();
    };

    const openModal = (modal, trigger) => {
        const id = trigger.dataset.id;
        const item = id ? reservationsData[id] : null;

        if (modal.id === 'settle-modal') {
            const settleMode = trigger.dataset.settleMode || 'settle';
            document.getElementById('settle-form').action = trigger.dataset.action;
            document.getElementById('settle-code').textContent = trigger.dataset.code;
            document.getElementById('settle-customer').textContent = `${trigger.dataset.customer} · ${trigger.dataset.room}`;

            const titleEl = document.getElementById('settle-modal-title');
            const introEl = document.getElementById('settle-intro');
            const dpLabelEl = document.getElementById('settle-dp-label');
            const extraRow = document.getElementById('settle-extra-credit-row');
            const extraVal = document.getElementById('settle-extra-credit');
            const overpaidRow = document.getElementById('settle-overpaid-row');
            const overpaidLabel = document.getElementById('settle-overpaid-label');
            const overpaidVal = document.getElementById('settle-overpaid');
            const remainingLabel = document.getElementById('settle-remaining-label');
            const rescheduleNote = document.getElementById('settle-reschedule-note');
            const helpEl = document.getElementById('settle-help');
            const submitBtn = document.getElementById('settle-submit-btn');

            if (extraRow) extraRow.hidden = true;
            if (overpaidRow) overpaidRow.hidden = true;
            if (rescheduleNote) rescheduleNote.hidden = true;

            if (settleMode === 'confirm_dp') {
                const totalNum = item ? Number(item.total_harga || 0) : 0;
                const dpTarget = item ? Math.round(totalNum * 0.30) : 0;
                if (titleEl) titleEl.textContent = 'Konfirmasi Penerimaan DP (30%)';
                if (introEl) introEl.textContent = 'Pastikan pelanggan sudah membayar DP 30% di kasir Kolektif. Siapa cepat bayar dia dapat.';
                if (dpLabelEl) dpLabelEl.textContent = 'Sudah dibayar';
                if (remainingLabel) remainingLabel.textContent = 'DP 30% diterima di kasir';
                if (helpEl) helpEl.textContent = 'Setelah dikonfirmasi, status reservasi berubah menjadi Dibooking (jadwal terkunci), antrean menunggu lain yang bentrok dibatalkan otomatis, dan status bayar menjadi DP Dibayar (30%).';
                if (submitBtn) submitBtn.textContent = 'Konfirmasi DP Diterima';

                document.getElementById('settle-total').textContent = item ? formatRupiah(totalNum) : trigger.dataset.total;
                document.getElementById('settle-dp').textContent = 'Rp 0';
                document.getElementById('settle-remaining').textContent = item ? formatRupiah(dpTarget) : trigger.dataset.remaining;
            } else if (settleMode === 'confirm_lunas') {
                if (titleEl) titleEl.textContent = 'Konfirmasi Pembayaran Lunas (Di Tempat)';
                if (introEl) introEl.textContent = 'Pastikan pelanggan sudah membayar penuh 100% di kasir Kolektif. Siapa cepat bayar dia dapat.';
                if (dpLabelEl) dpLabelEl.textContent = 'Sudah dibayar';
                if (remainingLabel) remainingLabel.textContent = 'Nominal dibayar di kasir (100%)';
                if (helpEl) helpEl.textContent = 'Setelah dikonfirmasi, status reservasi berubah menjadi Dibooking (jadwal terkunci), antrean menunggu lain yang bentrok dibatalkan otomatis, dan status bayar menjadi Lunas.';
                if (submitBtn) submitBtn.textContent = 'Konfirmasi Lunas';

                document.getElementById('settle-total').textContent = item ? formatRupiah(item.total_harga) : trigger.dataset.total;
                document.getElementById('settle-dp').textContent = 'Rp 0';
                document.getElementById('settle-remaining').textContent = item ? formatRupiah(item.total_harga) : trigger.dataset.remaining;
            } else if (item) {
                if (titleEl) titleEl.textContent = 'Konfirmasi Pelunasan';
                if (introEl) introEl.textContent = 'Pastikan sisa pembayaran sudah diterima sebelum menandai transaksi ini lunas.';
                if (remainingLabel) remainingLabel.textContent = 'Sisa pelunasan';
                if (helpEl) helpEl.textContent = 'Setelah dikonfirmasi, status bayar menjadi Lunas. Status reservasi tetap Dibooking.';
                if (submitBtn) submitBtn.textContent = 'Konfirmasi Pelunasan';

                document.getElementById('settle-total').textContent = formatRupiah(item.total_harga);
                document.getElementById('settle-dp').textContent = formatRupiah(item.paid);
                document.getElementById('settle-remaining').textContent = formatRupiah(item.remaining);

                if (item.is_rescheduled) {
                    const isLunasOpt = item.opsi_bayar === 'lunas';
                    if (dpLabelEl) {
                        dpLabelEl.textContent = isLunasOpt ? 'Pembayaran awal (Lunas) sudah dibayar' : 'DP awal sudah dibayar';
                    }
                    if (overpaidLabel) {
                        overpaidLabel.textContent = isLunasOpt ? 'Kelebihan bayar di atas total baru' : 'Kelebihan DP di atas total baru';
                    }
                    if (extraRow && extraVal) {
                        const showExtra = !isLunasOpt && Number(item.dp_credit_to_settlement || 0) > 0;
                        extraRow.hidden = !showExtra;
                        if (showExtra) extraVal.textContent = formatRupiah(item.dp_credit_to_settlement);
                    }
                    if (overpaidRow && overpaidVal) {
                        const showOverpaid = Number(item.overpaid || 0) > 0;
                        overpaidRow.hidden = !showOverpaid;
                        if (showOverpaid) overpaidVal.textContent = formatRupiah(item.overpaid);
                    }
                    if (rescheduleNote) {
                        if (isLunasOpt) {
                            if (Number(item.overpaid || 0) > 0) {
                                rescheduleNote.textContent = `Reservasi Lunas hasil reschedule: pembayaran awal (${formatRupiah(item.paid)}) sudah menutup seluruh total jadwal baru (${formatRupiah(item.total_harga)}). Kelebihan bayar ${formatRupiah(item.overpaid)} masuk ke pelunasan / diselesaikan sesuai kesepakatan pengelola — sisa pelunasan Rp 0, klik Konfirmasi Pelunasan untuk menandai Lunas.`;
                            } else {
                                rescheduleNote.textContent = `Reservasi Lunas hasil reschedule (penambahan durasi): pembayaran awal (${formatRupiah(item.paid)}) dialihkan penuh; sisa pelunasan ${formatRupiah(item.remaining)} adalah selisih tambah jadwal baru.`;
                            }
                        } else if (Number(item.overpaid || 0) > 0) {
                            rescheduleNote.textContent = `Reservasi hasil reschedule: DP awal (${formatRupiah(item.paid)}) sudah menutup seluruh total jadwal baru (${formatRupiah(item.total_harga)}). Kelebihan ${formatRupiah(item.overpaid)} masuk ke pelunasan / diselesaikan sesuai kesepakatan pengelola — sisa pelunasan Rp 0, klik Konfirmasi Pelunasan untuk menandai Lunas.`;
                        } else if (Number(item.dp_credit_to_settlement || 0) > 0) {
                            rescheduleNote.textContent = `Reservasi hasil reschedule: DP awal (${formatRupiah(item.paid)}) dialihkan penuh. Kelebihan ${formatRupiah(item.dp_credit_to_settlement)} di atas porsi DP 30% jadwal baru (${formatRupiah(item.dp_new_30)}) otomatis menjadi tambahan pelunasan sehingga sisa pelunasan tinggal ${formatRupiah(item.remaining)}.`;
                        } else {
                            rescheduleNote.textContent = `Reservasi hasil reschedule: pembayaran awal (${formatRupiah(item.paid)}) dialihkan penuh; sisa pelunasan ${formatRupiah(item.remaining)} sudah termasuk selisih tambah jadwal baru.`;
                        }
                        rescheduleNote.hidden = false;
                    }
                } else {
                    if (dpLabelEl) dpLabelEl.textContent = 'DP sudah dibayar (30%)';
                }
            } else {
                if (titleEl) titleEl.textContent = 'Konfirmasi Pelunasan';
                if (introEl) introEl.textContent = 'Pastikan sisa pembayaran sudah diterima sebelum menandai transaksi ini lunas.';
                if (remainingLabel) remainingLabel.textContent = 'Sisa pelunasan';
                if (helpEl) helpEl.textContent = 'Setelah dikonfirmasi, status bayar menjadi Lunas. Status reservasi tetap Dibooking.';
                if (submitBtn) submitBtn.textContent = 'Konfirmasi Pelunasan';
                if (dpLabelEl) dpLabelEl.textContent = 'DP sudah dibayar (30%)';
                document.getElementById('settle-total').textContent = trigger.dataset.total;
                document.getElementById('settle-dp').textContent = trigger.dataset.dp;
                document.getElementById('settle-remaining').textContent = trigger.dataset.remaining;
            }
        } else if (modal.id === 'delete-reservation-modal') {
            document.getElementById('delete-reservation-form').action = trigger.dataset.action;
            document.getElementById('delete-code').textContent = trigger.dataset.code;
            document.getElementById('delete-customer').textContent = trigger.dataset.customer;
            document.getElementById('delete-room').textContent = trigger.dataset.room;
        } else if (modal.id === 'detail-reservation-modal') {
            populateDetailModal(item);
        } else if (modal.id === 'cancel-review-modal') {
            populateCancelModal(item);
        } else if (modal.id === 'reschedule-review-modal') {
            populateRescheduleModal(item);
        }

        showModal(modal);
    };

    document.querySelectorAll('[data-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.dataset.modal);
            if (modal) openModal(modal, trigger);
        });
    });

    const detailRescheduleBtn = document.getElementById('adm-detail-open-reschedule');
    if (detailRescheduleBtn) {
        detailRescheduleBtn.addEventListener('click', () => {
            const item = reservationsData[detailRescheduleBtn.dataset.id];
            populateRescheduleModal(item);
            showModal(document.getElementById('reschedule-review-modal'));
        });
    }

    const detailCancelBtn = document.getElementById('adm-detail-open-cancel');
    if (detailCancelBtn) {
        detailCancelBtn.addEventListener('click', () => {
            const item = reservationsData[detailCancelBtn.dataset.id];
            populateCancelModal(item);
            showModal(document.getElementById('cancel-review-modal'));
        });
    }

    document.querySelectorAll('.admin-modal').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal || event.target.closest('.modal-close')) {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });
});
