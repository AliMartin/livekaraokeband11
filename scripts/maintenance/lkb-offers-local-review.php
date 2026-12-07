<?php
/**
 * Reproducible local review copy. Never runs automatically on deployment.
 * ddev exec drush php:script scripts/maintenance/lkb-offers-local-review.php
 */
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;

if (getenv('IS_DDEV_PROJECT') !== 'true') {
  throw new RuntimeException('This content recipe is for local DDEV review only.');
}
\Drupal::service('account_switcher')->switchTo(User::load(1));
$terms = '<p>Available for new bookings, subject to availability. Saving applies to standard band package prices. Optional extras, travel, accommodation and additional production are quoted separately.</p>';
$offers = [
  ['Black Friday offer', 'SAVE 10%', 'Celebrate Christmas with a professional five-piece live karaoke band for less.', 'Monday–Wednesday events before Christmas 2026. Standard band packages only.', 'Cannot be combined with other package discounts.', '', '', $terms, 0],
  ['Winter celebrations', 'SAVE 20%', 'Start the year on a high. Bring your guests on stage for a winter celebration to remember.', 'January & February 2027 · All seven days · Standard band packages.', 'Combine with the £100 DJ offer for eligible Monday–Wednesday events.', '2027-01-01', '2027-02-28', $terms, 10],
  ['Make more of midweek', 'SAVE 10%', 'Great parties aren’t just for weekends. Make more of your entertainment budget with a midweek celebration.', 'March–September 2027 · Monday, Tuesday & Wednesday · Standard band packages.', 'Cannot be combined with other package discounts.', '2027-03-01', '2027-09-30', $terms, 20],
  ['Keep the party going', 'DJ FOR £100', 'Add our standard DJ service and keep your guests dancing beyond the live show.', 'January & February 2027 · Monday–Wednesday · With a band booking.', 'Can be combined with the 20% winter package saving.', '2027-01-01', '2027-02-28', '<p>Standard DJ service for £100 when added to an eligible Monday, Tuesday or Wednesday band booking in January or February 2027. Subject to availability. Additional hours and late finishes are quoted separately. Can be combined with the winter package saving.</p>', 30],
];
try {
  foreach ($offers as [$title, $benefit, $description, $eligibility, $combination, $from, $until, $full_terms, $priority]) {
    $matches = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'booking_offer', 'title' => $title]);
    $node = $matches ? reset($matches) : Node::create(['type' => 'booking_offer', 'title' => $title, 'status' => TRUE]);
    foreach ([
      'field_offer_benefit' => $benefit, 'field_offer_teaser' => $description,
      'body' => ['value' => '<p>' . $description . '</p>', 'format' => 'basic_html'],
      'field_offer_eligibility' => $eligibility, 'field_offer_combination' => NULL,
      'field_offer_terms' => ['value' => '<p>' . \Drupal\Component\Utility\Html::escape($combination) . '</p>' . $full_terms, 'format' => 'basic_html'],
      'field_offer_event_from' => $from ?: NULL, 'field_offer_event_until' => $until ?: NULL,
      'field_offer_example' => NULL, 'field_offer_priority' => $priority,
    ] as $field => $value) {
      $node->set($field, $value);
    }
    if ($node->validate()->count()) {
      throw new RuntimeException((string) $node->validate());
    }
    $node->setNewRevision(TRUE);
    $node->revision_log = 'Simplified local review copy matching LKB offer concepts.';
    $node->save();
    print $node->id() . ': ' . $title . PHP_EOL;
  }
  $config = \Drupal::configFactory()->getEditable('views.view.booking_offers');
  $config->set('display.block_1.display_options.header.intro.content', '<h2>More reasons to <em>celebrate</em></h2><p>Make your entertainment budget go a little further with our seasonal booking offers.</p>');
  $config->set('display.default.display_options.header.intro.content', '<p class="booking-offers__eyebrow">Exceptional entertainment. Exceptional value.</p><h1>More reasons to celebrate.</h1><p>Make your entertainment budget go a little further with our seasonal booking offers.</p><p><strong>No codes. No complications.</strong><br>Applicable offers are automatically included in your personalised quotation.</p>');
  $config->set('display.default.display_options.footer.enquiry.content', '<h2>Let’s plan your event.</h2><p>Tell us about your plans for a personalised quotation, including all applicable booking offers.</p><p><a class="btn btn-primary" href="/contact">Make an enquiry →</a></p><p>No obligation. No promotional codes required.</p>')->save();
}
finally {
  \Drupal::service('account_switcher')->switchBack();
}
