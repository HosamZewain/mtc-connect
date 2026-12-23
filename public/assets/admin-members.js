(() => {
    const form = document.querySelector('#member-bulk');
    const select = form?.elements.action;
    if (!select?.options || select.disabled) return;

    const boxes = [...form.querySelectorAll('[data-state]')];
    const master = form.querySelector('[data-all]');
    const clear = form.querySelector('[data-clear]');
    const submit = form.querySelector('button[type=submit]');
    const count = form.querySelector('.selection-count');
    const hint = form.querySelector('.bulk-hint');
    const note = form.elements.note;
    const confirm = form.elements.confirm;
    const states = new Set(boxes.map(box => box.dataset.state));
    const selected = () => boxes.filter(box => box.checked);

    function update() {
        const picked = selected();
        const scope = picked[0]?.dataset.state;
        for (const option of select.options) {
            option.disabled = Boolean(option.value && (!states.has(option.dataset.from) || (scope && option.dataset.from !== scope)));
        }
        const state = scope || select.selectedOptions[0]?.dataset.from;
        const eligible = boxes.filter(box => !state || box.dataset.state === state);
        for (const box of boxes) {
            box.disabled = !eligible.includes(box);
            box.closest('tr').classList.toggle('selected', box.checked);
        }
        const mixed = new Set(eligible.map(box => box.dataset.state)).size > 1;
        master.hidden = false;
        master.disabled = mixed;
        master.checked = picked.length > 0 && picked.length === eligible.length;
        master.indeterminate = picked.length > 0 && !master.checked;
        master.title = mixed ? 'اختار إجراء أو علّم على عضو الأول' : 'تحديد كل المتاحين في الصفحة';
        hint.textContent = mixed ? 'للتحديد الجماعي، اختار إجراء أو حدّد عضو الأول عشان تختار من نفس الحالة.' :
            'التحديد للصفحة الحالية فقط · متاح ' + eligible.length;
        count.textContent = picked.length ? 'المحدد ' + picked.length : 'لم يتم تحديد أعضاء';
        clear.hidden = !picked.length && !select.value;
        const reason = ['revise','rejected','suspended'].includes(select.value);
        note.closest('label').hidden = note.disabled = !reason;
        note.required = reason;
        confirm.closest('label').hidden = confirm.disabled = select.value !== 'suspended';
        confirm.required = !confirm.disabled;
        submit.disabled = !picked.length || !select.value;
        submit.classList.toggle('danger', ['rejected','suspended'].includes(select.value));
    }

    form.addEventListener('change', event => {
        if (event.target === master) {
            for (const box of boxes) if (!box.disabled) box.checked = master.checked;
        }
        if (event.target !== confirm && event.target !== note) confirm.checked = false;
        if (event.target === select) note.value = '';
        update();
    });
    clear.addEventListener('click', () => {
        form.reset();
        update();
    });
    form.addEventListener('submit', event => {
        const action = select.selectedOptions[0].textContent;
        if (!window.confirm('تنفيذ «' + action + '» على ' + selected().length + ' من الأعضاء؟')) event.preventDefault();
    });
    window.addEventListener('pageshow', update);
    update();
})();
