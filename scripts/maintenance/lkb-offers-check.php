<?php
/**
 * Local integration checks. Temporary nodes are always removed.
 * ddev exec drush php:script scripts/maintenance/lkb-offers-check.php
 */
use Drupal\node\Entity\Node;
use Drupal\views\Views;
use Drupal\lkb_booking_offers\OfferWindow;

$check = static function (bool $condition, string $label): void {
  if (!$condition) {
    throw new RuntimeException($label);
  }
  print "PASS $label\n";
};
$check(OfferWindow::today(strtotime('2027-06-30 23:30:00 UTC')) === '2027-07-01', 'London summer midnight');
$check(OfferWindow::today(strtotime('2027-01-01 23:30:00 UTC')) === '2027-01-01', 'London winter midnight');
$check(OfferWindow::includes('2027-01-01', '2027-02-28', '2027-01-01'), 'inclusive start');
$check(OfferWindow::includes('2027-01-01', '2027-02-28', '2027-02-28'), 'inclusive end');
$check(!OfferWindow::includes('2027-01-01', '2027-02-28', '2027-03-01'), 'expired');
$check(OfferWindow::includes(NULL, NULL, '2027-01-01'), 'open dates');
$created = [];
$today = OfferWindow::today();
$tomorrow = (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
$yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
$make = static function (string $label, ?string $from, ?string $until, bool $published = TRUE) use (&$created): Node {
  $node = Node::create([
    'type' => 'booking_offer', 'title' => 'LKB TEST ' . $label, 'status' => $published,
    'field_offer_benefit' => 'TEST BENEFIT', 'field_offer_teaser' => 'Temporary layout verification.',
    'body' => ['value' => '<p>Temporary test description.</p>', 'format' => 'basic_html'],
    'field_offer_from' => $from, 'field_offer_until' => $until,
    'field_offer_eligibility' => 'Test events only. All material eligibility remains visible.',
    'field_offer_combination' => 'Cannot be combined with other test offers.',
    'field_offer_terms' => ['value' => '<p>Temporary test terms.</p>', 'format' => 'basic_html'],
    'field_offer_priority' => 0,
  ]);
  $node->save();
  $created[] = $node;
  return $node;
};
$results = static function (string $display): array {
  $view = Views::getView('booking_offers');
  $view->setDisplay($display);
  $view->execute();
  return array_map(static fn($row) => (int) $row->nid, $view->result);
};
try {
  $draft = Node::create(['type' => 'booking_offer', 'title' => 'Unsaved default']);
  $check(!$draft->isPublished(), 'new offers default to drafts');
  $future = $make('future', $tomorrow, NULL);
  $expired = $make('expired', NULL, $yesterday);
  $unpublished = $make('draft', NULL, NULL, FALSE);
  $ids = $results('page_1');
  $check(!array_intersect($ids, [(int) $future->id(), (int) $expired->id(), (int) $unpublished->id()]), 'future expired and draft excluded');
  $check(!$future->access('view', new \Drupal\Core\Session\AnonymousUserSession()), 'future canonical page denied anonymously');
  $one = $make('one', $today, $today);
  $http = static function (string $path): string {
    // Only the project's local development domain is used, with its DDEV cert.
    return (string) \Drupal::httpClient()->get('https://livekaraokeband11.ddev.site' . $path, ['verify' => FALSE])->getBody();
  };
  $check(str_contains($http('/offers'), 'LKB TEST one'), 'anonymous HTTP includes active offer');
  $check(str_contains($http('/'), 'LKB TEST one'), 'anonymous homepage includes active offer');
  $one->set('field_offer_until', $yesterday)->save();
  $check(!str_contains($http('/offers'), 'LKB TEST one'), 'anonymous HTTP drops expired offer without cache rebuild');
  $check(!str_contains($http('/'), 'LKB TEST one'), 'anonymous homepage drops expired offer without cache rebuild');
  $one->set('field_offer_until', $today)->save();
  $check(in_array((int) $one->id(), $results('block_1'), TRUE), 'one offer visible on homepage');
  $two = $make('two', NULL, NULL);
  $three = $make(str_repeat('Long title ', 12), NULL, NULL);
  $check($results('page_1') === $results('block_1'), 'both listings have identical eligibility and order');
  $view = Views::getView('booking_offers');
  $render = $view->buildRenderable('page_1');
  $html = (string) \Drupal::service('renderer')->renderInIsolation($render);
  $check(str_contains($html, 'Temporary test terms.') && !str_contains($html, '<details'), 'full terms visible without expanding');
  $check(str_contains($html, 'Test events only.'), 'material eligibility visible');
  $check(!str_contains($html, 'LKB TEST future'), 'future content absent from rendered page');
  $check(!str_contains($html, 'field--name-field-offer-from'), 'publication metadata hidden');
}
finally {
  foreach ($created as $node) {
    $node->delete();
  }
  print "Temporary offers removed.\n";
  if (isset($http) && !$results('page_1')) {
    $check(!str_contains($http('/'), 'view-booking-offers'), 'empty homepage panel hidden');
    $check(str_contains($http('/offers'), 'There are no seasonal offers'), 'empty offers page retained');
  }
}
