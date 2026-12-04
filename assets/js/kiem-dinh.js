(function (global) {
    'use strict';

    const api = {};

    api.summarize = function (required, unit, groups) {
        let assigned = 0;
        let pass = 0;
        let fail = 0;
        let valid = true;

        const conclusions = groups.map(group => {
            const raw = String(group.qty);
            const qty = Number(raw);
            const validQuantity = /^\d{1,9}(?:\.\d{1,3})?$/.test(raw)
                && Number.isFinite(qty)
                && qty > 0
                && (unit === 'Mét' || Number.isInteger(qty));

            if (!validQuantity) {
                valid = false;
            }

            const complete = group.results.length > 0
                && group.results.every(
                    result => result === 'Đạt' || result === 'Không đạt'
                );

            const conclusion = complete
                ? (group.results.includes('Không đạt') ? 'Không đạt' : 'Đạt')
                : 'Chưa hoàn tất';

            if (validQuantity) {
                const amount = Math.round(qty * 1000);
                assigned += amount;

                if (conclusion === 'Đạt') {
                    pass += amount;
                }

                if (conclusion === 'Không đạt') {
                    fail += amount;
                }
            }

            return conclusion;
        });

        const total = Math.round(Number(required) * 1000);

        return {
            assigned,
            pass,
            fail,
            pending: Math.max(0, total - assigned),
            total,
            valid,
            conclusions,
            complete: valid
                && groups.length > 0
                && assigned === total
                && pass + fail === total
        };
    };

    api.init = function () {
        const form = document.getElementById('kd-form');
        if (!form || form.dataset.initialized === '1') {
            return;
        }

        const container = document.getElementById('kd-items');
        if (!container) {
            return;
        }

        const readonly = container.dataset.readonly === '1';
        const format = value => (value / 1000).toLocaleString('vi-VN');
        const readGroups = item => Array.from(
            item.querySelector('.kd-groups').children
        ).filter(group => group.classList.contains('kd-group'));

        function update(item) {
            const groups = readGroups(item);
            const summary = api.summarize(
                item.dataset.qty,
                item.dataset.unit,
                groups.map(group => ({
                    qty: group.querySelector('.kd-qty').value,
                    results: Array.from(
                        group.querySelectorAll('.kd-criterion-result'),
                        select => select.value
                    )
                }))
            );

            groups.forEach((group, index) => {
                group.querySelector('.kd-group-title').textContent =
                    'Nhóm ' + (index + 1);

                const conclusion = summary.conclusions[index];
                const badge = group.querySelector('.kd-conclusion');
                badge.textContent = conclusion;
                badge.classList.toggle('kd-result-pass', conclusion === 'Đạt');
                badge.classList.toggle('kd-result-fail', conclusion === 'Không đạt');
            });

            item.querySelector('.kd-allocated').textContent = format(summary.assigned);
            item.querySelector('.kd-passed').textContent = format(summary.pass);
            item.querySelector('.kd-failed').textContent = format(summary.fail);
            item.querySelector('.kd-pending').textContent = format(summary.pending);

            const message = item.querySelector('.kd-validation');

            if (!summary.valid) {
                message.textContent =
                    'Kiểm tra số lượng: phải lớn hơn 0, đơn vị đếm phải nguyên.';
            } else if (summary.assigned > summary.total) {
                message.textContent = 'Tổng nhóm vượt số lượng yêu cầu.';
            } else if (summary.pending > 0) {
                message.textContent =
                    'Còn ' + format(summary.pending) + ' '
                    + item.dataset.unit + ' chưa phân nhóm.';
            } else if (summary.complete) {
                message.textContent =
                    'Đã đủ số lượng và kết quả của tất cả tiêu chí.';
            } else {
                message.textContent = 'Cần đánh giá đủ tiêu chí của từng nhóm.';
            }

            message.classList.toggle(
                'kd-invalid',
                !summary.valid || summary.assigned > summary.total
            );

            return summary;
        }

        const items = Array.from(container.querySelectorAll('.kd-item'));

        items.forEach(item => {
            item.addEventListener('input', () => update(item));
            item.addEventListener('change', () => update(item));

            item.addEventListener('click', event => {
                if (readonly) {
                    return;
                }

                const remove = event.target.closest('.kd-remove');
                if (remove) {
                    remove.closest('.kd-group').remove();
                    update(item);
                    return;
                }

                const add = event.target.closest('.kd-add');
                if (!add) {
                    return;
                }

                if (readGroups(item).length >= 100) {
                    document.getElementById('kd-form-error').textContent =
                        'Tối đa 100 nhóm/mặt hàng.';
                    return;
                }

                const template = item.querySelector('.kd-template');
                item.querySelector('.kd-groups').append(
                    template.content.cloneNode(true)
                );
                update(item);
            });

            update(item);
        });

        form.addEventListener('submit', event => {
            if (readonly) {
                event.preventDefault();
                return;
            }

            const error = document.getElementById('kd-form-error');
            error.textContent = '';

            const complete = event.submitter
                && event.submitter.value === 'hoan_tat';

            if (!items.length || (complete && items.some(item => !update(item).complete))) {
                event.preventDefault();
                error.textContent =
                    'Chưa thể hoàn tất: kiểm tra số lượng và đánh giá đủ tiêu chí của mọi mặt hàng.';
                return;
            }

            const payload = {};

            items.forEach(item => {
                payload[item.dataset.id] = readGroups(item).map(group => {
                    const criteria = {};

                    group.querySelectorAll('.kd-criterion').forEach(row => {
                        criteria[row.dataset.id] = {
                            KetQua: row.querySelector('.kd-criterion-result').value,
                            GhiChu: row.querySelector('.kd-criterion-note').value
                        };
                    });

                    return {
                        SoLuong: group.querySelector('.kd-qty').value,
                        GhiChu: group.querySelector('.kd-group-note').value,
                        TieuChi: criteria
                    };
                });
            });

            document.getElementById('kd-payload').value = JSON.stringify(payload);
        });

        form.dataset.initialized = '1';

        if (!readonly && items.length) {
            form.querySelectorAll('[data-kd-save]').forEach(button => {
                button.disabled = false;
            });
        }
    };

    global.KiemDinhPage = api;
})(typeof window !== 'undefined' ? window : globalThis);