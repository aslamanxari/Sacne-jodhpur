<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    if (
        str_starts_with($path, 'http://') ||
        str_starts_with($path, 'https://') ||
        str_starts_with($path, 'mailto:') ||
        str_starts_with($path, 'tel:') ||
        str_starts_with($path, '#')
    ) {
        return $path;
    }
    $path = ltrim($path, '/');
    return $path === '' ? (BASE_URL ?: '/') : BASE_URL . '/' . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    return BASE_URL . '/public/' . $path;
}

function upload_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    return BASE_URL . '/public/uploads/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'page-' . time();
}

function safe_slug(?string $slug, string $fallback = 'contact-us'): string
{
    $clean = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$slug) ?? '', '/');
    return $clean !== '' ? $clean : $fallback;
}

function parse_dmy_date(?string $raw): ?string
{
    $val = trim((string)$raw);
    if ($val === '') {
        return null;
    }
    $valNorm = str_replace('-', '/', $val);
    if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $valNorm)) {
        $dt = DateTimeImmutable::createFromFormat('!d/m/Y', $valNorm);
        $err = DateTimeImmutable::getLastErrors();
        if ($dt && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
            return $dt->format('Y-m-d');
        }
        return null;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $val);
        $err = DateTimeImmutable::getLastErrors();
        if ($dt && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
            return $dt->format('Y-m-d');
        }
    }
    return null;
}

function format_dmy_date(?string $dbDate): string
{
    $val = trim((string)$dbDate);
    if ($val === '') {
        return '';
    }
    $ts = strtotime($val);
    return $ts !== false ? date('d/m/Y', $ts) : '';
}

function tc_signed_url(int $tcId, bool $download = false, int $ttlSeconds = 900): string
{
    $exp = time() + max(60, $ttlSeconds);
    $sig = hash_hmac('sha256', $tcId . '|' . $exp, Auth::csrfToken());
    $qs = http_build_query([
        'exp' => $exp,
        'sig' => $sig,
        'dl'  => $download ? 1 : 0,
    ]);
    return url('tc-file/' . $tcId) . '?' . $qs;
}

function sanitize_html(string $html): string
{
    $html = preg_replace('/<(script|object|embed|applet|meta|link)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
    $html = preg_replace('/<(script|object|embed|applet|meta|link)\b[^>]*\/?>/is', '', $html) ?? $html;
    $html = preg_replace_callback('/<iframe\b[^>]*>.*?<\/iframe>/is', static function (array $m): string {
        $uploadsPrefix = preg_quote(BASE_URL . '/public/uploads/', '/');
        if (preg_match('/\bsrc\s*=\s*["\'](https:\/\/(?:www\.youtube\.com\/embed\/|maps\.google\.com\/|www\.google\.com\/maps)[^"\']*|' . $uploadsPrefix . '[^"\']*)["\']/i', $m[0], $srcMatch)) {
            if (!str_contains($srcMatch[1], '..')) {
                return $m[0];
            }
        }
        return '';
    }, $html) ?? $html;
    $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $html) ?? $html;
    return trim($html);
}

function has_renderable_content(?string $html): bool
{
    $s = (string)$html;
    return trim(strip_tags($s)) !== '' || (bool)preg_match('/<(img|iframe|video|table)\b/i', $s) || str_contains($s, 'data-school-contact-card') || str_contains($s, 'data-page-enquiry-form');
}

function get_all_settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable) {
        // DB might not be seeded yet
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = get_all_settings();
    return $all[$key] ?? $default;
}

function flash(string $key, ?string $message = null, string $type = 'success'): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if ($message !== null) {
        $_SESSION['_flash'][$key] = ['message' => $message, 'type' => $type];
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $data = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $data;
    }
    return null;
}

