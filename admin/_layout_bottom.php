        </main>
    </div>
</div>

<!-- Global Yes / No Confirmation Modal -->
<div id="adminConfirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-900/40 p-4" role="dialog" aria-modal="true" aria-labelledby="adminConfirmTitle">
    <div class="bg-white rounded-xl border border-stone-200 shadow-lg max-w-sm w-full p-5 space-y-4">
        <div class="space-y-1">
            <h3 id="adminConfirmTitle" class="text-sm font-semibold text-stone-900">Confirm Delete</h3>
            <p id="adminConfirmMessage" class="text-sm text-stone-600">Are you sure you want to delete this item?</p>
        </div>
        <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" id="adminConfirmNo" class="px-4 py-2 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                No, Cancel
            </button>
            <button type="button" id="adminConfirmYes" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-xs font-medium text-white transition-colors">
                Yes, Delete
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('adminConfirmModal');
    const msgEl = document.getElementById('adminConfirmMessage');
    const yesBtn = document.getElementById('adminConfirmYes');
    const noBtn = document.getElementById('adminConfirmNo');
    let pendingCallback = null;

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        pendingCallback = null;
    }

    window.adminConfirm = function (message, onConfirm) {
        msgEl.textContent = message || 'Are you sure you want to delete this item?';
        pendingCallback = onConfirm;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        yesBtn.focus();
    };

    yesBtn.addEventListener('click', function () {
        const cb = pendingCallback;
        closeModal();
        if (typeof cb === 'function') cb();
    });

    noBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const msg = form.getAttribute('data-confirm');
        if (!msg) return;
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;
            return;
        }
        e.preventDefault();
        window.adminConfirm(msg, function () {
            form.dataset.confirmed = '1';
            form.submit();
        });
    });

    const scrollKey = 'adminScroll:' + location.pathname;

    function saveScrollPosition() {
        try {
            sessionStorage.setItem(scrollKey, String(window.scrollY));
        } catch (err) {}
    }

    try {
        const savedY = sessionStorage.getItem(scrollKey);
        if (savedY !== null) {
            sessionStorage.removeItem(scrollKey);
            if (!location.hash) {
                const y = parseInt(savedY, 10);
                if (!Number.isNaN(y) && y > 0) {
                    window.scrollTo(0, y);
                }
            }
        }
    } catch (err) {}

    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        saveScrollPosition();
        return nativeSubmit.apply(this, arguments);
    };

    document.addEventListener('submit', function (e) {
        if (!e.defaultPrevented && e.target instanceof HTMLFormElement) {
            saveScrollPosition();
        }
    });

    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');
        if (!link || e.defaultPrevented) return;
        const href = link.getAttribute('href') || '';
        if (
            href.includes('?category=') ||
            href.includes('?type=') ||
            link.hasAttribute('data-preserve-scroll')
        ) {
            saveScrollPosition();
        }
    });
})();
</script>
</body>
</html>
