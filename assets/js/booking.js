(() => {
    const form = document.getElementById('booking-form');
    const service = form.elements.service_id;
    const staff = form.elements.staff_id;
    const date = form.elements.date;
    const time = form.elements.time;
    const pkgSelect = document.getElementById('customer_package_id');
    const pkgWrap = document.getElementById('package-use-wrap');
    const promoInput = document.getElementById('promo_code');
    const applyPromoBtn = document.getElementById('apply-promo-btn');
    const promoStatus = document.getElementById('promo-status');
    const paymentWrap = document.getElementById('payment-method-wrap');
    const paymentSelect = document.getElementById('payment_method');
    const paymentHint = document.getElementById('payment-hint');
    const slots = document.getElementById('time-slots');
    const message = document.getElementById('booking-message');
    const stepsEl = document.getElementById('booking-steps');
    let staffRequest = 0;
    let slotRequest = 0;
    let submitting = false;
    let promoState = null;
    let preselectedTime = time.dataset.preselected || '';

    function formatVnd(num) {
        return Number(num || 0).toLocaleString('vi-VN') + ' đ';
    }

    function endTime(start, duration) {
        const [hours, minutes] = start.split(':').map(Number);
        const end = hours * 60 + minutes + Number(duration);
        return [Math.floor(end / 60), end % 60].map(value => String(value).padStart(2, '0')).join(':');
    }

    function updateSteps() {
        if (!stepsEl) return;
        const stepStates = {
            1: Boolean(service.value),
            2: Boolean(service.value && staff.value),
            3: Boolean(service.value && staff.value && date.value),
            4: Boolean(service.value && staff.value && date.value && time.value),
        };
        stepsEl.querySelectorAll('[data-step]').forEach(el => {
            const idx = Number(el.dataset.step);
            const active = idx === 1 || stepStates[idx - 1];
            el.classList.toggle('on', active);
            el.classList.toggle('done', Boolean(stepStates[idx]));
        });
    }

    function syncPackageVisibility() {
        if (!pkgSelect || !pkgWrap) return;
        let hasMatch = false;
        [...pkgSelect.options].forEach(opt => {
            if (!opt.value) return;
            const match = opt.dataset.serviceId === service.value;
            opt.hidden = !match;
            if (match) hasMatch = true;
            if (!match && opt.selected) pkgSelect.value = '';
        });
        pkgWrap.style.display = hasMatch ? 'block' : 'none';
    }

    function updateSummary() {
        const option = service.selectedOptions[0];
        const {name, price, duration, rawPrice} = option ? option.dataset : {};
        const basePrice = Number(rawPrice || 0);
        document.getElementById('sum-name').textContent = name || 'Chưa chọn liệu trình';
        document.getElementById('sum-meta').textContent = name
            ? [price, duration + ' phút'].join(' · ')
            : 'Giá và thời lượng sẽ hiện khi bạn chọn.';

        const sumStaff = document.getElementById('sum-staff');
        if (sumStaff) {
            if (!staff.value) {
                sumStaff.textContent = '';
            } else if (staff.value === 'auto') {
                sumStaff.textContent = 'Chuyên viên: Hệ thống đề xuất chuyên viên rảnh';
            } else if (staff.selectedOptions[0]) {
                sumStaff.textContent = 'Chuyên viên: ' + staff.selectedOptions[0].textContent;
            }
        }
        const formattedDate = date.value ? date.value.split('-').reverse().join('/') : '';
        document.getElementById('sum-time').textContent = time.value && duration
            ? 'Thời gian: ' + (formattedDate ? formattedDate + ' · ' : '') + time.value + ' – ' + endTime(time.value, duration)
            : '';

        const sumMemberDiscount = document.getElementById('sum-member-discount');
        const sumDiscount = document.getElementById('sum-discount');
        const sumTotal = document.getElementById('sum-total');
        const usingPackage = pkgSelect && pkgSelect.value !== '';
        const memberPct = typeof MEMBER_DISCOUNT_PERCENT === 'number' ? MEMBER_DISCOUNT_PERCENT : 0;
        const memberName = typeof MEMBER_TIER_NAME === 'string' ? MEMBER_TIER_NAME : '';
        const memberDisc = memberPct > 0 && basePrice > 0
            ? Math.min(basePrice, Math.max(0, Math.round((basePrice * memberPct / 100) / 1000) * 1000))
            : 0;
        const afterMemberPrice = Math.max(0, basePrice - memberDisc);

        if (!name) {
            if (sumMemberDiscount) sumMemberDiscount.textContent = '';
            if (sumDiscount) sumDiscount.textContent = '';
            if (sumTotal) sumTotal.textContent = '';
        } else if (usingPackage) {
            if (sumMemberDiscount) sumMemberDiscount.textContent = '';
            if (sumDiscount) sumDiscount.textContent = 'Dùng 1 buổi trong gói liệu trình (-' + formatVnd(basePrice) + ')';
            if (sumTotal) sumTotal.textContent = 'Thanh toán: 0 đ (Đã thanh toán theo gói)';
            if (paymentWrap) paymentWrap.style.display = 'none';
        } else {
            if (paymentWrap) paymentWrap.style.display = 'block';
            if (sumMemberDiscount) {
                sumMemberDiscount.textContent = memberDisc > 0
                    ? 'Ưu đãi ' + (memberName || 'thành viên') + ' (-' + memberPct + '%): -' + formatVnd(memberDisc)
                    : '';
            }
            if (promoState && promoState.valid) {
                if (sumDiscount) sumDiscount.textContent = 'Ưu đãi (' + promoState.code + '): -' + formatVnd(promoState.discount);
                if (sumTotal) sumTotal.textContent = 'Thanh toán: ' + formatVnd(promoState.final_price);
                if (paymentWrap && promoState.final_price <= 0) paymentWrap.style.display = 'none';
            } else {
                if (sumDiscount) sumDiscount.textContent = '';
                if (sumTotal) sumTotal.textContent = 'Thanh toán: ' + formatVnd(afterMemberPrice);
                if (paymentWrap && afterMemberPrice <= 0) paymentWrap.style.display = 'none';
            }
        }
        updateSteps();
    }

    function showError(text) {
        message.className = text ? 'alert alert-error' : '';
        message.textContent = text;
    }

    async function applyPromo() {
        const code = promoInput ? promoInput.value.trim() : '';
        promoState = null;
        if (!code) {
            if (promoStatus) promoStatus.textContent = '';
            updateSummary();
            return;
        }
        if (!service.value) {
            if (promoStatus) {
                promoStatus.style.color = 'var(--error)';
                promoStatus.textContent = 'Vui lòng chọn liệu trình trước.';
            }
            return;
        }
        if (promoStatus) {
            promoStatus.style.color = 'var(--muted)';
            promoStatus.textContent = 'Đang kiểm tra mã…';
        }
        try {
            const qs = new URLSearchParams({service_id: service.value, code});
            const res = await fetch(SITE_URL + '/api/check_promo.php?' + qs);
            const data = await res.json();
            if (res.ok && data.valid) {
                promoState = data;
                if (promoStatus) {
                    promoStatus.style.color = 'var(--success)';
                    promoStatus.textContent = 'Đã áp dụng: ' + data.label + ' (-' + formatVnd(data.discount) + ')';
                }
            } else {
                if (promoStatus) {
                    promoStatus.style.color = 'var(--error)';
                    promoStatus.textContent = data.error || 'Mã không hợp lệ.';
                }
            }
        } catch {
            if (promoStatus) {
                promoStatus.style.color = 'var(--error)';
                promoStatus.textContent = 'Không kiểm tra được mã ưu đãi.';
            }
        }
        updateSummary();
    }

    async function loadStaff() {
        const request = ++staffRequest;
        const serviceId = service.value;
        staff.replaceChildren(new Option(serviceId ? 'Đang tải chuyên viên…' : '— Chọn liệu trình trước —', ''));
        staff.disabled = true;
        if (!serviceId) {
            loadTimeSlots();
            return;
        }

        try {
            const response = await fetch(SITE_URL + '/api/get_staff.php?service_id=' + encodeURIComponent(serviceId));
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== staffRequest) return;
            staff.replaceChildren();
            if (!data.staff.length) {
                staff.add(new Option('Chưa có chuyên viên cho liệu trình này', ''));
            } else {
                staff.add(new Option('Hệ thống đề xuất chuyên viên rảnh', 'auto'));
                data.staff.forEach(person => staff.add(new Option(person.full_name, person.id)));
                const canPreselect = typeof PRESELECTED_STAFF_ID === 'number' && PRESELECTED_STAFF_ID > 0
                    && data.staff.some(p => Number(p.id) === PRESELECTED_STAFF_ID);
                staff.value = canPreselect ? String(PRESELECTED_STAFF_ID) : 'auto';
            }
        } catch {
            if (request === staffRequest) staff.replaceChildren(new Option('Lỗi tải. Chọn lại liệu trình.', ''));
        } finally {
            if (request === staffRequest) {
                staff.disabled = submitting;
                loadTimeSlots();
            }
        }
    }

    function addButton(label, action, selected) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'time-slot-btn';
        button.textContent = label;
        if (selected !== undefined) button.setAttribute('aria-pressed', selected);
        button.addEventListener('click', action);
        slots.append(button);
        return button;
    }

    async function loadTimeSlots() {
        const request = ++slotRequest;
        time.value = '';
        updateSummary();
        if (!service.value || !staff.value || !date.value) {
            slots.textContent = 'Chọn liệu trình, chuyên viên và ngày.';
            return;
        }

        slots.innerHTML = '<span class="muted">Đang kiểm tra khung giờ trống…</span>';
        const query = new URLSearchParams({service_id: service.value, staff_id: staff.value, date: date.value, suggest: '1'});
        try {
            const response = await fetch(SITE_URL + '/api/check_availability.php?' + query);
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== slotRequest) return;
            const requestedTime = preselectedTime;
            preselectedTime = '';
            slots.replaceChildren();
            if (!data.slots.length) {
                const note = document.createElement('p');
                note.textContent = data.suggestions && data.suggestions.length
                    ? 'Ngày này đã hết chỗ. Chọn một ngày khác còn trống:'
                    : 'Không tìm thấy giờ trống trong 14 ngày tiếp theo. Hãy chọn ngày hoặc chuyên viên khác.';
                slots.append(note);
                (data.suggestions || []).forEach(suggestion => {
                    addButton(suggestion.date.split('-').reverse().join('/') + ' · từ ' + suggestion.first_slot, () => {
                        date.value = suggestion.date;
                        showError('');
                        loadTimeSlots();
                    });
                });
                return;
            }
            data.slots.forEach(slot => {
                const count = data.slot_counts && data.slot_counts[slot] ? data.slot_counts[slot] : null;
                const button = addButton(slot, () => {
                    slots.querySelectorAll('button').forEach(item => {
                        item.classList.toggle('selected', item === button);
                        item.setAttribute('aria-pressed', item === button);
                    });
                    time.value = slot;
                    showError('');
                    updateSummary();
                }, false);
                if (count && count > 1) {
                    button.title = count + ' chuyên viên rảnh giờ này';
                }
                if (slot === requestedTime) button.click();
            });
            if (requestedTime && !time.value) showError('Khung giờ đã chọn không còn trống. Vui lòng chọn giờ khác.');
        } catch {
            if (request !== slotRequest) return;
            slots.textContent = 'Không tải được khung giờ. ';
            addButton('Thử lại', loadTimeSlots);
        }
    }

    service.addEventListener('change', () => {
        preselectedTime = '';
        showError('');
        promoState = null;
        if (promoStatus) promoStatus.textContent = '';
        syncPackageVisibility();
        loadStaff();
    });
    staff.addEventListener('change', () => { preselectedTime = ''; showError(''); loadTimeSlots(); });
    date.addEventListener('change', () => { preselectedTime = ''; showError(''); loadTimeSlots(); });
    function syncPaymentHint() {
        if (!paymentSelect || !paymentHint) return;
        const map = {
            cash: paymentHint.dataset.cash || '',
            bank_qr: paymentHint.dataset.bankQr || '',
            vnpay: paymentHint.dataset.vnpay || '',
        };
        paymentHint.textContent = map[paymentSelect.value] || '';
    }

    if (pkgSelect) pkgSelect.addEventListener('change', updateSummary);
    if (paymentSelect) paymentSelect.addEventListener('change', syncPaymentHint);
    if (applyPromoBtn) applyPromoBtn.addEventListener('click', applyPromo);

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!IS_LOGGED_IN || submitting) return;
        if (!time.value) {
            showError('Vui lòng chọn khung giờ.');
            return;
        }

        const body = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn ? submitBtn.textContent : '';
        const controls = [...form.querySelectorAll('select, input, textarea, button')].filter(control => !control.disabled);
        controls.forEach(control => { control.disabled = true; });
        if (submitBtn) submitBtn.textContent = 'Đang giữ lịch…';
        submitting = true;
        showError('');
        try {
            const response = await fetch(SITE_URL + '/api/book_appointment.php', {method: 'POST', body});
            const data = await response.json();
            if (response.ok && data.redirect) {
                window.location.assign(data.redirect);
                return;
            }
            showError(data.error || 'Không thể lưu lịch. Vui lòng thử lại.');
            if (response.status === 409) await loadTimeSlots();
        } catch {
            showError('Không nhận được kết quả. Hãy kiểm tra mục Lịch hẹn của tôi trước khi gửi lại.');
        } finally {
            submitting = false;
            controls.forEach(control => { control.disabled = false; });
            if (submitBtn) submitBtn.textContent = originalBtnText;
        }
    });

    syncPackageVisibility();
    syncPaymentHint();
    updateSummary();
    if (service.value) {
        loadStaff();
    } else {
        updateSteps();
    }
})();