function get_menus(string $location = 'header'): array
{
    static $publishedSlugs = null;
    if ($publishedSlugs === null) {
        $slugs = db()->query('SELECT slug FROM pages WHERE is_published = 1')->fetchAll(PDO::FETCH_COLUMN);
        $publishedSlugs = array_flip($slugs ?: []);
    }

    $stmt = db()->prepare('SELECT * FROM menus WHERE location = ? AND is_active = 1 ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$location]);
    $rows = $stmt->fetchAll();

    $builtInRoutes = ['blog' => true];
    $tree = [];
    $children = [];
    foreach ($rows as $row) {
        $url = trim((string)($row['url'] ?? ''));
        if ($url !== '' && $url !== '/' && !str_starts_with($url, '#') && !preg_match('#^https?://#i', $url)) {
            $path = ltrim((string)(parse_url($url, PHP_URL_PATH) ?? ''), '/');
            if ($path !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', $path) && !isset($publishedSlugs[$path]) && !isset($builtInRoutes[$path])) {
                continue;
            }
        }

        if ((int)$row['parent_id'] === 0) {
            $row['children'] = [];
            $tree[$row['id']] = $row;
        } else {
            $children[$row['parent_id']][] = $row;
        }
    }
    foreach ($children as $parentId => $items) {
        if (isset($tree[$parentId])) {
            $tree[$parentId]['children'] = $items;
        }
    }
    return array_values($tree);
}

function current_route(): string
{
    $route = $_GET['route'] ?? '';
    return trim($route, '/');
}

function render_school_contact_card_html(string $heading = '', string $description = ''): string
{
    $rows = [];
    if ($addr = setting('site_address')) {
        $rows[] = ['map-pin', 'Campus address', '<div class="text-sm text-[#1F2421] mt-0.5 leading-relaxed">' . e($addr) . '</div>'];
    }
    $phones = array_values(array_filter([setting('site_phone'), setting('site_mobile')], static fn(string $v): bool => trim($v) !== ''));
    if ($phones) {
        $rows[] = ['phone', 'Phone', '<div class="text-sm text-[#1F2421] mt-0.5 tabular-nums">' . e(implode(' · ', $phones)) . '</div>'];
    }
    if ($email = setting('site_email')) {
        $rows[] = ['mail', 'Email', '<a href="mailto:' . e($email) . '" class="text-sm text-[#A84F1A] hover:underline mt-0.5 inline-block">' . e($email) . '</a>'];
    }
    if ($timings = setting('school_timings')) {
        $rows[] = ['clock', 'School hours', '<div class="text-sm text-[#1F2421] mt-0.5 tabular-nums">' . e($timings) . '</div>'];
    }
    if (!$rows) {
        return '';
    }
    $heading = trim($heading);
    $description = trim($description);
    $html = '<div class="school-contact-card not-prose space-y-5" data-school-contact-card="1">';
    if ($heading !== '' || $description !== '') {
        $html .= '<div class="space-y-2">';
        if ($heading !== '') {
            $html .= '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#162B4D]">' . e($heading) . '</h2>';
        }
        if ($description !== '') {
            $html .= '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">' . e($description) . '</p>';
        }
        $html .= '</div>';
    }
    $html .= '<div class="bg-white rounded-xl border border-hairline divide-y divide-[#1F2421]/10 px-5">';
    foreach ($rows as [$icon, $label, $valHtml]) {
        $html .= '<div class="py-3.5 flex items-start gap-3">';
        $html .= '<i data-lucide="' . e($icon) . '" class="w-4 h-4 text-[#6E7570] mt-0.5 shrink-0"></i>';
        $html .= '<div class="min-w-0"><div class="text-xs font-medium text-[#6E7570]">' . e($label) . '</div>' . $valHtml . '</div>';
        $html .= '</div>';
    }
    $html .= '</div></div>';
    return $html;
}

function render_page_enquiry_form_html(string $heading = 'Send us a message', string $button = 'Send Message', string $returnSlug = '', string $extraWrapCls = 'my-6'): string
{
    $heading = trim($heading) !== '' ? trim($heading) : 'Send us a message';
    $button  = trim($button) !== '' ? trim($button) : 'Send Message';
    $slug    = $returnSlug !== '' ? $returnSlug : current_route();
    $csrf    = class_exists('Auth') ? Auth::csrfField() : '';
    $action  = e(url('submit-enquiry'));
    $inputCls = 'w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]';

    return '<div id="enquiry-form" class="bg-white rounded-xl border border-hairline p-5 sm:p-8 not-prose ' . e($extraWrapCls) . '">'
        . '<form method="POST" action="' . $action . '" class="space-y-4">'
        . $csrf
        . '<input type="hidden" name="type" value="contact">'
        . '<input type="hidden" name="return_slug" value="' . e($slug) . '">'
        . '<h2 class="text-2xl font-serif-heading text-[#162B4D]">' . e($heading) . '</h2>'
        . '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">'
        . '<div class="min-w-0"><label class="block text-xs font-medium text-[#4A524C] mb-1">Your name *</label><input type="text" name="name" required class="' . $inputCls . '"></div>'
        . '<div class="min-w-0"><label class="block text-xs font-medium text-[#4A524C] mb-1">Phone number *</label><input type="tel" name="phone" required class="' . $inputCls . '"></div>'
        . '<div class="min-w-0"><label class="block text-xs font-medium text-[#4A524C] mb-1">Email</label><input type="email" name="email" class="' . $inputCls . '"></div>'
        . '<div class="min-w-0"><label class="block text-xs font-medium text-[#4A524C] mb-1">Subject</label><input type="text" name="subject" class="' . $inputCls . '"></div>'
        . '</div>'
        . '<div class="min-w-0"><label class="block text-xs font-medium text-[#4A524C] mb-1">Message *</label><textarea name="message" required rows="4" class="' . $inputCls . '"></textarea></div>'
        . '<button type="submit" class="px-6 py-3 bg-[#162B4D] text-[#F6F4EF] text-sm font-medium rounded-lg hover:opacity-95 transition-opacity">' . e($button) . '</button>'
        . '</form></div>';
}

function resolve_page_dynamic_blocks(string $html, string $returnSlug = ''): string
{
    $extractCard = static function (string $attrs): string {
        $heading = '';
        $desc    = '';
        if (preg_match('/data-heading="([^"]*)"/i', $attrs, $hm)) {
            $heading = html_entity_decode($hm[1], ENT_QUOTES, 'UTF-8');
        }
        if (preg_match('/data-description="([^"]*)"/i', $attrs, $dm)) {
            $desc = html_entity_decode($dm[1], ENT_QUOTES, 'UTF-8');
        }
        return render_school_contact_card_html($heading, $desc);
    };

    $extractForm = static function (string $attrs, string $wrapCls = 'my-0') use ($returnSlug): string {
        $heading = 'Send us a message';
        $button  = 'Send Message';
        if (preg_match('/data-heading="([^"]*)"/i', $attrs, $hm)) {
            $heading = html_entity_decode($hm[1], ENT_QUOTES, 'UTF-8');
        }
        if (preg_match('/data-button="([^"]*)"/i', $attrs, $bm)) {
            $button = html_entity_decode($bm[1], ENT_QUOTES, 'UTF-8');
        }
        return render_page_enquiry_form_html($heading, $button, $returnSlug, $wrapCls);
    };

    if (str_contains($html, 'data-school-contact-card') && str_contains($html, 'data-page-enquiry-form')) {
        $renderPair = static function (string $cardAttrs, string $formAttrs, bool $defaultCardFirst) use ($extractCard, $extractForm): string {
            $pairOrder = 'auto';
            if (preg_match('/data-pair-order="([^"]*)"/i', $formAttrs, $pm) && $pm[1] !== 'auto' && $pm[1] !== '') {
                $pairOrder = $pm[1];
            } elseif (preg_match('/data-pair-order="([^"]*)"/i', $cardAttrs, $cm) && $cm[1] !== 'auto' && $cm[1] !== '') {
                $pairOrder = $cm[1];
            }
            if ($pairOrder === 'stacked') {
                $first = $defaultCardFirst ? $extractCard($cardAttrs) : $extractForm($formAttrs, 'my-6');
                $second = $defaultCardFirst ? $extractForm($formAttrs, 'my-6') : $extractCard($cardAttrs);
                return '<div class="space-y-6 my-6">' . $first . $second . '</div>';
            }
            $cardFirst = match ($pairOrder) {
                'card_left' => true,
                'form_left' => false,
                default     => $defaultCardFirst,
            };
            $cardHtml = '<div class="lg:col-span-5 min-w-0">' . $extractCard($cardAttrs) . '</div>';
            $formHtml = '<div class="lg:col-span-7 min-w-0">' . $extractForm($formAttrs, 'my-0') . '</div>';
            return '<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start not-prose my-6">'
                . ($cardFirst ? $cardHtml . $formHtml : $formHtml . $cardHtml)
                . '</div>';
        };
        $html = preg_replace_callback(
            '~<div\b([^>]*)data-school-contact-card="1"([^>]*)>\s*</div>\s*<div\b([^>]*)data-page-enquiry-form="1"([^>]*)>\s*</div>~is',
            static fn(array $m): string => $renderPair($m[1] . ' ' . $m[2], $m[3] . ' ' . $m[4], true),
            $html
        ) ?? $html;
        $html = preg_replace_callback(
            '~<div\b([^>]*)data-page-enquiry-form="1"([^>]*)>\s*</div>\s*<div\b([^>]*)data-school-contact-card="1"([^>]*)>\s*</div>~is',
            static fn(array $m): string => $renderPair($m[3] . ' ' . $m[4], $m[1] . ' ' . $m[2], false),
            $html
        ) ?? $html;
    }

    if (str_contains($html, 'data-school-contact-card')) {
        $html = preg_replace_callback(
            '~<div\b([^>]*)data-school-contact-card="1"([^>]*)>\s*</div>~is',
            static fn(array $m): string => $extractCard($m[1] . ' ' . $m[2]),
            $html
        ) ?? $html;
    }
    if (str_contains($html, 'data-page-enquiry-form')) {
        $html = preg_replace_callback(
            '~<div\b([^>]*)data-page-enquiry-form="1"([^>]*)>\s*</div>~is',
            static fn(array $m): string => $extractForm($m[1] . ' ' . $m[2], 'my-6'),
            $html
        ) ?? $html;
    }
    return $html;
}

function parse_custom_form_fields(string $settingKey): array
{
    $raw = setting($settingKey, '[]');
    $decoded = json_decode($raw ?: '[]', true);
    if (!is_array($decoded)) {
        return [];
    }
    $allowedTypes = ['text', 'tel', 'email', 'number', 'date', 'textarea', 'select'];
    $fields = [];
    foreach ($decoded as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = trim((string)($row['label'] ?? ''));
        $name = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string)($row['name'] ?? '')))) ?? '';
        $name = trim($name, '_');
        if ($label === '' || $name === '') {
            continue;
        }
        $type = in_array($row['type'] ?? '', $allowedTypes, true) ? (string)$row['type'] : 'text';
        $width = ($row['width'] ?? '') === 'full' ? 'full' : 'half';
        $step = max(1, min(3, (int)($row['step'] ?? 1)));
        $fields[] = [
            'name'        => $name,
            'label'       => $label,
            'type'        => $type,
            'placeholder' => trim((string)($row['placeholder'] ?? '')),
            'required'    => !empty($row['required']),
            'width'       => $width,
            'options'     => trim((string)($row['options'] ?? '')),
            'step'        => $step,
        ];
    }
    return $fields;
}

