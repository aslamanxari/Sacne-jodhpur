<?php
$assistantBrand = trim((string)setting('site_short_name', 'SACNE')) ?: 'SACNE';
$assistantLogo = setting('logo_path') ? upload_url(setting('logo_path')) : '';
$assistantContactUrl = url(trim((string)setting('header_cta_url', 'contact-us')) ?: 'contact-us');
$assistantPhone = trim((string)setting('site_phone', ''));
$assistantMobile = trim((string)setting('site_mobile', ''));
$assistantPrimaryPhone = $assistantPhone !== '' ? $assistantPhone : trim((string)explode(',', $assistantMobile)[0]);
$assistantPhoneHref = $assistantPrimaryPhone !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $assistantPrimaryPhone) : '';
$assistantEmail = trim((string)setting('site_email', ''));
$assistantTimings = trim((string)setting('school_timings', ''));
$assistantSearchEndpoint = url('api/school-search');
?>
<div id="schoolAssistantRoot" class="fixed bottom-12 right-4 sm:bottom-14 sm:right-6 z-50 font-sans flex flex-col items-end">
    <!-- Chatbot Window -->
    <div id="schoolAssistantPanel"
         role="dialog"
         aria-modal="false"
         aria-labelledby="schoolAssistantTitle"
         class="hidden mb-3 w-[calc(100vw-2rem)] sm:w-[376px] h-[min(480px,calc(100vh-8rem))] flex flex-col bg-[#F6F4EF] rounded-2xl border border-[#1F2421]/14 shadow-[0_20px_48px_-12px_rgba(15,23,20,0.28)] overflow-hidden origin-bottom-right transition-[opacity,transform] duration-150 ease-out opacity-0 translate-y-2">
        <!-- Chatbot Header -->
        <div class="px-4 py-3 bg-[#162B4D] text-[#F6F4EF] flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <?php if ($assistantLogo !== ''): ?>
                    <img src="<?= e($assistantLogo) ?>" alt="<?= e($assistantBrand) ?>" class="w-9 h-9 rounded-lg object-cover bg-white border border-white/15 shrink-0">
                <?php else: ?>
                    <div class="w-9 h-9 rounded-lg bg-[#D97736] text-white flex items-center justify-center shrink-0">
                        <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div id="schoolAssistantTitle" class="font-serif-heading text-sm font-medium text-white leading-tight truncate"><?= e($assistantBrand) ?> Assistant</div>
                    <div class="text-xs text-[#B8C4D8] leading-tight truncate mt-0.5">School help desk</div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button id="schoolAssistantReset"
                        type="button"
                        title="New conversation"
                        aria-label="Reset conversation"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-[#B8C4D8] hover:text-white hover:bg-white/10 transition-colors duration-150">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </button>
                <button id="schoolAssistantClose"
                        type="button"
                        aria-label="Close school assistant"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-[#B8C4D8] hover:text-white hover:bg-white/10 transition-colors duration-150">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Message Thread -->
        <div id="schoolAssistantStream" class="flex-1 overflow-y-auto p-4 space-y-3" style="scrollbar-width: thin;">
            <!-- Initial Bot Greeting -->
            <div class="flex items-start gap-2">
                <div class="w-7 h-7 rounded-full bg-[#162B4D] text-white flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i>
                </div>
                <div class="flex-1 min-w-0 space-y-2.5">
                    <div class="bg-white border border-hairline rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-sm text-[#1F2421] leading-relaxed">
                        Hello. Ask about admissions, fees, transfer certificates, notices, or campus details.
                    </div>
                    <div class="bg-white border border-hairline rounded-xl divide-y divide-[#1F2421]/8 overflow-hidden" id="schoolAssistantChips">
                        <?php
                        $starterPrompts = [
                            ['Admission', 'Admission process & forms'],
                            ['Fee structure', 'Fee structure 2026–27'],
                            ['Transfer certificate', 'Verify or download Transfer Certificate'],
                            ['Notices', 'Latest school notices & circulars'],
                            ['School timings', 'School hours & contact details'],
                        ];
                        foreach ($starterPrompts as [$queryVal, $promptLabel]):
                        ?>
                            <button type="button"
                                    data-school-topic="<?= e($queryVal) ?>"
                                    class="w-full px-3 py-2 text-left text-xs font-medium text-[#1F2421] hover:bg-[#FAF8F4] hover:text-[#A84F1A] flex items-center justify-between gap-2 transition-colors duration-150">
                                <span class="truncate"><?= e($promptLabel) ?></span>
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#6E7570] shrink-0"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chat Input Composer -->
        <form id="schoolAssistantForm" class="p-3 bg-white border-t border-hairline shrink-0" autocomplete="off">
            <div class="flex items-center gap-2 p-1 rounded-xl border border-hairline bg-[#F6F4EF] focus-within:bg-white focus-within:border-[#162B4D]/35 transition-colors duration-150">
                <input id="schoolAssistantInput"
                       type="text"
                       name="q"
                       placeholder="Ask about admissions, fees, TC"
                       aria-label="Ask a school question"
                       maxlength="100"
                       class="flex-1 min-w-0 px-2.5 py-1.5 bg-transparent text-sm text-[#1F2421] placeholder-[#6E7570] focus:outline-none">
                <button id="schoolAssistantSubmit"
                        type="submit"
                        aria-label="Send message"
                        class="w-8 h-8 rounded-lg bg-[#D97736] text-white inline-flex items-center justify-center hover:bg-[#c5682b] transition-colors duration-150 shrink-0">
                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Bottom-Right Chatbot Launcher -->
    <button id="schoolAssistantToggle"
            type="button"
            aria-expanded="false"
            aria-controls="schoolAssistantPanel"
            aria-label="Open school help desk"
            class="h-11 px-4 rounded-full bg-[#D97736] text-white border border-white/25 shadow-[0_10px_28px_-6px_rgba(15,23,20,0.35)] inline-flex items-center gap-2 text-sm font-medium hover:bg-[#c5682b] transition-colors duration-150">
        <i data-lucide="message-circle" class="w-4 h-4 shrink-0"></i>
        <span>School Chat</span>
    </button>
</div>

<script>
(function () {
    const endpoint = <?= json_encode($assistantSearchEndpoint, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
    const contactInfo = {
        url: <?= json_encode($assistantContactUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>,
        phone: <?= json_encode($assistantPrimaryPhone, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        phoneHref: <?= json_encode($assistantPhoneHref, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        email: <?= json_encode($assistantEmail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        timings: <?= json_encode($assistantTimings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        brand: <?= json_encode($assistantBrand, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };

    const root = document.getElementById('schoolAssistantRoot');
    const panel = document.getElementById('schoolAssistantPanel');
    const toggleBtn = document.getElementById('schoolAssistantToggle');
    const closeBtn = document.getElementById('schoolAssistantClose');
    const resetBtn = document.getElementById('schoolAssistantReset');
    const form = document.getElementById('schoolAssistantForm');
    const input = document.getElementById('schoolAssistantInput');
    const stream = document.getElementById('schoolAssistantStream');

    if (!root || !panel || !toggleBtn || !form || !input || !stream) return;

    const STORAGE_KEY = 'sacne_school_chat_v1';
    const initialMarkup = stream.innerHTML;
    let isOpen = false;
    let activeController = null;
    let chatHistory = [];

    function loadHistory() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                chatHistory = parsed.slice(-20);
            }
        } catch (_) {
            chatHistory = [];
        }
    }

    function saveHistory() {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(chatHistory.slice(-20)));
        } catch (_) {
            // Ignore storage quota errors
        }
    }

    function appendUserBubble(q) {
        const userEl = document.createElement('div');
        userEl.className = 'flex justify-end';
        userEl.innerHTML = '<div class="max-w-[80%] px-3.5 py-2 rounded-2xl rounded-tr-sm bg-[#162B4D] text-white text-sm leading-relaxed">' + escHtml(q) + '</div>';
        stream.appendChild(userEl);
    }

    function restoreChat() {
        loadHistory();
        if (chatHistory.length === 0) return;
        for (let i = 0; i < chatHistory.length; i++) {
            const entry = chatHistory[i];
            if (!entry || typeof entry !== 'object') continue;
            if (entry.role === 'user' && entry.query) {
                appendUserBubble(entry.query);
            } else if (entry.role === 'bot') {
                const botEl = document.createElement('div');
                if (entry.data && entry.data.total && (entry.data.reply || (Array.isArray(entry.data.groups) && entry.data.groups.length > 0))) {
                    botEl.innerHTML = botWrapper(buildResultsHtml(entry.data));
                } else {
                    botEl.innerHTML = botWrapper(buildContactFallbackHtml(entry.query || ''));
                }
                stream.appendChild(botEl);
            }
        }
        scrollBottom();
    }

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function safeHref(raw) {
        const u = String(raw ?? '').trim();
        if (u.startsWith('/') || u.startsWith('#') || u.startsWith('http://') || u.startsWith('https://') || u.startsWith('mailto:') || u.startsWith('tel:')) {
            return u;
        }
        return '#';
    }

    function iconSvg(name) {
        const map = {
            'graduation-cap': '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>',
            'file-text': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>',
            'bell': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>',
            'folder': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>',
            'book-open': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>',
            'users': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            'map-pin': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>',
            'phone': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
            'mail': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
            'clock': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
            'arrow-right': '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 shrink-0"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>'
        };
        return map[name] || map['file-text'];
    }

    function scrollBottom() {
        stream.scrollTop = stream.scrollHeight;
    }

    function botWrapper(innerHtml) {
        return '<div class="flex items-start gap-2">' +
            '<div class="w-7 h-7 rounded-full bg-[#162B4D] text-white flex items-center justify-center shrink-0 mt-0.5">' +
                iconSvg('graduation-cap') +
            '</div>' +
            '<div class="max-w-[85%] min-w-0 bg-white border border-hairline rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-sm text-[#1F2421]">' +
                innerHtml +
            '</div>' +
        '</div>';
    }

    function buildResultsHtml(data) {
        const intro = data.reply
            ? escHtml(data.reply)
            : ('Here is what I found on the ' + escHtml(contactInfo.brand) + ' website:');
        const groups = Array.isArray(data.groups) ? data.groups : [];
        if (groups.length === 0) {
            return '<div class="text-sm text-[#1F2421] leading-relaxed">' + intro + '</div>';
        }
        const blocks = groups.map(function (group) {
            const links = group.items.map(function (item) {
                const targetAttr = item.external ? ' target="_blank" rel="noopener noreferrer"' : '';
                return '<a href="' + escHtml(safeHref(item.url)) + '"' + targetAttr + ' class="group flex items-center justify-between gap-2 py-2 hover:text-[#A84F1A] transition-colors duration-150">' +
                    '<div class="flex items-start gap-2 min-w-0">' +
                        '<span class="text-[#6E7570] group-hover:text-[#A84F1A] mt-0.5 transition-colors duration-150">' + iconSvg(item.icon) + '</span>' +
                        '<div class="min-w-0">' +
                            '<div class="text-sm font-medium text-[#1F2421] group-hover:text-[#A84F1A] leading-snug truncate">' + escHtml(item.title) + '</div>' +
                            (item.meta ? '<div class="text-xs text-[#6E7570] leading-snug truncate">' + escHtml(item.meta) + '</div>' : '') +
                        '</div>' +
                    '</div>' +
                    '<span class="text-[#6E7570] group-hover:text-[#A84F1A] shrink-0">' + iconSvg('arrow-right') + '</span>' +
                '</a>';
            }).join('');

            return '<div class="pt-2 first:pt-0">' +
                '<div class="text-[11px] font-medium text-[#6E7570] mb-1">' + escHtml(group.category) + '</div>' +
                '<div class="divide-y divide-[#1F2421]/8">' + links + '</div>' +
            '</div>';
        }).join('');

        return '<div class="space-y-2">' +
            '<div class="text-sm text-[#1F2421] leading-relaxed">' + intro + '</div>' +
            '<div class="space-y-2 divide-y divide-[#1F2421]/10 border-t border-hairline pt-2">' + blocks + '</div>' +
        '</div>';
    }

    function buildContactFallbackHtml(query) {
        let rows = '';
        if (contactInfo.phone) {
            rows += '<a href="' + escHtml(safeHref(contactInfo.phoneHref)) + '" class="flex items-center gap-2 py-1.5 text-xs text-[#1F2421] hover:text-[#A84F1A] transition-colors duration-150">' +
                '<span class="text-[#6E7570]">' + iconSvg('phone') + '</span>' +
                '<span class="tabular-nums">' + escHtml(contactInfo.phone) + '</span>' +
            '</a>';
        }
        if (contactInfo.email) {
            rows += '<a href="mailto:' + escHtml(contactInfo.email) + '" class="flex items-center gap-2 py-1.5 text-xs text-[#1F2421] hover:text-[#A84F1A] transition-colors duration-150">' +
                '<span class="text-[#6E7570]">' + iconSvg('mail') + '</span>' +
                '<span class="truncate">' + escHtml(contactInfo.email) + '</span>' +
            '</a>';
        }
        if (contactInfo.timings) {
            rows += '<div class="flex items-center gap-2 py-1.5 text-xs text-[#4A524C]">' +
                '<span class="text-[#6E7570]">' + iconSvg('clock') + '</span>' +
                '<span class="tabular-nums">' + escHtml(contactInfo.timings) + '</span>' +
            '</div>';
        }

        return '<div class="space-y-2.5">' +
            '<p class="text-sm text-[#1F2421] leading-relaxed">I couldn\'t find "' + escHtml(query) + '" in our school records. Please contact the school office directly:</p>' +
            (rows ? '<div class="divide-y divide-[#1F2421]/10 border-t border-b border-hairline py-0.5">' + rows + '</div>' : '') +
            '<a href="' + escHtml(safeHref(contactInfo.url)) + '" class="w-full h-9 px-3 rounded-lg bg-[#D97736] text-white text-xs font-medium inline-flex items-center justify-center gap-1.5 hover:bg-[#c5682b] transition-colors duration-150">' +
                '<span>Contact school office</span>' +
                iconSvg('arrow-right') +
            '</a>' +
        '</div>';
    }

    async function sendQuery(rawQuery) {
        const q = rawQuery.trim();
        if (q === '') return;

        // Append user bubble
        appendUserBubble(q);

        // Append pending bot bubble
        const botEl = document.createElement('div');
        botEl.innerHTML = botWrapper('<span class="inline-flex items-center gap-1 py-1 text-[#6E7570]"><span class="w-1.5 h-1.5 rounded-full bg-[#6E7570]/60"></span><span class="w-1.5 h-1.5 rounded-full bg-[#6E7570]/60"></span><span class="w-1.5 h-1.5 rounded-full bg-[#6E7570]/60"></span></span>');
        stream.appendChild(botEl);
        scrollBottom();

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        try {
            const [res] = await Promise.all([
                fetch(endpoint + '?q=' + encodeURIComponent(q), {
                    signal: activeController.signal,
                    headers: { 'Accept': 'application/json' }
                }),
                new Promise(function (resolve) { setTimeout(resolve, 220); })
            ]);
            if (!res.ok) throw new Error('Search failed');
            const data = await res.json();

            const hasReplyOrGroups = Boolean(data.total && (data.reply || (Array.isArray(data.groups) && data.groups.length > 0)));
            chatHistory.push({ role: 'user', query: q });
            if (!hasReplyOrGroups) {
                botEl.innerHTML = botWrapper(buildContactFallbackHtml(data.query || q));
                chatHistory.push({ role: 'bot', query: data.query || q, data: null });
            } else {
                botEl.innerHTML = botWrapper(buildResultsHtml(data));
                chatHistory.push({ role: 'bot', query: data.query || q, data: data });
            }
            saveHistory();
            scrollBottom();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            botEl.innerHTML = botWrapper(buildContactFallbackHtml(q));
            chatHistory.push({ role: 'user', query: q });
            chatHistory.push({ role: 'bot', query: q, data: null });
            saveHistory();
            scrollBottom();
        }
    }

    function openPanel() {
        if (isOpen) return;
        isOpen = true;
        panel.classList.remove('hidden');
        scrollBottom();
        requestAnimationFrame(function () {
            panel.classList.remove('opacity-0', 'translate-y-2');
            panel.classList.add('opacity-100', 'translate-y-0');
        });
        toggleBtn.setAttribute('aria-expanded', 'true');
        setTimeout(function () { input.focus(); }, 50);
    }

    function closePanel() {
        if (!isOpen) return;
        isOpen = false;
        panel.classList.remove('opacity-100', 'translate-y-0');
        panel.classList.add('opacity-0', 'translate-y-2');
        toggleBtn.setAttribute('aria-expanded', 'false');
        setTimeout(function () {
            if (!isOpen) {
                panel.classList.add('hidden');
            }
        }, 150);
    }

    toggleBtn.addEventListener('click', function () {
        isOpen ? closePanel() : openPanel();
    });

    closeBtn?.addEventListener('click', closePanel);

    resetBtn?.addEventListener('click', function () {
        if (activeController) activeController.abort();
        chatHistory = [];
        try { sessionStorage.removeItem(STORAGE_KEY); } catch (_) {}
        stream.innerHTML = initialMarkup;
        input.value = '';
        input.focus();
    });

    restoreChat();

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const val = input.value;
        if (!val.trim()) return;
        input.value = '';
        sendQuery(val);
    });

    stream.addEventListener('click', function (e) {
        const chip = e.target.closest('[data-school-topic]');
        if (chip) {
            const topic = chip.getAttribute('data-school-topic') || '';
            sendQuery(topic);
            return;
        }
        const link = e.target.closest('a[href]');
        if (link && link.hash && link.pathname === window.location.pathname) {
            closePanel();
        }
    });

    document.addEventListener('click', function (e) {
        if (isOpen && !root.contains(e.target)) {
            closePanel();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen) {
            closePanel();
            toggleBtn.focus();
            return;
        }
        if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
            const tag = (document.activeElement?.tagName || '').toLowerCase();
            const isEditable = tag === 'input' || tag === 'textarea' || tag === 'select' || document.activeElement?.isContentEditable;
            if (!isEditable) {
                e.preventDefault();
                openPanel();
            }
        }
    });
})();
</script>
