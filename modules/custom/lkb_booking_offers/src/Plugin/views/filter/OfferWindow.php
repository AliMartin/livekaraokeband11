<?php

namespace Drupal\lkb_booking_offers\Plugin\views\filter;

use Drupal\views\Attribute\ViewsFilter;
use Drupal\views\Plugin\views\filter\FilterPluginBase;
use Drupal\lkb_booking_offers\OfferWindow as Window;

/**
 * One shared publication-window filter for both displays.
 */
#[ViewsFilter('lkb_offer_window')]
final class OfferWindow extends FilterPluginBase {

  public function query(): void {
    $from = $this->query->ensureTable('node__field_offer_from', $this->relationship);
    $until = $this->query->ensureTable('node__field_offer_until', $this->relationship);
    $today = Window::today(\Drupal::time()->getRequestTime());
    $this->query->addWhereExpression($this->options['group'],
      "($from.field_offer_from_value IS NULL OR $from.field_offer_from_value <= :lkb_offer_start) AND ($until.field_offer_until_value IS NULL OR $until.field_offer_until_value >= :lkb_offer_end)",
      [':lkb_offer_start' => $today, ':lkb_offer_end' => $today]);
  }

}
