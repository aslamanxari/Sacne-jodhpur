<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$base = BASE_URL; // '/scane' in CLI

$pagesData = [
    [
        'slug'             => 'physical',
        'title'            => 'Physical',
        'subtitle'         => 'Sports, Gymnastics & Yoga',
        'hero_image'       => null,
        'meta_title'       => 'Physical Education — Sports, Gymnastics & Yoga | SACNE',
        'meta_description' => 'Building strength, agility, and physical harmony through structured outdoor sports, gymnastics, and morning yoga at Sri Aurobindo Centre of New Education.',
        'content_html'     =>
            '<div class="rounded-xl border border-hairline bg-white p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-center">'
            . '<div class="md:col-span-7 space-y-3">'
            . '<div class="text-sm font-medium text-accent-ink">01 &middot; Physical Dimension</div>'
            . '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#162B4D] leading-snug">Strength, agility, and bodily harmony</h2>'
            . '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">At SACNE, physical education is not treated as an afterthought to academics. Structured outdoor sports, gymnastics, and morning yoga build stamina, posture, coordination, and quiet self-control.</p>'
            . '</div>'
            . '<div class="md:col-span-5">'
            . '<img src="' . $base . '/public/uploads/gallery/outdoor/outdoor-03.jpg" alt="Morning yoga and physical training at SACNE" class="w-full aspect-[4/3] rounded-xl object-cover border border-hairline">'
            . '</div>'
            . '</div>'

            . '<h2>Daily Practice and Discipline</h2>'
            . '<p>Every school day begins with mindful movement. Students practice Surya Namaskar, breathing exercises, and foundational asanas before moving into skill-based games and athletics.</p>'
            . '<ul>'
            . '<li>Morning yoga and pranayama for posture, breath awareness, and calm focus</li>'
            . '<li>Outdoor team sports including cricket, football, basketball, volleyball, kho-kho, and athletics</li>'
            . '<li>Gymnastics, balance, skating, karate, and coordination drills for agility and grace</li>'
            . '<li>Annual sports meets that emphasize personal bests and teamwork over rivalry</li>'
            . '</ul>'

            . '<h2>Progression Across Age Groups</h2>'
            . '<p>Activities are paced to each child&rsquo;s stage of physical development rather than uniform drills.</p>'
            . '<ul>'
            . '<li><strong>Early Years (3 to 7 years):</strong> Sand-pit play, swings, slides, balancing, and rhythmic movement for gross motor control</li>'
            . '<li><strong>Primary (7 to 13 years):</strong> Foundational gymnastics, skating, karate, relay games, and basic yogic asanas</li>'
            . '<li><strong>Secondary (13 to 18 years):</strong> Team sports, athletics, gymnasium conditioning, and self-disciplined fitness routines</li>'
            . '</ul>'

            . '<h2>Guiding Principle</h2>'
            . '<p>In the vision of Sri Aurobindo and The Mother, the body is the instrument of all action. Physical education aims to make the body healthy, supple, enduring, and receptive—never driven by strain or vanity.</p>'

            . '<h2>Campus Moments</h2>'
            . '<img src="' . $base . '/public/uploads/gallery/outdoor/outdoor-02.jpg" alt="Outdoor sports practice">'
            . '<img src="' . $base . '/public/uploads/pages/activities-AMU_5930.webp" alt="Group physical activity">'
            . '<img src="' . $base . '/public/uploads/gallery/outdoor/outdoor-05.jpg" alt="Athletics and field games">',
    ],
    [
        'slug'             => 'vital',
        'title'            => 'Vital (Emotional)',
        'subtitle'         => 'Arts, Music, Dance & Theatre',
        'hero_image'       => null,
        'meta_title'       => 'Vital Education — Arts, Music, Dance & Theatre | SACNE',
        'meta_description' => 'Emotional refinement through classical music, dance, fine arts, and Nukkad Natak performances at Sri Aurobindo Centre of New Education.',
        'content_html'     =>
            '<div class="rounded-xl border border-hairline bg-white p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-center">'
            . '<div class="md:col-span-7 space-y-3">'
            . '<div class="text-sm font-medium text-accent-ink">02 &middot; Vital Dimension</div>'
            . '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#162B4D] leading-snug">Refining emotion through art, rhythm, and expression</h2>'
            . '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">The vital is the seat of energy, feeling, and creative impulse. Through classical music, dance, fine arts, and Nukkad Natak, students learn to channel emotion into disciplined, expressive craft.</p>'
            . '</div>'
            . '<div class="md:col-span-5">'
            . '<img src="' . $base . '/public/uploads/gallery/music/sacne-music-rhymes.webp" alt="Music and vocal practice at SACNE" class="w-full aspect-[4/3] rounded-xl object-cover border border-hairline">'
            . '</div>'
            . '</div>'

            . '<h2>Creative Disciplines</h2>'
            . '<p>Rather than treating arts as occasional stage events, SACNE weaves music, visual art, and theatre into the weekly rhythm of every class.</p>'
            . '<ul>'
            . '<li>Group singing, rhymes, and ensemble music in the dedicated Music Room</li>'
            . '<li>Classical and folk dance fostering rhythm, expression, and cultural grounding</li>'
            . '<li>Fine arts, Rangrazze, cloth and block printing, clay work, and freehand painting</li>'
            . '<li>Nukkad Natak and stage dramatization building voice clarity, empathy, and poise</li>'
            . '</ul>'

            . '<h2>Cultivating Taste and Balance</h2>'
            . '<p>Vital education trains the senses to recognize beauty, proportion, and harmony. Students observe nature, work with natural pigments and textures, and learn to collaborate in ensembles where listening matters as much as performing.</p>'

            . '<h2>Guiding Principle</h2>'
            . '<p>The Mother emphasized that the vital must not be suppressed, but educated and refined—turning restless impulse into generosity, courage, and aesthetic sensitivity.</p>'

            . '<h2>Campus Moments</h2>'
            . '<img src="' . $base . '/public/uploads/gallery/music/sacne-music-performance.webp" alt="Student music performance">'
            . '<img src="' . $base . '/public/uploads/gallery/music/sacne-music-ensemble.webp" alt="Instrumental ensemble">'
            . '<img src="' . $base . '/public/uploads/gallery/drawing/sacne-painting-class.webp" alt="Painting and fine arts studio">',
    ],
    [
        'slug'             => 'mental',
        'title'            => 'Mental',
        'subtitle'         => 'SmartClasses, Science Labs & CBSE STEM',
        'hero_image'       => null,
        'meta_title'       => 'Mental Education — SmartClasses, Science Labs & CBSE STEM | SACNE',
        'meta_description' => 'Developing clarity of thought through inquiry-led classrooms, science laboratories, library research, and digital literacy at SACNE.',
        'content_html'     =>
            '<div class="rounded-xl border border-hairline bg-white p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-center">'
            . '<div class="md:col-span-7 space-y-3">'
            . '<div class="text-sm font-medium text-accent-ink">03 &middot; Mental Dimension</div>'
            . '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#162B4D] leading-snug">Clarity of thought through inquiry and observation</h2>'
            . '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">Mental education at SACNE goes beyond rote memorization. Through CBSE STEM laboratories, SmartClasses, library research, and student-led exhibitions, learners build habits of careful questioning and independent reasoning.</p>'
            . '</div>'
            . '<div class="md:col-span-5">'
            . '<img src="' . $base . '/public/uploads/gallery/gk/sacne-science-exhibition.webp" alt="Students presenting at the SACNE Science Exhibition" class="w-full aspect-[4/3] rounded-xl object-cover border border-hairline">'
            . '</div>'
            . '</div>'

            . '<h2>Inquiry-Led Learning</h2>'
            . '<p>Classrooms are designed around dialogue, demonstration, and hands-on experimentation so concepts are understood from first principles.</p>'
            . '<ul>'
            . '<li>Dedicated Science Lab, Math &amp; STEM Labs for hands-on experimentation</li>'
            . '<li>SmartClasses and Computer Lab supporting visual modeling and digital literacy</li>'
            . '<li>Well-stocked Library and Philosophy Wing encouraging wide reading and research</li>'
            . '<li>Science exhibitions, youth conferences, and general knowledge sessions</li>'
            . '</ul>'

            . '<h2>Five Faculties of the Mind</h2>'
            . '<p>Following Sri Aurobindo&rsquo;s framework for mental training, teachers nurture concentration, observation, memory, judgment, and imagination together—ensuring academic rigour without mechanical pressure.</p>'

            . '<h2>Guiding Principle</h2>'
            . '<p>The first principle of true teaching is that nothing can be taught. The teacher is a helper and a guide who shows the student how to perfect their own instruments of knowledge.</p>'

            . '<h2>Campus Moments</h2>'
            . '<img src="' . $base . '/public/uploads/gallery/gk/sacne-gk-session.webp" alt="Interactive general knowledge session">'
            . '<img src="' . $base . '/public/uploads/gallery/gk/sacne-youth-conference.webp" alt="Student youth conference">'
            . '<img src="' . $base . '/public/uploads/gallery/gk/gk-05.jpg" alt="Classroom discussion and inquiry">',
    ],
    [
        'slug'             => 'psychic',
        'title'            => 'Psychic',
        'subtitle'         => 'Introspection & Montessori Tools',
        'hero_image'       => null,
        'meta_title'       => 'Psychic Education — Introspection & Montessori Tools | SACNE',
        'meta_description' => 'Awakening inner awareness, empathy, and self-discipline through Montessori sensorial apparatus and value-based learning at SACNE.',
        'content_html'     =>
            '<div class="rounded-xl border border-hairline bg-white p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-center">'
            . '<div class="md:col-span-7 space-y-3">'
            . '<div class="text-sm font-medium text-accent-ink">04 &middot; Psychic Dimension</div>'
            . '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#162B4D] leading-snug">Inner awareness, empathy, and quiet self-discipline</h2>'
            . '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">Psychic education helps children discover their truest inner compass—sincerity, kindness, and responsibility. In the early years, Montessori sensorial apparatus invites calm concentration and self-directed care.</p>'
            . '</div>'
            . '<div class="md:col-span-5">'
            . '<img src="' . $base . '/public/uploads/gallery/sensorial/sacne-montessori-apparatus.webp" alt="Montessori sensorial learning at SACNE" class="w-full aspect-[4/3] rounded-xl object-cover border border-hairline">'
            . '</div>'
            . '</div>'

            . '<h2>Sensorial and Value-Based Practice</h2>'
            . '<p>Instead of external rewards or fear-based discipline, students learn through practical responsibility, quiet reflection, and respect for their surroundings.</p>'
            . '<ul>'
            . '<li>Montessori sensorial apparatus for self-paced, error-correcting discovery</li>'
            . '<li>Practical life skills: caring for plants, shared spaces, and learning materials</li>'
            . '<li>Daily moments of silence and introspection before beginning classwork</li>'
            . '<li>Storytelling, community service, and Interact Club initiatives</li>'
            . '</ul>'

            . '<h2>Developing Character from Within</h2>'
            . '<p>When children are trusted with real tasks and unhurried time, they develop patience, truthfulness, and natural consideration for peers and elders alike.</p>'

            . '<h2>Guiding Principle</h2>'
            . '<p>Psychic education awakens the child&rsquo;s aspiration toward what is true, beautiful, and good—giving meaning and direction to physical, vital, and mental growth.</p>'

            . '<h2>Campus Moments</h2>'
            . '<img src="' . $base . '/public/uploads/gallery/sensorial/sacne-sensorial-apparatus.webp" alt="Sensorial apparatus work">'
            . '<img src="' . $base . '/public/uploads/pages/activities-DSC_2906.webp" alt="Focused hands-on learning">'
            . '<img src="' . $base . '/public/uploads/campus-map/montessori-pre-primary.webp" alt="Montessori pre-primary environment">',
    ],
    [
        'slug'             => 'spiritual',
        'title'            => 'Spiritual',
        'subtitle'         => 'Unity of Self',
        'hero_image'       => null,
        'meta_title'       => 'Spiritual Education — Unity of Self | SACNE',
        'meta_description' => 'Experiential harmony with nature and the timeless educational vision of Sri Aurobindo & The Mother at SACNE.',
        'content_html'     =>
            '<div class="rounded-xl border border-hairline bg-white p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-center">'
            . '<div class="md:col-span-7 space-y-3">'
            . '<div class="text-sm font-medium text-accent-ink">05 &middot; Spiritual Dimension</div>'
            . '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#162B4D] leading-snug">Harmony with nature and the unity of self</h2>'
            . '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">Spiritual education at SACNE is neither sectarian nor ritualistic. It is an invitation to stillness, wonder, and a lived sense of unity with nature, community, and the deeper purpose of learning.</p>'
            . '</div>'
            . '<div class="md:col-span-5">'
            . '<img src="' . $base . '/public/uploads/campus-map/central-green-courtyard.webp" alt="Central green courtyard at SACNE" class="w-full aspect-[4/3] rounded-xl object-cover border border-hairline">'
            . '</div>'
            . '</div>'

            . '<h2>Living in Harmony with Nature</h2>'
            . '<p>Our green campus courtyard, outdoor nature walks, and ecological field visits remind students that human growth is inseparable from the living world around us.</p>'
            . '<ul>'
            . '<li>Quiet morning assemblies rooted in reflection, music, and universal values</li>'
            . '<li>Nature excursions to Rao Jodha Desert Rock Park, nurseries, and heritage sites</li>'
            . '<li>Gardening, tree care, and stewardship of the campus courtyard</li>'
            . '<li>Open dialogue on the educational vision of Sri Aurobindo and The Mother</li>'
            . '</ul>'

            . '<h2>The Synthesis of All Five Dimensions</h2>'
            . '<p>Spiritual education does not stand apart from sports, science, or the arts—it integrates them. When the body is steady, the emotions refined, the mind clear, and the heart sincere, every act becomes an offering of excellence.</p>'

            . '<h2>Guiding Principle</h2>'
            . '<p>&ldquo;Education, to be complete, must have five principal aspects corresponding to the five principal activities of the human being: the physical, the vital, the mental, the psychic, and the spiritual.&rdquo; &mdash; The Mother</p>'

            . '<h2>Campus Moments</h2>'
            . '<img src="' . $base . '/public/uploads/gallery/outdoor/sacne-rao-jodha-park.webp" alt="Nature study at Rao Jodha Park">'
            . '<img src="' . $base . '/public/uploads/gallery/outdoor/sacne-nursery-visit.webp" alt="Plant nursery visit">'
            . '<img src="' . $base . '/public/uploads/gallery/outdoor/sacne-kumbhalgarh-trip.webp" alt="Educational heritage trip">',
    ],
];

