<?php include __DIR__ . '/includes/header.php'; ?>
<?php
$pageTitle = "Our Programmes";
$pageEyebrow = "Weekly gatherings";
$pageBg = "images/photos/banner-programmes.jpg";
include __DIR__ . '/includes/page-banner.php';

// Weekly gatherings come from Admin → Website content → Weekly service times.
// Editing them there updates this page, the home page, Give and Plan a Visit.
$programmeIcons = ['fa-music', 'fa-book-open', 'fa-fire', 'fa-users', 'fa-dove'];
$schedule = [];
for ($slot = 1; $slot <= 5; $slot++) {
  $slotDay = trim((string) content("home.services.{$slot}.day"));
  if ($slotDay === '') {
    continue;
  }
  $schedule[] = [
    'day'  => $slotDay,
    'name' => trim((string) content("home.services.{$slot}.name")) ?: 'Church gathering',
    'time' => trim((string) content("home.services.{$slot}.time")),
    'icon' => $programmeIcons[$slot - 1],
  ];
}

$specials = [
  ['title' => 'Monthly Prayer & Fasting', 'desc' => 'First Friday of every month',        'icon' => 'fa-hands-praying'],
  ['title' => "Women's Fellowship",       'desc' => 'Every last Saturday of the month',   'icon' => 'fa-female'],
  ['title' => "Men's Fellowship",         'desc' => 'Every second Saturday of the month', 'icon' => 'fa-male'],
  ['title' => "Children's Church",        'desc' => 'Every Sunday during main service',   'icon' => 'fa-child'],
  ['title' => 'Counselling Sessions',     'desc' => 'By appointment',                    'icon' => 'fa-comments'],
];

$customBody = '';
try {
  $result = $db->prepare("SELECT * FROM tbl_resources LIMIT 1");
  $result->execute();
  $row = $result->fetch(PDO::FETCH_ASSOC);
  if ($row && !empty($row['body'])) {
    $customBody = $row['body'];
  }
} catch (Exception $e) {
  $customBody = '';
}
?>
<main id="main-content">
  <section class="section">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow">Weekly gatherings</span>
        <h2 class="section-title">Our Programmes</h2>
        <div class="section-divider"></div>
        <p class="section-subtitle">There's a gathering for everyone — come and grow with us through the week.</p>
      </div>

      <?php if ($customBody !== ''): ?>
      <div class="programmes-card">
        <div class="news-article"><?php echo $customBody; ?></div>
      </div>
      <?php else: ?>
      <div class="programmes-card animate-fade-in-up">
        <h3 class="mb-4">Weekly Schedule</h3>
        <div class="table-responsive">
          <table class="programmes-table">
            <thead>
              <tr>
                <th>Day</th>
                <th>Programme</th>
                <th>Time</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($schedule as $item): ?>
              <tr>
                <td class="day"><?php echo htmlspecialchars($item['day']); ?></td>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <span class="programme-special-icon" style="width:40px;height:40px;font-size:1rem;"><i class="fa <?php echo $item['icon']; ?>"></i></span>
                    <span><?php echo htmlspecialchars($item['name']); ?></span>
                  </div>
                </td>
                <td class="time"><?php echo htmlspecialchars($item['time']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="section-header section-header-left mb-6">
        <span class="section-eyebrow">Special programmes</span>
        <h3 class="section-title">Beyond Sundays</h3>
        <div class="section-divider"></div>
      </div>
      <div class="programmes-special">
        <?php foreach ($specials as $item): ?>
        <div class="programme-special-card">
          <div class="programme-special-icon"><i class="fa <?php echo $item['icon']; ?>"></i></div>
          <div>
            <h4 class="programme-special-title"><?php echo $item['title']; ?></h4>
            <p class="programme-special-desc mb-0"><?php echo $item['desc']; ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