function sanitize_custom_form_fields(array $rawRows): string
{
    $allowedTypes = ['text', 'tel', 'email', 'number', 'date', 'textarea', 'select'];
    $reserved = ['_csrf', 'type', 'name', 'email', 'phone', 'subject', 'return_slug', 'attachment', 'message', 'experience', 'student_name', 'age_group', 'dob', 'previous_school', 'transport_zone'];
    $usedNames = [];
    $clean = [];
    foreach ($rawRows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = trim((string)($row['label'] ?? ''));
        if ($label === '') {
            continue;
        }
        $rawName = trim((string)($row['name'] ?? ''));
        $base = preg_replace('/[^a-z0-9]+/', '_', strtolower($rawName !== '' ? $rawName : $label)) ?? '';
        $base = trim($base, '_');
        if ($base === '' || in_array($base, $reserved, true)) {
            $base = 'custom_' . ($base !== '' ? $base : 'field');
        }
        $name = $base;
        $idx = 2;
        while (isset($usedNames[$name])) {
            $name = $base . '_' . $idx++;
        }
        $usedNames[$name] = true;

        $type = in_array($row['type'] ?? '', $allowedTypes, true) ? (string)$row['type'] : 'text';
        $width = ($row['width'] ?? '') === 'full' ? 'full' : 'half';
        $step = max(1, min(3, (int)($row['step'] ?? 1)));
        $clean[] = [
            'name'        => $name,
            'label'       => $label,
            'type'        => $type,
            'placeholder' => trim((string)($row['placeholder'] ?? '')),
            'required'    => !empty($row['required']),
            'width'       => $width,
            'options'     => trim((string)($row['options'] ?? '')),
            'step'        => $step,
        ];
    }
    return json_encode($clean, JSON_UNESCAPED_UNICODE) ?: '[]';
}

