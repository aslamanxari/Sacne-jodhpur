<?php
$cat = $post['category'] ?: 'School updates';
$author = trim((string)($post['author'] ?? '')) ?: setting('site_short_name', 'SACNE');
$formattedDate = !empty($post['publish_date']) ? date('d M Y', strtotime($post['publish_date'])) : '';
$hasImg = !empty(trim((string)($post['image_path'] ?? '')));
$rawVideo = trim((string)($post['video_path'] ?? ''));
$ytVideoId = '';
if ($rawVideo !== '' && preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([a-zA-Z0-9_-]{6,})#i', $rawVideo, $ytMatch)) {
    $ytVideoId = $ytMatch[1];
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$canonicalUrl = $host . url('blog/' . $post['slug']);

$articleSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => trim((string)($post['meta_title'] ?? '')) ?: $post['title'],
    'description' => trim((string)($post['meta_description'] ?? '')) ?: trim((string)($post['summary'] ?? '')),
    'keywords' => trim((string)($post['primary_keywords'] ?? '')) ?: null,
    'image' => $hasImg ? ($host . upload_url($post['image_path'])) : null,
    'author' => [
        '@type' => 'Organization',
        'name' => $author,
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => setting('site_name', 'SACNE'),
        'url' => $host . url('/'),
    ],
    'datePublished' => $post['publish_date'] ?: date('Y-m-d'),
    'mainEntityOfPage' => $canonicalUrl,
];
$articleSchema = array_filter($articleSchema, static fn($v) => $v !== null && $v !== '');
?>

