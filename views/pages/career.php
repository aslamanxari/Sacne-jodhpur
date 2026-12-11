<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-stretch">
    <div class="lg:col-span-6 prose-content career-info flex flex-col">
        <?= $page['content_html'] ?>
    </div>
    <style>
        .career-info .space-y-3 h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin: 0.25rem 0 0; }
        .career-info .space-y-3 p { font-size: 0.9375rem; line-height: 1.7; color: #4A524C; margin: 0.75rem 0 0; }
        .career-info .divide-y { background-color: #FFFFFF; border-radius: 0.75rem; padding: 0 1.25rem; border: 1px solid var(--hairline); margin-top: 1.5rem; flex: 1; display: flex; flex-direction: column; justify-content: center; }
        .career-info .divide-y p { margin: 0; overflow-wrap: normal; word-break: normal; }
        .career-info .divide-y a { text-decoration: none; }
        .career-info .divide-y a:hover { text-decoration: underline; }
    </style>

    <form id="enquiry-form" method="POST" action="<?= e(url('submit-enquiry')) ?>" enctype="multipart/form-data" class="lg:col-span-6 bg-white rounded-xl border border-hairline p-6 sm:p-8 space-y-5 flex flex-col justify-between">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="type" value="career">
        <input type="hidden" name="return_slug" value="<?= e($page['slug']) ?>">

        <h2 class="text-2xl font-serif-heading text-[#162B4D]">Apply for a position</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="career-name" class="block text-xs font-medium text-[#4A524C] mb-1">Full name *</label>
                <input id="career-name" type="text" name="name" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
            </div>
            <div>
                <label for="career-phone" class="block text-xs font-medium text-[#4A524C] mb-1">Phone number *</label>
                <input id="career-phone" type="tel" name="phone" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
            </div>
            <div>
                <label for="career-email" class="block text-xs font-medium text-[#4A524C] mb-1">Email *</label>
                <input id="career-email" type="email" name="email" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
            </div>
            <div>
                <label for="career-subject" class="block text-xs font-medium text-[#4A524C] mb-1">Position applied for *</label>
                <input id="career-subject" type="text" name="subject" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]" placeholder="PRT / TGT / Music Teacher">
            </div>
        </div>
        <div>
            <label for="career-experience" class="block text-xs font-medium text-[#4A524C] mb-1">Qualification &amp; experience</label>
            <textarea id="career-experience" name="experience" rows="3" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]"></textarea>
        </div>
        <div>
            <label for="career-attachment" class="block text-xs font-medium text-[#4A524C] mb-1.5">Upload resume / CV (PDF/DOC)</label>
            <input id="career-attachment" type="file" name="attachment" accept=".pdf,.doc,.docx" class="block w-full text-sm text-[#4A524C] file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-hairline file:text-xs file:font-medium file:bg-[#F6F4EF] file:text-[#1F2421] hover:file:bg-[#EFECE4]">
        </div>
        <button type="submit" class="px-6 py-3 bg-[#162B4D] text-[#F6F4EF] text-sm font-medium rounded-lg hover:opacity-95 transition-opacity">
            Submit Application
        </button>
    </form>
</section>
<script>
document.querySelectorAll('.career-info a[href^="mailto:"]').forEach(function (link) {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        const email = this.getAttribute('href').replace(/^mailto:/i, '').split('?')[0].trim();
        if (!email) return;
        window.open('https://mail.google.com/mail/?view=cm&fs=1&to=' + encodeURIComponent(email), '_blank', 'noopener,noreferrer');
    });
});
</script>
