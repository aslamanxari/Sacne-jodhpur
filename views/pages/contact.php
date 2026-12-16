<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';
$contactMapLink = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string)setting('site_address', 'Sri Aurobindo Centre of New Education, Jodhpur, Rajasthan'));

$cInfoHeading  = setting('contact_info_heading', 'Get in touch') ?: 'Get in touch';
$cMapLinkText  = setting('contact_map_link_text', 'Open in Google Maps') ?: 'Open in Google Maps';
$cFormEnabled  = setting('contact_form_enabled', '1') === '1';
$cFormHeading  = setting('contact_form_heading', 'Send us a message') ?: 'Send us a message';
$cFormButton   = setting('contact_form_button', 'Send Message') ?: 'Send Message';
$cLabelName    = setting('contact_label_name', 'Your name *') ?: 'Your name *';
$cLabelPhone   = setting('contact_label_phone', 'Phone number *') ?: 'Phone number *';
$cLabelEmail   = setting('contact_label_email', 'Email') ?: 'Email';
$cLabelSubject = setting('contact_label_subject', 'Subject') ?: 'Subject';
$cLabelMessage = setting('contact_label_message', 'Message *') ?: 'Message *';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8">
    <?php if (has_renderable_content($page['content_html'] ?? '')): ?>
        <div class="max-w-4xl contact-intro">
            <?= resolve_page_dynamic_blocks((string)$page['content_html']) ?>
        </div>
        <style>
            .contact-intro h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin-top: 0.25rem; }
            .contact-intro p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin-top: 0.75rem; max-width: 44rem; }
        </style>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
        <div class="<?= $cFormEnabled ? 'lg:col-span-5' : 'lg:col-span-12' ?> flex flex-col gap-6">
            <div class="bg-white rounded-xl border border-hairline p-6 space-y-4">
                <h2 class="text-xl font-serif-heading text-[#162B4D]"><?= e($cInfoHeading) ?></h2>
                <div class="text-sm text-[#4A524C] space-y-3">
                    <div><span class="text-[#1F2421] font-medium block">Address</span> <?= e(setting('site_address')) ?></div>
                    <div><span class="text-[#1F2421] font-medium block">Phone</span> <?= e(setting('site_phone')) ?> | <?= e(setting('site_mobile')) ?></div>
                    <div>
                        <span class="text-[#1F2421] font-medium block">Email</span>
                        <a href="mailto:<?= e(setting('site_email')) ?>" class="text-[#A84F1A] hover:underline"><?= e(setting('site_email')) ?></a>
                    </div>
                    <div><span class="text-[#1F2421] font-medium block">School timings</span> <?= e(setting('school_timings')) ?></div>
                </div>
                <div class="pt-1">
                    <a href="<?= e($contactMapLink) ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-[#A84F1A] hover:underline">
                        <?= e($cMapLinkText) ?>
                    </a>
                </div>
            </div>
            <?php
            $contactMapEnabled = setting('contact_map_enabled', '1') === '1';
            $contactMapUrl = trim((string)setting('map_embed_url'));
            if ($contactMapEnabled && $contactMapUrl !== ''):
            ?>
                <div class="rounded-xl overflow-hidden border border-hairline bg-white flex-1 min-h-[260px]">
                    <iframe src="<?= e($contactMapUrl) ?>" title="<?= e(setting('site_short_name', 'SACNE')) ?> Campus location map" class="w-full h-full border-0 min-h-[260px]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($cFormEnabled): ?>
        <form id="enquiry-form" method="POST" action="<?= e(url('submit-enquiry')) ?>" class="lg:col-span-7 min-w-0 bg-white rounded-xl border border-hairline p-5 sm:p-8 space-y-5 flex flex-col justify-between">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="type" value="contact">
            <input type="hidden" name="return_slug" value="<?= e($page['slug']) ?>">

            <div class="space-y-5">
                <h2 class="text-2xl font-serif-heading text-[#162B4D]"><?= e($cFormHeading) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contact-name" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e($cLabelName) ?></label>
                        <input id="contact-name" type="text" name="name" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="contact-phone" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e($cLabelPhone) ?></label>
                        <input id="contact-phone" type="tel" name="phone" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="contact-email" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e($cLabelEmail) ?></label>
                        <input id="contact-email" type="email" name="email" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="contact-subject" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e($cLabelSubject) ?></label>
                        <input id="contact-subject" type="text" name="subject" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <?= render_custom_form_fields('contact_custom_fields', 'contact') ?>
                </div>
                <div>
                    <label for="contact-message" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e($cLabelMessage) ?></label>
                    <textarea id="contact-message" name="message" required rows="5" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]"></textarea>
                </div>
            </div>
            <div>
                <button type="submit" class="px-6 py-3 bg-[#162B4D] text-[#F6F4EF] text-sm font-medium rounded-lg hover:opacity-95 transition-opacity">
                    <?= e($cFormButton) ?>
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</section>