// 1. Upsert the 5 pages
$pageStmt = $pdo->prepare('
    INSERT INTO pages (slug, title, subtitle, template, hero_image, content_html, meta_title, meta_description, is_published)
    VALUES (:slug, :title, :subtitle, :template, :hero_image, :content_html, :meta_title, :meta_description, 1)
    ON DUPLICATE KEY UPDATE
        title = VALUES(title),
        subtitle = VALUES(subtitle),
        template = VALUES(template),
        hero_image = VALUES(hero_image),
        content_html = VALUES(content_html),
        meta_title = VALUES(meta_title),
        meta_description = VALUES(meta_description),
        is_published = 1
');

foreach ($pagesData as $p) {
    $pageStmt->execute([
        ':slug'             => $p['slug'],
        ':title'            => $p['title'],
        ':subtitle'         => $p['subtitle'],
        ':template'         => 'editorial',
        ':hero_image'       => $p['hero_image'],
        ':content_html'     => $p['content_html'],
        ':meta_title'       => $p['meta_title'],
        ':meta_description' => $p['meta_description'],
    ]);
    echo "Upserted page: /{$p['slug']} ({$p['title']})\n";
}

// 2. Add the 5 pages under Activities (parent_id = 60) in header menus
$activitiesParent = $pdo->query("SELECT id FROM menus WHERE location = 'header' AND url = '/activities' AND parent_id = 0 LIMIT 1")->fetch();
if ($activitiesParent) {
    $parentId = (int)$activitiesParent['id'];

    $dimMenus = [
        ['Physical',  '/physical',  2],
        ['Vital',     '/vital',     3],
        ['Mental',    '/mental',    4],
        ['Psychic',   '/psychic',   5],
        ['Spiritual', '/spiritual', 6],
    ];

    // Shift existing non-dimension children after Activities Overview (sort_order 1)
    $existingOrder = [
        '/activities'                => 1,
        '/extra-curricular-activity' => 7,
        '/workshops'                 => 8,
        '/facilities'                => 9,
        '/rotary-club'               => 10,
    ];
    $updOrder = $pdo->prepare("UPDATE menus SET sort_order = ? WHERE location = 'header' AND parent_id = ? AND url = ?");
    foreach ($existingOrder as $u => $ord) {
        $updOrder->execute([$ord, $parentId, $u]);
    }

    $chkMenu = $pdo->prepare("SELECT id FROM menus WHERE location = 'header' AND parent_id = ? AND url = ? LIMIT 1");
    $insMenu = $pdo->prepare("INSERT INTO menus (location, parent_id, title, url, target, sort_order, is_active) VALUES ('header', ?, ?, ?, '_self', ?, 1)");
    $updMenu = $pdo->prepare("UPDATE menus SET title = ?, sort_order = ?, is_active = 1 WHERE id = ?");

    foreach ($dimMenus as [$title, $url, $ord]) {
        $chkMenu->execute([$parentId, $url]);
        $row = $chkMenu->fetch();
        if ($row) {
            $updMenu->execute([$title, $ord, (int)$row['id']]);
            echo "Updated menu: Activities -> {$title} ({$url})\n";
        } else {
            $insMenu->execute([$parentId, $title, $url, $ord]);
            echo "Inserted menu: Activities -> {$title} ({$url})\n";
        }
    }
} else {
    echo "Warning: Activities parent menu not found.\n";
}
