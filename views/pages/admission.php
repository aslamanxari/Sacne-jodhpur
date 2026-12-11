<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-stretch">
    <div class="lg:col-span-5 prose-content adm-info flex flex-col">
        <?= $page['content_html'] ?>
    </div>
    <style>
        .adm-info .space-y-3 h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin: 0.25rem 0 0; }
        .adm-info .space-y-3 p { font-size: 0.9375rem; line-height: 1.7; color: #4A524C; margin: 0.75rem 0 0; }
        .adm-info .divide-y { background-color: #FFFFFF; border-radius: 0.75rem; padding: 0 1.25rem; border: 1px solid var(--hairline); margin-top: 1.5rem; flex: 1; display: flex; flex-direction: column; justify-content: center; }
        .adm-info .divide-y p { margin: 0; }
        .adm-info .divide-y a { text-decoration: none; }
        .adm-info .divide-y a:hover { text-decoration: underline; }
    </style>

    <div id="enquiry-form" class="lg:col-span-7 flex flex-col">
    <form method="POST" action="<?= e(url('submit-enquiry')) ?>" id="admissionForm"
          class="flex-1 bg-white rounded-xl border border-hairline p-6 sm:p-8 space-y-6 flex flex-col justify-between">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="type" value="admission">
        <input type="hidden" name="return_slug" value="<?= e($page['slug']) ?>">
        <input type="hidden" name="subject" value="Online Admission Enquiry">

        <!-- Progress Header -->
        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs text-[#6E7570]">
                <span id="stepLabel" class="font-medium text-[#1F2421]">Step 1 of 3: Tell us about your child</span>
                <span id="stepPct" class="tabular-nums font-medium">33%</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-[#EFECE4] overflow-hidden">
                <div id="stepBar" class="h-full bg-[#162B4D] transition-all duration-200" style="width: 33%;"></div>
            </div>
        </div>

        <!-- Step 1 -->
        <div class="adm-step space-y-4 flex-1 flex flex-col justify-between" data-step="1">
            <div class="space-y-4">
                <h2 class="text-2xl font-serif-heading text-[#162B4D]">Tell us about your child</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="adm-student-name" class="block text-xs font-medium text-[#4A524C] mb-1">Student full name *</label>
                        <input id="adm-student-name" type="text" name="student_name" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="adm-age-group" class="block text-xs font-medium text-[#4A524C] mb-1">Applying for class / age group</label>
                        <select id="adm-age-group" name="age_group" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <option value="3 to 5 Years (Nursery - KG)">3 to 5 Years (Nursery - KG)</option>
                            <option value="5 to 7 Years (Prep - Class II)">5 to 7 Years (Prep - Class II)</option>
                            <option value="7 to 13 Years (Class III - VIII)">7 to 13 Years (Class III - VIII)</option>
                            <option value="13 to 18 Years (Class IX - XII)">13 to 18 Years (Class IX - XII)</option>
                        </select>
                    </div>
                    <div>
                        <label for="adm-dob" class="block text-xs font-medium text-[#4A524C] mb-1">Date of birth</label>
                        <input id="adm-dob" type="date" name="dob" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="adm-prev-school" class="block text-xs font-medium text-[#4A524C] mb-1">Previous school (if any)</label>
                        <input id="adm-prev-school" type="text" name="previous_school" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                </div>
            </div>
            <div class="pt-4">
                <button type="button" onclick="goAdmStep(2)" class="px-6 py-3 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-sm font-medium hover:opacity-95 transition-opacity">
                    Continue
                </button>
            </div>
        </div>

        <!-- Step 2 -->
        <div class="adm-step hidden space-y-4 flex-1 flex flex-col justify-between" data-step="2">
            <div class="space-y-4">
                <h2 class="text-2xl font-serif-heading text-[#162B4D]">Parent contact &amp; transport</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="adm-parent-name" class="block text-xs font-medium text-[#4A524C] mb-1">Parent / guardian name *</label>
                        <input id="adm-parent-name" type="text" name="name" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="adm-phone" class="block text-xs font-medium text-[#4A524C] mb-1">Mobile number *</label>
                        <input id="adm-phone" type="tel" name="phone" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="adm-email" class="block text-xs font-medium text-[#4A524C] mb-1">Email address</label>
                        <input id="adm-email" type="email" name="email" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label for="adm-transport" class="block text-xs font-medium text-[#4A524C] mb-1">Transport zone (Jodhpur)</label>
                        <select id="adm-transport" name="transport_zone" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <option value="Self / Parent Drop">Self / Parent Drop</option>
                            <option value="Chokha Bypass / Pratap Nagar">Chokha Bypass / Pratap Nagar</option>
                            <option value="Sardarpura / Shastri Nagar">Sardarpura / Shastri Nagar</option>
                            <option value="Paota / Ratanada">Paota / Ratanada</option>
                            <option value="Other Jodhpur Route">Other Jodhpur Route</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="goAdmStep(1)" class="px-5 py-3 rounded-lg border border-hairline text-sm font-medium text-[#4A524C] hover:text-[#1F2421]">Back</button>
                <button type="button" onclick="goAdmStep(3)" class="px-6 py-3 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-sm font-medium hover:opacity-95 transition-opacity">Continue</button>
            </div>
        </div>

        <!-- Step 3 -->
        <div class="adm-step hidden space-y-4 flex-1 flex flex-col justify-between" data-step="3">
            <div class="space-y-4">
                <h2 class="text-2xl font-serif-heading text-[#162B4D]">Additional notes &amp; submit</h2>
                <div>
                    <label for="adm-message" class="block text-xs font-medium text-[#4A524C] mb-1">Questions or special notes for our admission team</label>
                    <textarea id="adm-message" name="message" rows="3" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]"></textarea>
                </div>
                <div class="p-4 rounded-lg bg-[#F6F4EF] border border-hairline text-xs text-[#4A524C] leading-relaxed">
                    Upon submission, our admission office will contact you with campus visit timings and prospectus details.
                </div>
            </div>
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="goAdmStep(2)" class="px-5 py-3 rounded-lg border border-hairline text-sm font-medium text-[#4A524C] hover:text-[#1F2421]">Back</button>
                <button type="submit" class="px-6 py-3 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-sm font-medium hover:opacity-95 transition-opacity">Submit Admission Enquiry</button>
            </div>
        </div>
    </form>
    </div>
</section>

<script>
const admLabels = {
    1: ['Step 1 of 3: Tell us about your child', '33%'],
    2: ['Step 2 of 3: Parent contact & transport', '66%'],
    3: ['Step 3 of 3: Review & submit', '100%']
};
let currentAdmStep = 1;
function goAdmStep(n) {
    if (n > currentAdmStep) {
        const curEl = document.querySelector(`.adm-step[data-step="${currentAdmStep}"]`);
        if (curEl) {
            const fields = curEl.querySelectorAll('input, select, textarea');
            for (const f of fields) {
                if (!f.checkValidity()) {
                    f.reportValidity();
                    return;
                }
            }
        }
    }
    currentAdmStep = n;
    document.querySelectorAll('.adm-step').forEach(el => {
        el.classList.toggle('hidden', Number(el.dataset.step) !== n);
    });
    document.getElementById('stepLabel').textContent = admLabels[n][0];
    document.getElementById('stepPct').textContent = admLabels[n][1];
    document.getElementById('stepBar').style.width = admLabels[n][1];
}
document.getElementById('admissionForm')?.addEventListener('invalid', function (e) {
    const stepEl = e.target.closest('.adm-step');
    if (stepEl && stepEl.classList.contains('hidden')) {
        goAdmStep(Number(stepEl.dataset.step));
    }
}, true);
</script>