function render_custom_form_fields(
    string $settingKey,
    string $idPrefix,
    string $focusClass = 'focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]',
    ?int $step = null
): string {
    $fields = parse_custom_form_fields($settingKey);
    if (!$fields) {
        return '';
    }
    $html = '';
    foreach ($fields as $idx => $f) {
        if ($step !== null && (int)$f['step'] !== $step) {
            continue;
        }
        $id = e($idPrefix . '-cf-' . $idx);
        $name = e($f['name']);
        $reqAttr = $f['required'] ? ' required' : '';
        $labelText = e($f['label'] . ($f['required'] && !str_ends_with($f['label'], '*') ? ' *' : ''));
        $colSpan = ($f['width'] === 'full' || $f['type'] === 'textarea') ? 'sm:col-span-2' : '';
        $inputCls = 'w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] ' . $focusClass;

        $html .= '<div class="min-w-0 ' . $colSpan . '">';
        $html .= '<label for="' . $id . '" class="block text-xs font-medium text-[#4A524C] mb-1">' . $labelText . '</label>';
        if ($f['type'] === 'textarea') {
            $html .= '<textarea id="' . $id . '" name="' . $name . '" rows="3" placeholder="' . e($f['placeholder']) . '"' . $reqAttr . ' class="' . $inputCls . '"></textarea>';
        } elseif ($f['type'] === 'select') {
            $opts = preg_split('/[\r\n,]+/', $f['options']) ?: [];
            $opts = array_values(array_filter(array_map('trim', $opts), static fn(string $o): bool => $o !== ''));
            $html .= '<select id="' . $id . '" name="' . $name . '"' . $reqAttr . ' class="' . $inputCls . '">';
            if ($f['placeholder'] !== '') {
                $html .= '<option value="">' . e($f['placeholder']) . '</option>';
            }
            foreach ($opts as $opt) {
                $html .= '<option value="' . e($opt) . '">' . e($opt) . '</option>';
            }
            $html .= '</select>';
        } else {
            $html .= '<input id="' . $id . '" type="' . e($f['type']) . '" name="' . $name . '" placeholder="' . e($f['placeholder']) . '"' . $reqAttr . ' class="' . $inputCls . '">';
        }
        $html .= '</div>';
    }
    return $html;
}