<style>
.blog-prose { font-size: 1rem; line-height: 1.75; color: #2D332F; }
.blog-prose h2 { font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 500; color: #1F2421; margin: 1.75rem 0 0.75rem; line-height: 1.3; }
.blog-prose h3 { font-family: 'Playfair Display', serif; font-size: 1.25rem; font-weight: 500; color: #1F2421; margin: 1.5rem 0 0.5rem; line-height: 1.35; }
.blog-prose p { margin: 0 0 1rem; color: #3D443F; }
.blog-prose p:last-child { margin-bottom: 0; }
.blog-prose p:has(> br:only-child), .blog-prose p:empty { display: none; }
.blog-prose ul, .blog-prose ol { margin: 0.75rem 0 1.25rem; padding-left: 1.5rem; color: #3D443F; overflow: hidden; }
.blog-prose li { margin-bottom: 0.375rem; padding-left: 0.25rem; }
.blog-prose blockquote { border-left: 3px solid #D97736; background: #F6F4EF; padding: 0.75rem 1rem; border-radius: 0 8px 8px 0; margin: 1.25rem 0; color: #4A524C; overflow: hidden; }
.blog-prose::after { content: ""; display: table; clear: both; }
.blog-prose img { max-width: 100%; height: auto; border-radius: 8px; margin: 1.25rem 0; display: block; }
.blog-prose figure.blog-fig { display: block; float: none; max-width: 100%; width: 100%; margin: 1.25rem 0; }
.blog-prose figure.blog-fig img { width: 100%; height: auto; border-radius: 8px; display: block; margin: 0; }
.blog-prose figure.blog-fig figcaption { margin-top: 0.5rem; font-size: 0.8125rem; line-height: 1.45; color: #6E7570; text-align: center; }
.blog-prose figure.blog-fig figcaption:empty { display: none; }
@media (min-width: 640px) {
    .blog-prose figure.blog-fig.blog-fig-sm { width: 35%; max-width: 35%; }
    .blog-prose figure.blog-fig.blog-fig-md { width: 48%; max-width: 48%; }
    .blog-prose figure.blog-fig.blog-fig-lg { width: 70%; max-width: 70%; }
    .blog-prose figure.blog-fig.blog-fig-xl,
    .blog-prose figure.blog-fig.blog-fig-full { width: 100%; max-width: 100%; }
    .blog-prose figure.blog-fig.blog-fig-left { float: left; margin: 0.25rem 1.5rem 1rem 0; clear: left; }
    .blog-prose figure.blog-fig.blog-fig-right { float: right; margin: 0.25rem 0 1rem 1.5rem; clear: right; }
    .blog-prose figure.blog-fig.blog-fig-center { float: none; margin: 1.5rem auto; clear: both; }
    .blog-prose figure.blog-fig.blog-fig-full { float: none; margin: 1.5rem 0; clear: both; }
}
</style>

<script type="application/ld+json">
<?= json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
</script>

<section class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
    <a href="<?= e(url('blog')) ?>"
       class="inline-flex items-center gap-2 mb-6 text-sm font-medium text-[#4A524C] hover:text-[#A84F1A] transition-colors duration-150">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Back to blog</span>
    </a>

    <article class="bg-white rounded-xl border border-hairline p-6 sm:p-8 md:p-10">
        <header class="pb-6 border-b border-hairline">
            <div class="text-xs font-medium text-[#A84F1A] mb-2">
                <?= e($cat) ?>
            </div>

            <h1 class="text-2xl sm:text-3xl md:text-4xl font-serif-heading text-[#1F2421] leading-snug">
                <?= e($post['title']) ?>
            </h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6E7570]">
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="user" class="w-4 h-4"></i>
                    <?= e($author) ?>
                </span>
                <?php if ($formattedDate): ?>
                    <span class="inline-flex items-center gap-1.5 tabular-nums">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <?= e($formattedDate) ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!empty($post['summary'])): ?>
                <p class="mt-5 text-base sm:text-lg text-[#4A524C] leading-relaxed">
                    <?= e($post['summary']) ?>
                </p>
            <?php endif; ?>
        </header>

        <?php if ($ytVideoId !== ''): ?>
            <div class="mt-6 rounded-lg overflow-hidden border border-hairline bg-black aspect-video">
                <iframe src="https://www.youtube.com/embed/<?= e($ytVideoId) ?>?rel=0" title="<?= e($post['title']) ?>" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>
            </div>
        <?php elseif ($hasImg): ?>
            <div class="mt-6 rounded-lg overflow-hidden border border-hairline bg-[#EFECE4]">
                <img src="<?= e(upload_url($post['image_path'])) ?>" alt="<?= e($post['title']) ?>" class="w-full max-h-[480px] object-cover">
            </div>
        <?php endif; ?>

        <?php if (!empty(trim((string)($post['content_html'] ?? '')))): ?>
            <div class="mt-6 prose-content blog-prose">
                <?= sanitize_html((string)$post['content_html']) ?>
            </div>
        <?php endif; ?>
    </article>

    <?php if (!empty($relatedPosts)): ?>
        <div class="mt-12">
            <h2 class="text-2xl font-serif-heading text-[#1F2421] mb-4">More from the journal</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($relatedPosts as $rp): ?>
                    <a href="<?= e(url('blog/' . $rp['slug'])) ?>"
                       class="bg-white rounded-xl border border-hairline p-5 hover:border-[#1F2421]/25 transition-colors duration-150 flex flex-col justify-between group">
                        <div>
                            <div class="text-xs font-medium text-[#A84F1A] mb-1.5">
                                <?= e($rp['category']) ?>
                            </div>
                            <h3 class="font-serif-heading text-lg text-[#1F2421] group-hover:text-[#A84F1A] transition-colors duration-150 leading-snug">
                                <?= e($rp['title']) ?>
                            </h3>
                            <?php if (!empty($rp['summary'])): ?>
                                <p class="mt-2 text-xs text-[#6E7570] line-clamp-2 leading-relaxed"><?= e($rp['summary']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="mt-4 text-xs font-medium text-[#162B4D] group-hover:text-[#A84F1A] transition-colors duration-150">
                            Read article
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