function render_admin_custom_fields_builder(string $inputPrefix, string $settingKey, bool $withSteps = false): void
{
    static $scriptPrinted = false;
    $fields = parse_custom_form_fields($settingKey);
    $uid = preg_replace('/[^a-zA-Z0-9_]/', '_', $inputPrefix);
    $types = [
        'text'     => 'Text',
        'tel'      => 'Phone',
        'email'    => 'Email',
        'number'   => 'Number',
        'date'     => 'Date',
        'textarea' => 'Paragraph (Textarea)',
        'select'   => 'Dropdown (Select)',
    ];
    ?>
    <div class="pt-4 border-t border-slate-100 space-y-3" data-cf-builder data-cf-prefix="<?= e($inputPrefix) ?>" data-cf-steps="<?= $withSteps ? '1' : '0' ?>">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-xs font-medium text-slate-700">Custom Extra Input Fields</div>
                <p class="text-[11px] text-slate-500">Add new fields anytime. Submitted values automatically appear in Enquiries.</p>
            </div>
            <button type="button" onclick="cfAddRow(this)" class="px-3 py-1.5 rounded-lg bg-[#162B4D] text-white text-xs font-medium hover:opacity-95 whitespace-nowrap">
                + Add Input Field
            </button>
        </div>

        <div class="cf-rows space-y-2.5" id="cf-rows-<?= e($uid) ?>">
            <?php foreach ($fields as $fi => $f): ?>
                <div class="cf-row p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 space-y-2.5">
                    <input type="hidden" data-cf-field="name" name="<?= e($inputPrefix) ?>[<?= $fi ?>][name]" value="<?= e($f['name']) ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                        <div class="lg:col-span-4 min-w-0">
                            <label class="block text-[11px] text-slate-500 mb-1">Field Label *</label>
                            <input type="text" data-cf-field="label" name="<?= e($inputPrefix) ?>[<?= $fi ?>][label]" value="<?= e($f['label']) ?>" placeholder="e.g. Guardian Occupation" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                        </div>
                        <div class="lg:col-span-3 min-w-0">
                            <label class="block text-[11px] text-slate-500 mb-1">Input Type</label>
                            <select data-cf-field="type" name="<?= e($inputPrefix) ?>[<?= $fi ?>][type]" onchange="cfToggleOptions(this)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                                <?php foreach ($types as $tk => $tl): ?>
                                    <option value="<?= e($tk) ?>" <?= $f['type'] === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="lg:col-span-2 min-w-0">
                            <label class="block text-[11px] text-slate-500 mb-1">Width</label>
                            <select data-cf-field="width" name="<?= e($inputPrefix) ?>[<?= $fi ?>][width]" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                                <option value="half" <?= $f['width'] === 'half' ? 'selected' : '' ?>>Half</option>
                                <option value="full" <?= $f['width'] === 'full' ? 'selected' : '' ?>>Full</option>
                            </select>
                        </div>
                        <?php if ($withSteps): ?>
                        <div class="lg:col-span-2 min-w-0">
                            <label class="block text-[11px] text-slate-500 mb-1">Step</label>
                            <select data-cf-field="step" name="<?= e($inputPrefix) ?>[<?= $fi ?>][step]" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                                <option value="1" <?= (int)$f['step'] === 1 ? 'selected' : '' ?>>Step 1</option>
                                <option value="2" <?= (int)$f['step'] === 2 ? 'selected' : '' ?>>Step 2</option>
                                <option value="3" <?= (int)$f['step'] === 3 ? 'selected' : '' ?>>Step 3</option>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="<?= $withSteps ? 'lg:col-span-1' : 'lg:col-span-3' ?> flex items-center justify-end gap-1 pt-1">
                            <button type="button" onclick="cfMoveRow(this,-1)" title="Move up" class="px-2 py-1 rounded border border-slate-200 bg-white text-xs text-slate-600 hover:bg-slate-50">&uarr;</button>
                            <button type="button" onclick="cfMoveRow(this,1)" title="Move down" class="px-2 py-1 rounded border border-slate-200 bg-white text-xs text-slate-600 hover:bg-slate-50">&darr;</button>
                            <button type="button" onclick="cfRemoveRow(this)" title="Remove field" class="px-2 py-1 rounded border border-red-200 bg-white text-xs text-red-600 hover:bg-red-50">&times;</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                        <div class="sm:col-span-5 min-w-0">
                            <input type="text" data-cf-field="placeholder" name="<?= e($inputPrefix) ?>[<?= $fi ?>][placeholder]" value="<?= e($f['placeholder']) ?>" placeholder="Placeholder (optional)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                        </div>
                        <div class="sm:col-span-5 min-w-0 cf-options-wrap <?= $f['type'] === 'select' ? '' : 'hidden' ?>">
                            <input type="text" data-cf-field="options" name="<?= e($inputPrefix) ?>[<?= $fi ?>][options]" value="<?= e($f['options']) ?>" placeholder="Dropdown options (comma separated)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" data-cf-field="required" name="<?= e($inputPrefix) ?>[<?= $fi ?>][required]" value="1" <?= $f['required'] ? 'checked' : '' ?> class="rounded">
                                <span>Required</span>
                            </label>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    if (!$scriptPrinted):
        $scriptPrinted = true;
    ?>
    <script>
    function cfReindex(builder) {
        const prefix = builder.dataset.cfPrefix;
        builder.querySelectorAll('.cf-row').forEach(function (row, idx) {
            row.querySelectorAll('[data-cf-field]').forEach(function (el) {
                el.name = prefix + '[' + idx + '][' + el.dataset.cfField + ']';
            });
        });
    }
    function cfToggleOptions(sel) {
        const wrap = sel.closest('.cf-row').querySelector('.cf-options-wrap');
        if (wrap) wrap.classList.toggle('hidden', sel.value !== 'select');
    }
    function cfMoveRow(btn, dir) {
        const row = btn.closest('.cf-row');
        const list = row.parentElement;
        if (dir < 0 && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
        else if (dir > 0 && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
        cfReindex(btn.closest('[data-cf-builder]'));
    }
    function cfRemoveRow(btn) {
        const builder = btn.closest('[data-cf-builder]');
        btn.closest('.cf-row').remove();
        cfReindex(builder);
    }
    function cfAddRow(btn) {
        const builder = btn.closest('[data-cf-builder]');
        const list = builder.querySelector('.cf-rows');
        const withSteps = builder.dataset.cfSteps === '1';
        const idx = list.querySelectorAll('.cf-row').length;
        const prefix = builder.dataset.cfPrefix;
        const stepHtml = withSteps ? `
            <div class="lg:col-span-2 min-w-0">
                <label class="block text-[11px] text-slate-500 mb-1">Step</label>
                <select data-cf-field="step" name="${prefix}[${idx}][step]" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                    <option value="1">Step 1</option>
                    <option value="2">Step 2</option>
                    <option value="3">Step 3</option>
                </select>
            </div>` : '';
        const div = document.createElement('div');
        div.className = 'cf-row p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 space-y-2.5';
        div.innerHTML = `
            <input type="hidden" data-cf-field="name" name="${prefix}[${idx}][name]" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                <div class="lg:col-span-4 min-w-0">
                    <label class="block text-[11px] text-slate-500 mb-1">Field Label *</label>
                    <input type="text" data-cf-field="label" name="${prefix}[${idx}][label]" placeholder="e.g. Guardian Occupation" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                </div>
                <div class="lg:col-span-3 min-w-0">
                    <label class="block text-[11px] text-slate-500 mb-1">Input Type</label>
                    <select data-cf-field="type" name="${prefix}[${idx}][type]" onchange="cfToggleOptions(this)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                        <option value="text">Text</option>
                        <option value="tel">Phone</option>
                        <option value="email">Email</option>
                        <option value="number">Number</option>
                        <option value="date">Date</option>
                        <option value="textarea">Paragraph (Textarea)</option>
                        <option value="select">Dropdown (Select)</option>
                    </select>
                </div>
                <div class="lg:col-span-2 min-w-0">
                    <label class="block text-[11px] text-slate-500 mb-1">Width</label>
                    <select data-cf-field="width" name="${prefix}[${idx}][width]" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                        <option value="half">Half</option>
                        <option value="full">Full</option>
                    </select>
                </div>
                ${stepHtml}
                <div class="${withSteps ? 'lg:col-span-1' : 'lg:col-span-3'} flex items-center justify-end gap-1 pt-1">
                    <button type="button" onclick="cfMoveRow(this,-1)" title="Move up" class="px-2 py-1 rounded border border-slate-200 bg-white text-xs text-slate-600 hover:bg-slate-50">&uarr;</button>
                    <button type="button" onclick="cfMoveRow(this,1)" title="Move down" class="px-2 py-1 rounded border border-slate-200 bg-white text-xs text-slate-600 hover:bg-slate-50">&darr;</button>
                    <button type="button" onclick="cfRemoveRow(this)" title="Remove field" class="px-2 py-1 rounded border border-red-200 bg-white text-xs text-red-600 hover:bg-red-50">&times;</button>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                <div class="sm:col-span-5 min-w-0">
                    <input type="text" data-cf-field="placeholder" name="${prefix}[${idx}][placeholder]" placeholder="Placeholder (optional)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                </div>
                <div class="sm:col-span-5 min-w-0 cf-options-wrap hidden">
                    <input type="text" data-cf-field="options" name="${prefix}[${idx}][options]" placeholder="Dropdown options (comma separated)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" data-cf-field="required" name="${prefix}[${idx}][required]" value="1" class="rounded">
                        <span>Required</span>
                    </label>
                </div>
            </div>`;
        list.appendChild(div);
        div.querySelector('[data-cf-field="label"]').focus();
    }
    </script>
    <?php
    endif;
}
